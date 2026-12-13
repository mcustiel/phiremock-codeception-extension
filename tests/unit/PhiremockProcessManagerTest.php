<?php

namespace Mcustiel\Phiremock\Codeception\Extension\Tests\Unit;

use Mcustiel\Phiremock\Codeception\Extension\PhiremockProcessManager;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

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
}
