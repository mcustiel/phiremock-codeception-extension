<?php

namespace Mcustiel\Phiremock\Codeception\Extension\Tests\Unit;

use Mcustiel\Phiremock\Codeception\Extension\Config;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Config::class)]
class ConfigTest extends TestCase
{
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

    private function createConfig(array $overrides = []): Config
    {
        return new Config(
            $overrides + Config::DEFAULT_CONFIG + ['logs_path' => sys_get_temp_dir()],
            static function (string $message): void {
            }
        );
    }
}
