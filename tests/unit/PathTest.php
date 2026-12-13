<?php

namespace Mcustiel\Phiremock\Codeception\Extension\Tests\Unit;

use Codeception\Configuration;
use Mcustiel\Phiremock\Codeception\Extension\Path;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Path::class)]
class PathTest extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        Configuration::config(dirname(__DIR__, 2) . '/codeception.yml');
    }

    public function testReturnsAnAbsoluteUnixPathUnchanged(): void
    {
        $absolutePath = '/opt/phiremock/bin/phiremock';

        self::assertSame(
            $absolutePath,
            (new Path($absolutePath))->absoluteOrRelativeToCodeceptionDir()
        );
    }

    public function testReturnsAnAbsoluteWindowsDrivePathUnchanged(): void
    {
        $absolutePath = 'C:\\foo\\bar';

        self::assertSame(
            $absolutePath,
            (new Path($absolutePath))->absoluteOrRelativeToCodeceptionDir()
        );
    }

    public function testPrefixesARelativePathWithTheCodeceptionProjectDirectory(): void
    {
        $relativePath = 'vendor/bin/phiremock';

        self::assertSame(
            Configuration::projectDir() . $relativePath,
            (new Path($relativePath))->absoluteOrRelativeToCodeceptionDir()
        );
    }
}
