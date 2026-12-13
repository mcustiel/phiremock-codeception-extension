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

namespace Mcustiel\Phiremock\Codeception\Extension\ReadinessChecker;

use Mcustiel\Phiremock\Codeception\Extension\FailureReportingReadinessCheckerInterface;

class CurlChecker implements FailureReportingReadinessCheckerInterface
{
    /**
     * Keep every attempt short so a blackholed address cannot block the
     * surrounding wait_until_ready deadline for long.
     */
    public const CONNECT_TIMEOUT_SECONDS = 1;
    public const REQUEST_TIMEOUT_SECONDS = 2;

    private const RESET_PATH = '/__phiremock/reset';

    /** @var string */
    private $url;

    /** @var string|null */
    private $certificatePath;

    /** @var string|null */
    private $lastFailureMessage;

    public function __construct(string $url, ?string $certificatePath = null)
    {
        $this->url = rtrim($url, '/');
        $this->certificatePath = $certificatePath;
        $this->lastFailureMessage = null;
    }

    public function isReady(): bool
    {
        $this->lastFailureMessage = null;

        $curlHandle = \curl_init();
        if ($curlHandle === false) {
            $this->lastFailureMessage = 'Unable to initialise curl';

            return false;
        }

        \curl_setopt_array($curlHandle, [
            CURLOPT_URL            => $this->url . self::RESET_PATH,
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => self::CONNECT_TIMEOUT_SECONDS,
            CURLOPT_TIMEOUT        => self::REQUEST_TIMEOUT_SECONDS,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ]);

        if ($this->certificatePath !== null) {
            \curl_setopt($curlHandle, CURLOPT_CAINFO, $this->certificatePath);
        }

        $output = \curl_exec($curlHandle);
        $statusCode = (int) \curl_getinfo($curlHandle, CURLINFO_RESPONSE_CODE);
        $curlError = \curl_error($curlHandle);
        \curl_close($curlHandle);

        if ($output === false) {
            $this->lastFailureMessage = $curlError !== '' ? $curlError : 'Request failed';

            return false;
        }

        if (!self::isSuccessfulStatus($statusCode)) {
            $this->lastFailureMessage = \sprintf('Unexpected HTTP status code %d', $statusCode);

            return false;
        }

        return true;
    }

    public function getLastFailureMessage(): ?string
    {
        return $this->lastFailureMessage;
    }

    public static function isSuccessfulStatus(int $statusCode): bool
    {
        return $statusCode >= 200 && $statusCode < 300;
    }
}
