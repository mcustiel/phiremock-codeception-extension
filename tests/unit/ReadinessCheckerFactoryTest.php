<?php

namespace Mcustiel\Phiremock\Codeception\Extension\Tests\Unit;

use Mcustiel\Phiremock\Codeception\Extension\ReadinessChecker\CurlChecker;
use Mcustiel\Phiremock\Codeception\Extension\ReadinessChecker\PhiremockClientChecker;
use Mcustiel\Phiremock\Codeception\Extension\ReadinessCheckerFactory;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(ReadinessCheckerFactory::class)]
class ReadinessCheckerFactoryTest extends TestCase
{
    public function testMapsIpv4WildcardBindAddressToLoopbackForProbes(): void
    {
        self::assertSame('127.0.0.1', ReadinessCheckerFactory::connectHost('0.0.0.0'));
    }

    public function testMapsIpv6WildcardBindAddressesToLoopbackForProbes(): void
    {
        self::assertSame('::1', ReadinessCheckerFactory::connectHost('::'));
        self::assertSame('::1', ReadinessCheckerFactory::connectHost('[::]'));
    }

    public function testPreservesConcreteBindAddresses(): void
    {
        self::assertSame('127.0.0.1', ReadinessCheckerFactory::connectHost('127.0.0.1'));
        self::assertSame('localhost', ReadinessCheckerFactory::connectHost('localhost'));
        self::assertSame('::1', ReadinessCheckerFactory::connectHost('::1'));
    }

    public function testBracketsIpv6LiteralsInProbeUrls(): void
    {
        self::assertSame(
            'http://[::1]:8086',
            ReadinessCheckerFactory::buildBaseUrl('::1', '8086', false)
        );
        self::assertSame(
            'https://[2001:db8::1]:18443',
            ReadinessCheckerFactory::buildBaseUrl('2001:db8::1', '18443', true)
        );
    }

    public function testBuildsHttpAndHttpsUrlsForHostnamesAndIpv4Addresses(): void
    {
        self::assertSame(
            'http://127.0.0.1:18080',
            ReadinessCheckerFactory::buildBaseUrl('127.0.0.1', '18080', false)
        );
        self::assertSame(
            'https://localhost:18443',
            ReadinessCheckerFactory::buildBaseUrl('localhost', '18443', true)
        );
    }

    public function testOmitsThePortFromTheProbeUrlWhenNoneIsConfigured(): void
    {
        self::assertSame(
            'http://localhost',
            ReadinessCheckerFactory::buildBaseUrl('localhost', '', false)
        );
    }

    public function testCreatesThePhiremockClientCheckerForHttpWhenTheClientIsInstalled(): void
    {
        self::assertInstanceOf(
            PhiremockClientChecker::class,
            ReadinessCheckerFactory::create('127.0.0.1', '8086', false)
        );
    }

    public function testUsesTheCurlCheckerForSecureInstancesSoTheCertificateCanBeVerified(): void
    {
        self::assertInstanceOf(
            CurlChecker::class,
            ReadinessCheckerFactory::create('127.0.0.1', '18443', true, '/tmp/certificate.pem')
        );
    }
}
