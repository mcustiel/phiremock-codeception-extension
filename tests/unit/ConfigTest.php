<?php

namespace Mcustiel\Phiremock\Codeception\Extension\Tests\Unit;

use Codeception\Configuration;
use Mcustiel\Phiremock\Codeception\Extension\Config;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Config::class)]
class ConfigTest extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        Configuration::config(dirname(__DIR__, 2) . '/codeception.yml');
    }

    public function testUsesTheDefaultListenAddressAndPort(): void
    {
        $config = $this->createConfig();

        self::assertSame(Config::DEFAULT_INTERFACE, $config->getInterface());
        self::assertSame((string) Config::DEFAULT_PORT, $config->getPort());
    }

    public function testParsesTheConfiguredListenAddressAndPort(): void
    {
        $config = $this->createConfig(['listen' => '127.0.0.1:18080']);

        self::assertSame('127.0.0.1', $config->getInterface());
        self::assertSame('18080', $config->getPort());
    }

    public function testExposesTheDefaultStartDelay(): void
    {
        self::assertSame(Config::DEFAULT_DELAY, $this->createConfig()->getDelay());
    }

    public function testReturnsTheConfiguredSuites(): void
    {
        $config = $this->createConfig(['suites' => ['unit', 'acceptance']]);

        self::assertSame(['unit', 'acceptance'], $config->getSuites());
    }

    public function testBuildsExtraInstancesWithTheirOwnListenAddressSuitesAndLogsPath(): void
    {
        $firstLogsPath = sys_get_temp_dir() . '/phiremock-first.log';
        $secondLogsPath = sys_get_temp_dir() . '/phiremock-second.log';

        $config = $this->createConfig([
            'extra_instances' => [
                [
                    'listen' => '127.0.0.1:18080',
                    'debug' => true,
                    'suites' => ['first'],
                    'logs_path' => $firstLogsPath,
                ],
                [
                    'listen' => '127.0.0.1:18081',
                    'suites' => ['second'],
                    'logs_path' => $secondLogsPath,
                ],
            ],
        ]);

        $instances = $config->getExtraInstances();

        self::assertCount(2, $instances);
        self::assertInstanceOf(Config::class, $instances[0]);
        self::assertSame('127.0.0.1', $instances[0]->getInterface());
        self::assertSame(18080, (int) $instances[0]->getPort());
        self::assertSame(['first'], $instances[0]->getSuites());
        self::assertSame($firstLogsPath, $instances[0]->getLogsPath());
        self::assertTrue($instances[0]->isDebugMode());
        self::assertInstanceOf(Config::class, $instances[1]);
        self::assertSame('127.0.0.1', $instances[1]->getInterface());
        self::assertSame(18081, (int) $instances[1]->getPort());
        self::assertSame(['second'], $instances[1]->getSuites());
        self::assertSame($secondLogsPath, $instances[1]->getLogsPath());
        self::assertFalse($instances[1]->isDebugMode());
    }

    public function testIsSecureWhenTheCertificateAndKeyAreConfigured(): void
    {
        $config = $this->createConfig([
            'certificate' => sys_get_temp_dir() . '/certificate.pem',
            'certificate_key' => sys_get_temp_dir() . '/certificate.key',
        ]);

        self::assertTrue($config->isSecure());
    }

    public function testIsNotSecureWhenOnlyTheCertificateIsConfigured(): void
    {
        $config = $this->createConfig([
            'certificate' => sys_get_temp_dir() . '/certificate.pem',
        ]);

        self::assertFalse($config->isSecure());
    }

    public function testIsNotSecureWhenOnlyTheCertificateKeyIsConfigured(): void
    {
        $config = $this->createConfig([
            'certificate_key' => sys_get_temp_dir() . '/certificate.key',
        ]);

        self::assertFalse($config->isSecure());
    }

    public function testCastsTheDebugFlagToBoolean(): void
    {
        self::assertTrue($this->createConfig(['debug' => '1'])->isDebugMode());
        self::assertFalse($this->createConfig(['debug' => '0'])->isDebugMode());
    }

    public function testReturnsTheConfiguredLogsPath(): void
    {
        $logsPath = sys_get_temp_dir() . '/phiremock.log';

        self::assertSame($logsPath, $this->createConfig(['logs_path' => $logsPath])->getLogsPath());
    }

    private function createConfig(array $overrides = []): Config
    {
        return new Config(
            $overrides + Config::DEFAULT_CONFIG + ['logs_path' => sys_get_temp_dir()],
            static function (string $message): void {
            }
        );
    }
}
