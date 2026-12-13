<?php

/**
 * This file is part of phiremock-codeception-extension.
 *
 * phiremock-codeception-extension is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * phiremock-codeception-extension is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with phiremock-codeception-extension.  If not, see <http://www.gnu.org/licenses/>.
 */

namespace Mcustiel\Phiremock\Codeception\Extension;

use RuntimeException;
use Symfony\Component\Process\Process;
use Throwable;

/**
 * Manages the current running Phiremock process.
 */
class PhiremockProcessManager
{
    private const STARTUP_CHECK_DELAY_MICROS = 100000;
    private const LOG_TAIL_MAX_LINES = 20;
    private const LOG_TAIL_MAX_BYTES = 65536;

    /** @var Process[] */
    private $processes;

    /** @var callable */
    private $output;

    public function __construct(callable $output)
    {
        $this->processes = [];
        $this->output = $output;
    }

    public function start(Config $config): void
    {
        $commandBuilder = new CommandBuilder($config);
        $arguments = $commandBuilder->build();
        $process = $this->initProcess($arguments);
        $redactedCommandLine = implode(' ', self::redactArguments($arguments));
        call_user_func($this->output, 'Running ' . $redactedCommandLine);

        try {
            $process->start();
        } catch (Throwable) {
            // Do not retain the original exception: its message may contain the passphrase.
            throw new RuntimeException(
                'Phiremock process failed to launch. Command: ' . $redactedCommandLine
            );
        }

        usleep(self::STARTUP_CHECK_DELAY_MICROS);

        if (!$process->isRunning()) {
            throw new RuntimeException(
                $this->buildStartupFailureMessage($process, $commandBuilder, $redactedCommandLine)
            );
        }

        $this->processes[$process->getPid()] = $process;
    }

    public function stop(): void
    {
        foreach ($this->processes as $pid => $process) {
            call_user_func($this->output, "Stopping phiremock process with pid: " . $pid);
            $process->stop(3);
        }
        $this->processes = [];
    }

    public function isRunning(): bool
    {
        foreach ($this->processes as $process) {
            if (!$process->isRunning()) {
                return false;
            }
        }

        return true;
    }

    /**
     * Returns a copy of the command arguments with the token following the passphrase flag masked.
     */
    public static function redactArguments(array $arguments): array
    {
        $redacted = [];
        $redactNext = false;

        foreach ($arguments as $argument) {
            if ($redactNext) {
                $redacted[] = '***';
                $redactNext = false;
                continue;
            }

            $redacted[] = $argument;
            if ($argument === '-s') {
                $redactNext = true;
            }
        }

        return $redacted;
    }

    private function buildStartupFailureMessage(
        Process $process,
        CommandBuilder $commandBuilder,
        string $redactedCommandLine
    ): string {
        $exitCode = $process->getExitCode();
        $message = sprintf(
            'Phiremock process failed to start. Exit code: %s. Command: %s',
            $exitCode === null ? 'unknown' : (string) $exitCode,
            $redactedCommandLine
        );

        $logTail = $this->readLogTail($commandBuilder->getLogFilePath());
        if ($logTail !== null && $logTail !== '') {
            $message .= PHP_EOL . 'Log output:' . PHP_EOL . $logTail;
        }

        return $message;
    }

    private function readLogTail(string $logFile): ?string
    {
        if (!is_file($logFile) || !is_readable($logFile)) {
            return null;
        }

        $handle = @fopen($logFile, 'rb');
        if ($handle === false) {
            return null;
        }

        try {
            return $this->readLastLines($handle, self::LOG_TAIL_MAX_LINES, self::LOG_TAIL_MAX_BYTES);
        } finally {
            fclose($handle);
        }
    }

    /**
     * @param resource $handle
     */
    private function readLastLines($handle, int $maxLines, int $maxBytes): string
    {
        fseek($handle, 0, SEEK_END);
        $position = ftell($handle);
        if ($position === false) {
            return '';
        }

        $buffer = '';
        while ($position > 0 && strlen($buffer) < $maxBytes && substr_count($buffer, "\n") <= $maxLines) {
            $bytesToRead = min(4096, $position, $maxBytes - strlen($buffer));
            if ($bytesToRead <= 0) {
                break;
            }

            $position -= $bytesToRead;
            fseek($handle, $position);
            $chunk = fread($handle, $bytesToRead);
            if ($chunk === false) {
                break;
            }
            $buffer = $chunk . $buffer;
        }

        $lines = preg_split('/\r\n|\r|\n/', rtrim($buffer, "\r\n"));
        if ($lines === false) {
            return '';
        }

        return implode(PHP_EOL, array_slice($lines, -$maxLines));
    }

    private function initProcess(array $arguments): Process
    {
        return Process::fromShellCommandline(implode(' ', $arguments));
    }
}
