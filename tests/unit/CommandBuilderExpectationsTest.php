<?php

namespace Mcustiel\Phiremock\Codeception\Extension\Tests\Unit;

use ErrorException;
use Mcustiel\Phiremock\Codeception\Extension\CommandBuilder;
use Mcustiel\Phiremock\Codeception\Extension\Config;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(CommandBuilder::class)]
class CommandBuilderExpectationsTest extends TestCase
{
    /** @var string */
    private $existingExpectationsPath;
    /** @var string */
    private $missingExpectationsPath;

    protected function setUp(): void
    {
        $suffix = uniqid('phiremock-command-builder-', true);
        $this->existingExpectationsPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . $suffix . '-existing';
        $this->missingExpectationsPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . $suffix . '-missing';
        self::assertTrue(mkdir($this->existingExpectationsPath));
    }

    protected function tearDown(): void
    {
        if (is_dir($this->existingExpectationsPath)) {
            rmdir($this->existingExpectationsPath);
        }
        if (is_dir($this->missingExpectationsPath)) {
            rmdir($this->missingExpectationsPath);
        }
    }

    public function testDoesNotPassExpectationsPathWhenNotConfigured(): void
    {
        set_error_handler(
            static function (int $severity, string $message, string $file, int $line): bool {
                throw new ErrorException($message, 0, $severity, $file, $line);
            },
            E_DEPRECATED
        );

        try {
            $command = $this->buildCommand([]);
        } finally {
            restore_error_handler();
        }

        self::assertNotContains('-e', $command);
    }

    public function testPassesTheConfiguredExpectationsPathWhenTheDirectoryExists(): void
    {
        $command = $this->buildCommand(['expectations_path' => $this->existingExpectationsPath]);

        self::assertSame(
            escapeshellarg($this->existingExpectationsPath),
            $this->expectationsPathArgument($command)
        );
    }

    public function testPassesTheConfiguredExpectationsPathBeforeTheServerCreatesTheDirectory(): void
    {
        self::assertDirectoryDoesNotExist($this->missingExpectationsPath);

        $command = $this->buildCommand(['expectations_path' => $this->missingExpectationsPath]);

        self::assertSame(
            escapeshellarg($this->missingExpectationsPath),
            $this->expectationsPathArgument($command)
        );
        self::assertDirectoryDoesNotExist($this->missingExpectationsPath);
    }

    private function buildCommand(array $overrides): array
    {
        return (new CommandBuilder($this->createConfig($overrides)))->build();
    }

    private function createConfig(array $overrides): Config
    {
        return new Config(
            $overrides + Config::DEFAULT_CONFIG + ['logs_path' => sys_get_temp_dir()],
            static function (string $message): void {
            }
        );
    }

    private function expectationsPathArgument(array $command): string
    {
        $position = array_search('-e', $command, true);
        if ($position === false) {
            self::fail('Expected the phiremock command to contain the -e option.');
        }

        self::assertArrayHasKey($position + 1, $command);
        $argument = $command[$position + 1];
        self::assertIsString($argument);

        return $argument;
    }
}
