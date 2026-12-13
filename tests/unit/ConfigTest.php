<?php

namespace Mcustiel\Phiremock\Codeception\Extension\Tests\Unit;

use Codeception\Exception\ConfigurationException;
use Mcustiel\Phiremock\Codeception\Extension\Config;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(Config::class)]
class ConfigTest extends TestCase
{
    public function testUsesTheDefaultListenAddressAndPort(): void
    {
        $config = $this->createConfig();

        self::assertSame(Config::DEFAULT_INTERFACE, $config->getInterface());
        self::assertSame(Config::DEFAULT_PORT, $config->getPort());
    }

    #[DataProvider('validListenAddresses')]
    public function testParsesTheConfiguredListenAddressAndPort(?string $listen, string $expectedInterface, int $expectedPort): void
    {
        $config = $this->createConfig($listen === null ? ['listen' => null] : ['listen' => $listen]);

        self::assertSame($expectedInterface, $config->getInterface());
        self::assertSame($expectedPort, $config->getPort());
    }

    #[DataProvider('invalidListenAddresses')]
    public function testRejectsInvalidListenAddresses(string $listen): void
    {
        $this->expectException(ConfigurationException::class);
        $this->expectExceptionMessage('listen');

        $this->createConfig(['listen' => $listen]);
    }

    #[DataProvider('acceptedStartDelays')]
    public function testAcceptsValidStartDelays(int|string $startDelay, int $expectedDelay): void
    {
        $config = $this->createConfig(['start_delay' => $startDelay]);

        self::assertSame($expectedDelay, $config->getDelay());
    }

    #[DataProvider('invalidStartDelays')]
    public function testRejectsInvalidStartDelays(mixed $startDelay): void
    {
        $this->expectException(ConfigurationException::class);
        $this->expectExceptionMessage('start_delay');

        $this->createConfig(['start_delay' => $startDelay]);
    }

    public function testAcceptsDeprecatedStartDelayAndEmitsDeprecationMessage(): void
    {
        $messages = [];
        $config = $this->createConfig(
            ['startDelay' => '2'],
            static function (string $message) use (&$messages): void {
                $messages[] = $message;
            }
        );

        self::assertSame(2, $config->getDelay());
        self::assertCount(1, $messages);
        self::assertStringContainsString('deprecated', $messages[0]);
        self::assertStringContainsString('startDelay', $messages[0]);
    }

    public function testRejectsInvalidDeprecatedStartDelay(): void
    {
        $this->expectException(ConfigurationException::class);
        $this->expectExceptionMessage('start_delay');

        $this->createConfig(['startDelay' => -1]);
    }

    public function testRejectsCertificateWithoutKey(): void
    {
        $this->expectException(ConfigurationException::class);
        $this->expectExceptionMessage('certificate_key');

        $this->createConfig(['certificate' => '/tmp/certificate.pem']);
    }

    public function testRejectsKeyWithoutCertificate(): void
    {
        $this->expectException(ConfigurationException::class);
        $this->expectExceptionMessage('"certificate" option');

        $this->createConfig(['certificate_key' => '/tmp/certificate.key']);
    }

    #[DataProvider('nonStringCertificateValues')]
    public function testRejectsCertificatesThatAreNotNonEmptyStrings(string $option, mixed $value): void
    {
        $this->expectException(ConfigurationException::class);
        $this->expectExceptionMessage($option);

        $this->createConfig([$option => $value]);
    }

    public function testAcceptsCertificateAndKeyAsSecureConfiguration(): void
    {
        $config = $this->createConfig([
            'certificate'     => '/tmp/certificate.pem',
            'certificate_key' => '/tmp/certificate.key',
        ]);

        self::assertSame('/tmp/certificate.pem', $config->getCertificatePath());
        self::assertSame('/tmp/certificate.key', $config->getCertificateKeyPath());
        self::assertTrue($config->isSecure());
    }

    public function testIsNotSecureWithoutCertificateConfiguration(): void
    {
        self::assertFalse($this->createConfig()->isSecure());
    }

    #[DataProvider('invalidSuites')]
    public function testRejectsInvalidSuites(mixed $suites): void
    {
        $this->expectException(ConfigurationException::class);
        $this->expectExceptionMessage('suites');

        $this->createConfig(['suites' => $suites]);
    }

    public function testReturnsConfiguredSuites(): void
    {
        $config = $this->createConfig(['suites' => ['unit', 'acceptance']]);

        self::assertSame(['unit', 'acceptance'], $config->getSuites());
    }

    #[DataProvider('invalidExtraInstances')]
    public function testRejectsInvalidExtraInstances(mixed $extraInstances): void
    {
        $this->expectException(ConfigurationException::class);
        $this->expectExceptionMessage('extra_instances');

        $this->createConfig(['extra_instances' => $extraInstances]);
    }

    public function testCreatesConfiguredExtraInstances(): void
    {
        $config = $this->createConfig([
            'extra_instances' => [
                [
                    'listen'    => '127.0.0.1:18080',
                    'logs_path' => sys_get_temp_dir(),
                    'suites'    => ['unit'],
                ],
            ],
        ]);

        $extraInstances = $config->getExtraInstances();

        self::assertCount(1, $extraInstances);
        self::assertSame('127.0.0.1', $extraInstances[0]->getInterface());
        self::assertSame(18080, $extraInstances[0]->getPort());
        self::assertSame(['unit'], $extraInstances[0]->getSuites());
    }

    public function testBuildsExtraInstancesWithTheirOwnListenAddressSuitesAndLogsPath(): void
    {
        $firstLogsPath = sys_get_temp_dir() . '/phiremock-first.log';
        $secondLogsPath = sys_get_temp_dir() . '/phiremock-second.log';

        $config = $this->createConfig([
            'extra_instances' => [
                [
                    'listen'    => '127.0.0.1:18080',
                    'debug'     => true,
                    'suites'    => ['first'],
                    'logs_path' => $firstLogsPath,
                ],
                [
                    'listen'    => '127.0.0.1:18081',
                    'suites'    => ['second'],
                    'logs_path' => $secondLogsPath,
                ],
            ],
        ]);

        $instances = $config->getExtraInstances();

        self::assertCount(2, $instances);
        self::assertSame('127.0.0.1', $instances[0]->getInterface());
        self::assertSame(18080, (int) $instances[0]->getPort());
        self::assertSame(['first'], $instances[0]->getSuites());
        self::assertSame($firstLogsPath, $instances[0]->getLogsPath());
        self::assertTrue($instances[0]->isDebugMode());
        self::assertSame('127.0.0.1', $instances[1]->getInterface());
        self::assertSame(18081, (int) $instances[1]->getPort());
        self::assertSame(['second'], $instances[1]->getSuites());
        self::assertSame($secondLogsPath, $instances[1]->getLogsPath());
        self::assertFalse($instances[1]->isDebugMode());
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

    #[DataProvider('invalidPathOptions')]
    public function testRejectsInvalidPathOptions(string $option, mixed $value): void
    {
        $this->expectException(ConfigurationException::class);
        $this->expectExceptionMessage($option);

        $this->createConfig([$option => $value]);
    }

    public static function validListenAddresses(): array
    {
        return [
            'explicit default'             => ['0.0.0.0:8086', '0.0.0.0', 8086],
            'ipv4 with port'               => ['127.0.0.1:18080', '127.0.0.1', 18080],
            'hostname with port'           => ['localhost:18080', 'localhost', 18080],
            'bracketed ipv6 with port'     => ['[::1]:18080', '::1', 18080],
            'bare ipv6 host without port'  => ['::1', '::1', Config::DEFAULT_PORT],
            'null falls back to defaults'  => [null, Config::DEFAULT_INTERFACE, Config::DEFAULT_PORT],
        ];
    }

    public static function invalidListenAddresses(): array
    {
        return [
            'port zero'             => ['0.0.0.0:0'],
            'empty string'          => [''],
            'port above max'        => ['127.0.0.1:65536'],
            'non numeric port'      => ['127.0.0.1:http'],
            'missing interface'     => [':8086'],
            'empty port'            => ['127.0.0.1:'],
            'empty bracketed host'  => ['[]:8086'],
            'extra colon segment'   => ['localhost:18080:extra'],
            'invalid bracketed ipv6' => ['[::g]:18080'],
        ];
    }

    public static function acceptedStartDelays(): array
    {
        return [
            'zero'          => [0, 0],
            'integer'       => [3, 3],
            'numeric string' => ['2', 2],
        ];
    }

    public static function invalidStartDelays(): array
    {
        return [
            'negative'          => [-1],
            'float'             => [1.5],
            'null'              => [null],
            'non numeric string' => ['abc'],
        ];
    }

    public static function nonStringCertificateValues(): array
    {
        return [
            'certificate array'            => ['certificate', []],
            'certificate false'            => ['certificate', false],
            'certificate empty string'     => ['certificate', ''],
            'certificate_key array'        => ['certificate_key', []],
            'certificate_key false'        => ['certificate_key', false],
            'certificate_key empty string' => ['certificate_key', ''],
        ];
    }

    public static function invalidSuites(): array
    {
        return [
            'not an array'     => ['unit'],
            'non string member' => [['unit', 123]],
            'null'             => [null],
        ];
    }

    public static function invalidExtraInstances(): array
    {
        return [
            'not an array'      => ['invalid'],
            'non array member'  => [['invalid']],
        ];
    }

    public static function invalidPathOptions(): array
    {
        return [
            'empty bin_path'          => ['bin_path', ''],
            'non string bin_path'     => ['bin_path', 123],
            'empty logs_path'         => ['logs_path', ''],
            'non string logs_path'    => ['logs_path', []],
            'null logs_path'          => ['logs_path', null],
        ];
    }

    private function createConfig(array $overrides = [], ?callable $output = null): Config
    {
        return new Config(
            $overrides + Config::DEFAULT_CONFIG + ['logs_path' => sys_get_temp_dir()],
            $output ?? static function (string $message): void {
            }
        );
    }
}
