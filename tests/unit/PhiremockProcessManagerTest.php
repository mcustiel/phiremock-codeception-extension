<?php

namespace Mcustiel\Phiremock\Codeception\Extension\Tests\Unit;

use Mcustiel\Phiremock\Codeception\Extension\PhiremockProcessManager;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\Process;

#[CoversClass(PhiremockProcessManager::class)]
class PhiremockProcessManagerTest extends TestCase
{
    public function testRedactsThePassphraseWithoutTouchingAPathTokenContainingTheFlag(): void
    {
        $arguments = [
            "exec '/usr/bin/phiremock'",
            '-i',
            "'0.0.0.0'",
            '-p',
            "'8086'",
            '-k',
            "'/tmp/key-s '",
            '-s',
            "'secret pass'",
            '>',
            "'/tmp/phiremock.log'",
            '2>&1',
        ];

        $redacted = PhiremockProcessManager::redactArguments($arguments);

        self::assertSame(
            [
                "exec '/usr/bin/phiremock'",
                '-i',
                "'0.0.0.0'",
                '-p',
                "'8086'",
                '-k',
                "'/tmp/key-s '",
                '-s',
                '***',
                '>',
                "'/tmp/phiremock.log'",
                '2>&1',
            ],
            $redacted
        );
        self::assertSame("'/tmp/key-s '", $arguments[6]);
        self::assertSame("'secret pass'", $arguments[8]);
    }

    public function testRedactsASingleQuotedPassphraseArgument(): void
    {
        $arguments = ['phiremock', '-s', "'secret pass'", '>', "'/tmp/phiremock.log'", '2>&1'];

        self::assertSame(
            ['phiremock', '-s', '***', '>', "'/tmp/phiremock.log'", '2>&1'],
            PhiremockProcessManager::redactArguments($arguments)
        );
    }

    public function testRedactsADoubleQuotedPassphraseArgument(): void
    {
        $arguments = ['phiremock', '-s', '"secret pass"', '>', '/tmp/phiremock.log', '2>&1'];

        self::assertSame(
            ['phiremock', '-s', '***', '>', '/tmp/phiremock.log', '2>&1'],
            PhiremockProcessManager::redactArguments($arguments)
        );
    }

    public function testRedactsABarePassphraseArgument(): void
    {
        $arguments = ['phiremock', '-s', 'secret', '>', '/tmp/phiremock.log', '2>&1'];

        self::assertSame(
            ['phiremock', '-s', '***', '>', '/tmp/phiremock.log', '2>&1'],
            PhiremockProcessManager::redactArguments($arguments)
        );
    }

    public function testLeavesArgumentsWithoutAPassphraseFlagUnchanged(): void
    {
        $arguments = ["exec '/usr/bin/phiremock'", '-i', "'0.0.0.0'", '-p', "'8086'", '>', "'/tmp/phiremock.log'", '2>&1'];

        self::assertSame($arguments, PhiremockProcessManager::redactArguments($arguments));
    }

    public function testReportsRunningWhenNoProcessIsTracked(): void
    {
        self::assertTrue($this->createManager()->isRunning());
    }

    public function testReportsRunningWhenEveryTrackedProcessIsRunning(): void
    {
        $manager = $this->createManagerWithProcessStates(true, true);

        self::assertTrue($manager->isRunning());
    }

    public function testReportsNotRunningWhenAnyTrackedProcessHasExited(): void
    {
        $manager = $this->createManagerWithProcessStates(true, false);

        self::assertFalse($manager->isRunning());
    }

    private function createManager(): PhiremockProcessManager
    {
        return new PhiremockProcessManager(static function (string $message): void {
        });
    }

    private function createManagerWithProcessStates(bool ...$runningStates): PhiremockProcessManager
    {
        $manager = $this->createManager();
        $processes = [];

        foreach ($runningStates as $index => $isRunning) {
            $process = $this->createStub(Process::class);
            $process->method('isRunning')->willReturn($isRunning);
            $processes[1000 + $index] = $process;
        }

        $processesProperty = new \ReflectionProperty(PhiremockProcessManager::class, 'processes');
        $processesProperty->setValue($manager, $processes);

        return $manager;
    }
}
