<?php

namespace Mcustiel\Phiremock\Codeception\Extension\Tests\Unit;

use Mcustiel\Phiremock\Codeception\Extension\CommandBuilder;
use Mcustiel\Phiremock\Codeception\Extension\Config;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use RuntimeException;

#[CoversClass(CommandBuilder::class)]
class CommandBuilderTest extends TestCase
{
    /** @var string */
    private $baseDir;

    protected function setUp(): void
    {
        $this->baseDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'phiremock command builder ' . uniqid('', true);
        mkdir($this->baseDir . DIRECTORY_SEPARATOR . 'bin dir', 0777, true);
        mkdir($this->baseDir . DIRECTORY_SEPARATOR . 'expectations dir', 0777, true);
        mkdir($this->baseDir . DIRECTORY_SEPARATOR . 'cert dir', 0777, true);
        mkdir($this->baseDir . DIRECTORY_SEPARATOR . 'logs dir', 0777, true);
        touch($this->baseDir . DIRECTORY_SEPARATOR . 'bin dir' . DIRECTORY_SEPARATOR . 'phiremock');
        touch($this->baseDir . DIRECTORY_SEPARATOR . 'cert dir' . DIRECTORY_SEPARATOR . 'server.pem');
        touch($this->baseDir . DIRECTORY_SEPARATOR . 'cert dir' . DIRECTORY_SEPARATOR . 'server.key');
    }

    protected function tearDown(): void
    {
        $this->removeDirectory($this->baseDir);
    }

    public function testEscapesEveryDynamicTokenAndQuotesTheLogFilePath(): void
    {
        $binPath = $this->pathTo('bin dir', 'phiremock');
        $expectationsPath = $this->pathTo('expectations dir');
        $certificatePath = $this->pathTo('cert dir', 'server.pem');
        $certificateKeyPath = $this->pathTo('cert dir', 'server.key');
        $logsPath = $this->pathTo('logs dir');
        $interface = '127.0.0.1';
        $port = '18080';
        $passphrase = 'pass phrase';

        $command = (new CommandBuilder($this->createConfig([
            'listen'                    => $interface . ':' . $port,
            'bin_path'                  => $binPath,
            'expectations_path'         => $expectationsPath,
            'certificate'               => $certificatePath,
            'certificate_key'           => $certificateKeyPath,
            'cert_passphrase'           => $passphrase,
        ])))->build();

        self::assertSame('exec ' . escapeshellarg($binPath), $command[0]);
        $this->assertEscapedTokenAppearsOnce($command, $interface);
        $this->assertEscapedTokenAppearsOnce($command, $port);
        $this->assertEscapedTokenAppearsOnce($command, $expectationsPath);
        $this->assertEscapedTokenAppearsOnce($command, $certificatePath);
        $this->assertEscapedTokenAppearsOnce($command, $certificateKeyPath);
        $this->assertEscapedTokenAppearsOnce($command, $passphrase);

        self::assertContains('-t', $command);
        self::assertContains('-k', $command);
        self::assertContains('-s', $command);

        $logFilePath = $logsPath . DIRECTORY_SEPARATOR . 'phiremock.log';
        $redirectPosition = array_search('>', $command, true);
        self::assertNotFalse($redirectPosition);
        self::assertSame(escapeshellarg($logFilePath), $command[$redirectPosition + 1]);
        self::assertSame('2>&1', $command[$redirectPosition + 2]);
    }

    public function testDoesNotEmitCertificateArgumentsWhenTheCertificateIsNotComplete(): void
    {
        $command = (new CommandBuilder($this->createConfig([
            'bin_path'    => $this->pathTo('bin dir', 'phiremock'),
            'certificate' => $this->pathTo('cert dir', 'server.pem'),
        ])))->build();

        self::assertNotContains('-t', $command);
        self::assertNotContains('-k', $command);
        self::assertNotContains('-s', $command);
    }

    public function testDoesNotEmitExpectationsPathByDefaultAndTriggersNoDeprecation(): void
    {
        set_error_handler(static function (int $severity, string $message): bool {
            if ($severity === E_DEPRECATED) {
                throw new RuntimeException('Deprecation triggered: ' . $message);
            }
            return false;
        });

        try {
            $command = (new CommandBuilder($this->createConfig([
                'bin_path' => $this->pathTo('bin dir', 'phiremock'),
            ])))->build();
        } finally {
            restore_error_handler();
        }

        self::assertNotContains('-e', $command);
    }

    private function createConfig(array $overrides): Config
    {
        return new Config(
            $overrides + Config::DEFAULT_CONFIG + ['logs_path' => $this->pathTo('logs dir')],
            static function (string $message): void {
            }
        );
    }

    private function pathTo(string ...$parts): string
    {
        return $this->baseDir . DIRECTORY_SEPARATOR . implode(DIRECTORY_SEPARATOR, $parts);
    }

    private function assertEscapedTokenAppearsOnce(array $commandLine, string $value): void
    {
        $occurrences = array_keys($commandLine, escapeshellarg($value), true);

        self::assertCount(
            1,
            $occurrences,
            sprintf('Expected "%s" to appear exactly once as an escaped token.', $value)
        );
    }

    private function removeDirectory(string $directory): void
    {
        if (!is_dir($directory)) {
            return;
        }

        foreach (scandir($directory) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }

            $path = $directory . DIRECTORY_SEPARATOR . $entry;
            if (is_dir($path)) {
                $this->removeDirectory($path);
            } else {
                unlink($path);
            }
        }

        rmdir($directory);
    }
}
