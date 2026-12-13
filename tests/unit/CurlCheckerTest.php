<?php

namespace Mcustiel\Phiremock\Codeception\Extension\Tests\Unit;

use Mcustiel\Phiremock\Codeception\Extension\ReadinessChecker\CurlChecker;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(CurlChecker::class)]
class CurlCheckerTest extends TestCase
{
    public function testTreatsTwoHundredRangeStatusesAsReady(): void
    {
        self::assertTrue(CurlChecker::isSuccessfulStatus(200));
        self::assertTrue(CurlChecker::isSuccessfulStatus(204));
        self::assertTrue(CurlChecker::isSuccessfulStatus(299));
    }

    public function testRejectsMissingAndNonSuccessfulStatuses(): void
    {
        self::assertFalse(CurlChecker::isSuccessfulStatus(0));
        self::assertFalse(CurlChecker::isSuccessfulStatus(199));
        self::assertFalse(CurlChecker::isSuccessfulStatus(300));
        self::assertFalse(CurlChecker::isSuccessfulStatus(404));
        self::assertFalse(CurlChecker::isSuccessfulStatus(500));
    }

    public function testEachReadinessAttemptHasBoundedTimeouts(): void
    {
        self::assertGreaterThan(0, CurlChecker::CONNECT_TIMEOUT_SECONDS);
        self::assertGreaterThan(0, CurlChecker::REQUEST_TIMEOUT_SECONDS);
        self::assertLessThanOrEqual(
            CurlChecker::REQUEST_TIMEOUT_SECONDS,
            CurlChecker::CONNECT_TIMEOUT_SECONDS
        );
        self::assertLessThanOrEqual(5, CurlChecker::REQUEST_TIMEOUT_SECONDS);
    }
}
