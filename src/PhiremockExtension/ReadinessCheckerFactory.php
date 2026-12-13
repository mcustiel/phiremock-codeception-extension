<?php

/**
 * This file is part of codeception-phiremock-extension.
 *
 * phiremock-codeception-extension is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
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

use Mcustiel\Phiremock\Client\Connection\Scheme;
use Mcustiel\Phiremock\Client\Factory;
use Mcustiel\Phiremock\Codeception\Extension\ReadinessChecker\CurlChecker;
use Mcustiel\Phiremock\Codeception\Extension\ReadinessChecker\PhiremockClientChecker;

class ReadinessCheckerFactory
{
    /**
     * Wildcard listen addresses cannot be used to connect to the server.
     * Probe the loopback interface instead.
     */
    private const WILDCARD_CONNECT_HOSTS = [
        '0.0.0.0' => '127.0.0.1',
        '::'      => '::1',
        '[::]'    => '::1',
    ];

    public static function create(
        string $host,
        string $port,
        bool $isSecure,
        ?string $certificatePath = null
    ): ReadinessCheckerInterface {
        $connectHost = self::connectHost($host);
        $certificatePath = $isSecure ? $certificatePath : null;

        // The curl checker can trust the configured certificate. Prefer it when
        // a certificate is available, otherwise retain the Phiremock client.
        if ($certificatePath === null && class_exists(Factory::class)) {
            return self::createPhiremockClientChecker($connectHost, $port, $isSecure);
        }

        if (extension_loaded('curl')) {
            return new CurlChecker(
                self::buildBaseUrl($connectHost, $port, $isSecure),
                $certificatePath
            );
        }

        if ($certificatePath !== null) {
            throw new \RuntimeException(
                'Secure readiness checks require the curl extension so the configured certificate can be verified as the CA.'
            );
        }

        if (class_exists(Factory::class)) {
            return self::createPhiremockClientChecker($connectHost, $port, $isSecure);
        }

        throw new \RuntimeException(
            'Config wait_until_ready is enabled but no readiness checker can be run. Check if you have Phiremock Client installed or curl extension enabled.'
        );
    }

    public static function connectHost(string $bindHost): string
    {
        return self::WILDCARD_CONNECT_HOSTS[$bindHost] ?? $bindHost;
    }

    public static function buildBaseUrl(string $host, string $port, bool $isSecure): string
    {
        $url = ($isSecure ? 'https' : 'http') . '://' . self::formatHostForUrl($host);

        return $port !== '' ? $url . ':' . $port : $url;
    }

    public static function formatHostForUrl(string $host): string
    {
        $isBracketed = str_starts_with($host, '[') && str_ends_with($host, ']');
        $isIpv6Literal = str_contains($host, ':');

        return $isIpv6Literal && !$isBracketed ? '[' . $host . ']' : $host;
    }

    private static function createPhiremockClientChecker(
        string $host,
        string $port,
        bool $isSecure
    ): ReadinessCheckerInterface {
        $phiremockClient = Factory::createDefault()
            ->createPhiremockClient(
                $host,
                (int) $port,
                $isSecure ? Scheme::HTTPS : Scheme::HTTP
            );

        return new PhiremockClientChecker($phiremockClient);
    }
}
