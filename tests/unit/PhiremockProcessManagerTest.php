<?php

namespace Mcustiel\Phiremock\Codeception\Extension\Tests\Unit;

use Mcustiel\Phiremock\Codeception\Extension\PhiremockProcessManager;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(PhiremockProcessManager::class)]
class PhiremockProcessManagerTest extends TestCase
{
    public function testRedactsASingleQuotedCertificatePassphrase(): void
    {
        $commandLine = "exec '/usr/bin/phiremock' -i '0.0.0.0' -p '8086' -s 'secret pass' > '/tmp/phiremock.log' 2>&1";

        self::assertSame(
            "exec '/usr/bin/phiremock' -i '0.0.0.0' -p '8086' -s *** > '/tmp/phiremock.log' 2>&1",
            PhiremockProcessManager::redactCommandLine($commandLine)
        );
    }

    public function testRedactsADoubleQuotedCertificatePassphrase(): void
    {
        $commandLine = 'phiremock -s "secret pass" > /tmp/phiremock.log 2>&1';

        self::assertSame(
            'phiremock -s *** > /tmp/phiremock.log 2>&1',
            PhiremockProcessManager::redactCommandLine($commandLine)
        );
    }

    public function testRedactsASingleQuotedCertificatePassphraseContainingAQuote(): void
    {
        $commandLine = 'phiremock -s ' . escapeshellarg("pa'ss word") . ' > /tmp/phiremock.log 2>&1';

        self::assertSame(
            'phiremock -s *** > /tmp/phiremock.log 2>&1',
            PhiremockProcessManager::redactCommandLine($commandLine)
        );
    }

    public function testRedactsABareCertificatePassphrase(): void
    {
        $commandLine = 'phiremock -s secret > /tmp/phiremock.log 2>&1';

        self::assertSame(
            'phiremock -s *** > /tmp/phiremock.log 2>&1',
            PhiremockProcessManager::redactCommandLine($commandLine)
        );
    }

    public function testLeavesACommandWithoutACertificatePassphraseUnchanged(): void
    {
        $commandLine = "exec '/usr/bin/phiremock' -i '0.0.0.0' -p '8086' > '/tmp/phiremock.log' 2>&1";

        self::assertSame($commandLine, PhiremockProcessManager::redactCommandLine($commandLine));
    }
}
