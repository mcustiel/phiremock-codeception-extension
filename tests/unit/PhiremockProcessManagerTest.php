<?php

namespace Mcustiel\Phiremock\Codeception\Extension\Tests\Unit;

use Mcustiel\Phiremock\Codeception\Extension\PhiremockProcessManager;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\Process;

#[CoversClass(PhiremockProcessManager::class)]
class PhiremockProcessManagerTest extends TestCase
{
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
