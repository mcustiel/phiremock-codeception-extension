<?php

/**
 * This file is part of phiremock-codeception-extension.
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

use Codeception\Configuration;
use Codeception\Exception\ConfigurationException;

class Config
{
    public const DEFAULT_INTERFACE = '0.0.0.0';
    public const DEFAULT_PORT = 8086;
    public const DEFAULT_PHIREMOCK_PATH = 'vendor/bin/phiremock';
    public const DEFAULT_DELAY = 0;
    public const DEFAULT_DEBUG_MODE = false;
    public const DEFAULT_EXPECTATIONS_PATH = null;
    public const DEFAULT_CERTIFICATE = null;
    public const DEFAULT_CERTIFICATE_KEY = null;
    public const DEFAULT_CERTIFICATE_PASSPHRASE = null;
    public const DEFAULT_SERVER_FACTORY = 'default';
    public const DEFAULT_EXTRA_INSTANCES = [];
    public const DEFAULT_SUITES = [];
    public const DEFAULT_WAIT_UNTIL_READY = false;
    public const DEFAULT_WAIT_UNTIL_READY_TIMEOUT = 30;
    public const DEFAULT_WAIT_UNTIL_READY_INTERVAL_MICROS = 50000;

    public const DEFAULT_CONFIG = [
        'listen'                    => self::DEFAULT_INTERFACE . ':' . self::DEFAULT_PORT,
        'debug'                     => self::DEFAULT_DEBUG_MODE,
        'start_delay'               => self::DEFAULT_DELAY,
        'bin_path'                  => self::DEFAULT_PHIREMOCK_PATH,
        'expectations_path'         => self::DEFAULT_EXPECTATIONS_PATH,
        'server_factory'            => self::DEFAULT_SERVER_FACTORY,
        'certificate'               => self::DEFAULT_CERTIFICATE,
        'certificate_key'           => self::DEFAULT_CERTIFICATE_KEY,
        'cert_passphrase'           => self::DEFAULT_CERTIFICATE_PASSPHRASE,
        'extra_instances'           => self::DEFAULT_EXTRA_INSTANCES,
        'suites'                    => self::DEFAULT_SUITES,
        'wait_until_ready'          => self::DEFAULT_WAIT_UNTIL_READY,
        'wait_until_ready_timeout'  => self::DEFAULT_WAIT_UNTIL_READY_TIMEOUT,
        'wait_until_ready_interval' => self::DEFAULT_WAIT_UNTIL_READY_INTERVAL_MICROS,
    ];

    /** @var string */
    private $interface;
    /** @var int */
    private $port;
    /** @var int */
    private $delay;
    /** @var bool */
    private $debug;
    /** @var Path */
    private $phiremockPath;
    /** @var Path */
    private $expectationsPath;
    /** @var Path */
    private $logsPath;
    /** @var string */
    private $serverFactory;
    /** @var Path */
    private $certificate;
    /** @var Path */
    private $certificateKey;
    /** @var string */
    private $certificatePassphrase;
    /** @var Config[] */
    private $extraInstances;
    /** @var string[] */
    private $suites;
    /** @var callable */
    private $output;
    /** @var bool */
    private $waitUntilReady;
    /** @var int */
    private $waitUntilReadyTimeout;
    /** @var int */
    private $waitUntilReadyCheckIntervalMicros;

    /** @throws ConfigurationException */
    public function __construct(array $config, callable $output)
    {
        $this->output = $output;
        $this->initInterfaceAndPort($config);
        $this->initExpectationsPath($config);
        $this->initServerFactory($config);
        $this->initDelay($config);
        $this->phiremockPath = new Path($this->getNonEmptyStringOption($config, 'bin_path'));
        $this->logsPath = new Path($this->getNonEmptyStringOption($config, 'logs_path'));
        $this->debug = (bool) $config['debug'];
        $this->initCertificates($config);
        $this->certificatePassphrase = $config['cert_passphrase'];
        $this->initExtraInstances($config);
        $this->suites = $this->initSuites($config);
        $this->waitUntilReady = (bool) $config['wait_until_ready'];
        $this->waitUntilReadyTimeout = (int) $config['wait_until_ready_timeout'];
        $this->waitUntilReadyCheckIntervalMicros = (int) $config['wait_until_ready_interval'];
    }

    public function getSuites(): array
    {
        return $this->suites;
    }

    public function getInterface(): string
    {
        return $this->interface;
    }

    public function getPort(): int
    {
        return $this->port;
    }

    public function isDebugMode(): bool
    {
        return $this->debug;
    }

    public function getPhiremockPath(): string
    {
        return $this->phiremockPath->absoluteOrRelativeToCodeceptionDir();
    }

    public function getExpectationsPath(): ?string
    {
        return $this->expectationsPath ? $this->expectationsPath->absoluteOrRelativeToCodeceptionDir() : null;
    }

    public function getCertificatePath(): ?string
    {
        return $this->certificate ? $this->certificate->absoluteOrRelativeToCodeceptionDir() : null;
    }

    public function getCertificateKeyPath(): ?string
    {
        return $this->certificateKey ? $this->certificateKey->absoluteOrRelativeToCodeceptionDir() : null;
    }

    public function getCertificatePassphrase(): ?string
    {
        return $this->certificatePassphrase;
    }

    public function getLogsPath(): string
    {
        return $this->logsPath->absoluteOrRelativeToCodeceptionDir();
    }

    public function getServerFactory(): ?string
    {
        return $this->serverFactory;
    }

    public function getDelay(): int
    {
        return $this->delay;
    }

    public function getExtraInstances(): array
    {
        return $this->extraInstances;
    }

    public function isSecure(): bool
    {
        return $this->getCertificatePath() !== null
            && $this->getCertificateKeyPath() !== null;
    }

    public function waitUntilReady(): bool
    {
        return $this->waitUntilReady;
    }

    public function getWaitUntilReadyTimeout(): int
    {
        return $this->waitUntilReadyTimeout;
    }

    public function getWaitUntilReadyIntervalMicros(): int
    {
        return $this->waitUntilReadyCheckIntervalMicros;
    }

    /** @throws ConfigurationException */
    public static function getDefaultLogsPath(): string
    {
        return Configuration::outputDir();
    }

    /** @throws ConfigurationException */
    private function initInterfaceAndPort(array $config): void
    {
        $listen = array_key_exists('listen', $config) ? $config['listen'] : null;
        if ($listen === null) {
            $this->interface = self::DEFAULT_INTERFACE;
            $this->port = self::DEFAULT_PORT;
            return;
        }
        if (!is_string($listen)) {
            throw new ConfigurationException('The "listen" option must be a string in the form "host" or "host:port"');
        }

        $listen = trim($listen);
        if ($listen === '') {
            throw new ConfigurationException('The "listen" option must not be empty');
        }

        [$interface, $port] = $this->splitListen($listen);
        if ($interface === '') {
            throw new ConfigurationException('The "listen" option must contain a non-empty interface');
        }

        $this->interface = $interface;
        $this->port = $this->parsePort($port);
    }

    /**
     * @return array{0: string, 1: ?string}
     *
     * @throws ConfigurationException
     */
    private function splitListen(string $listen): array
    {
        if ($listen[0] === '[') {
            return $this->splitBracketedListen($listen);
        }

        if (substr_count($listen, ':') > 1) {
            $this->ensureIpv6InterfaceIsValid($listen);

            return [$listen, null];
        }

        $parts = explode(':', $listen, 2);

        return [$parts[0], $parts[1] ?? null];
    }

    /**
     * @return array{0: string, 1: ?string}
     *
     * @throws ConfigurationException
     */
    private function splitBracketedListen(string $listen): array
    {
        $closingBracket = strpos($listen, ']');
        if ($closingBracket === false) {
            throw new ConfigurationException('The "listen" option contains an invalid IPv6 address');
        }

        $interface = substr($listen, 1, $closingBracket - 1);
        $this->ensureIpv6InterfaceIsValid($interface);

        $remainder = substr($listen, $closingBracket + 1);
        if ($remainder === '') {
            return [$interface, null];
        }
        if ($remainder[0] !== ':') {
            throw new ConfigurationException('The "listen" option contains an invalid IPv6 address');
        }

        return [$interface, substr($remainder, 1)];
    }

    /** @throws ConfigurationException */
    private function ensureIpv6InterfaceIsValid(string $interface): void
    {
        if (filter_var($interface, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) === false) {
            throw new ConfigurationException('The "listen" option must contain a valid IPv6 address');
        }
    }

    /** @throws ConfigurationException */
    private function parsePort(?string $port): int
    {
        if ($port === null) {
            return self::DEFAULT_PORT;
        }
        if ($port === '' || !ctype_digit($port)) {
            throw new ConfigurationException('The "listen" option must contain a valid port between 1 and 65535');
        }

        $portNumber = (int) $port;
        if ($portNumber < 1 || $portNumber > 65535) {
            throw new ConfigurationException('The "listen" option must contain a valid port between 1 and 65535');
        }

        return $portNumber;
    }

    private function initExpectationsPath(array $config): void
    {
        $this->expectationsPath = isset($config['expectations_path']) ? new Path($config['expectations_path']) : null;
    }

    private function initServerFactory(array $config): void
    {
        $factory = null;
        if (isset($config['server_factory'])) {
            $factoryClassConfig = $config['server_factory'];
            if ($factoryClassConfig !== 'default') {
                $factory = $config['server_factory'];
            }
        }
        $this->serverFactory = $factory;
    }

    /** @throws ConfigurationException */
    private function initDelay(array $config): void
    {
        if (array_key_exists('startDelay', $config)) {
            call_user_func($this->output, 'PHIREMOCK/DEPRECATION: startDelay option is deprecated and will be removed. Please use start_delay');
            $this->delay = $this->parseDelay($config['startDelay']);
            return;
        }

        $startDelay = array_key_exists('start_delay', $config) ? $config['start_delay'] : self::DEFAULT_DELAY;
        $this->delay = $this->parseDelay($startDelay);
    }

    /** @throws ConfigurationException */
    private function parseDelay($value): int
    {
        if (is_int($value) && $value >= 0) {
            return $value;
        }
        if (is_string($value) && ctype_digit($value)) {
            return (int) $value;
        }

        throw new ConfigurationException(
            sprintf('Invalid "start_delay" option: expected a non-negative integer or numeric string, got %s', get_debug_type($value))
        );
    }

    /** @throws ConfigurationException */
    private function initSuites(array $config): array
    {
        $suites = array_key_exists('suites', $config) ? $config['suites'] : self::DEFAULT_SUITES;
        if (!is_array($suites)) {
            throw new ConfigurationException('The "suites" option must be an array of strings');
        }

        foreach ($suites as $suite) {
            if (!is_string($suite)) {
                throw new ConfigurationException('The "suites" option must be an array of strings');
            }
        }

        return $suites;
    }

    /** @throws ConfigurationException */
    private function initExtraInstances(array $config): void
    {
        $this->extraInstances = self::DEFAULT_EXTRA_INSTANCES;
        $extraInstances = array_key_exists('extra_instances', $config) ? $config['extra_instances'] : self::DEFAULT_EXTRA_INSTANCES;
        if (!is_array($extraInstances)) {
            throw new ConfigurationException('The "extra_instances" option must be an array');
        }

        foreach ($extraInstances as $extraInstance) {
            if (!is_array($extraInstance)) {
                throw new ConfigurationException('The "extra_instances" option must be an array of configurations');
            }
            $instanceConfig = $extraInstance + self::DEFAULT_CONFIG;
            if (!array_key_exists('logs_path', $instanceConfig)) {
                $instanceConfig['logs_path'] = self::getDefaultLogsPath();
            }
            unset($instanceConfig['extra_instances']);
            $this->extraInstances[] = new self($instanceConfig, $this->output);
        }
    }

    /** @throws ConfigurationException */
    private function initCertificates(array $config): void
    {
        $certificate = array_key_exists('certificate', $config) ? $config['certificate'] : null;
        $certificateKey = array_key_exists('certificate_key', $config) ? $config['certificate_key'] : null;

        if ($certificate !== null) {
            $certificate = $this->ensureNonEmptyString($certificate, 'certificate');
        }
        if ($certificateKey !== null) {
            $certificateKey = $this->ensureNonEmptyString($certificateKey, 'certificate_key');
        }

        if ($certificate === null && $certificateKey === null) {
            $this->certificate = null;
            $this->certificateKey = null;
            return;
        }
        if ($certificate === null) {
            throw new ConfigurationException('The "certificate" option is required when "certificate_key" is configured');
        }
        if ($certificateKey === null) {
            throw new ConfigurationException('The "certificate_key" option is required when "certificate" is configured');
        }

        $this->certificate = new Path($certificate);
        $this->certificateKey = new Path($certificateKey);
    }

    /** @throws ConfigurationException */
    private function getNonEmptyStringOption(array $config, string $key): string
    {
        $value = array_key_exists($key, $config) ? $config[$key] : null;

        return $this->ensureNonEmptyString($value, $key);
    }

    /** @throws ConfigurationException */
    private function ensureNonEmptyString($value, string $key): string
    {
        if (!is_string($value) || trim($value) === '') {
            throw new ConfigurationException(sprintf('The "%s" option must be a non-empty string', $key));
        }

        return $value;
    }
}
