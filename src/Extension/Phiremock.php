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

namespace Codeception\Extension;

use Codeception\Event\SuiteEvent;
use Codeception\Exception\ConfigurationException;
use Codeception\Extension as CodeceptionExtension;
use Codeception\Suite;
use Mcustiel\Phiremock\Codeception\Extension\Config;
use Mcustiel\Phiremock\Codeception\Extension\FailureReportingReadinessCheckerInterface;
use Mcustiel\Phiremock\Codeception\Extension\PhiremockProcessManager;
use Mcustiel\Phiremock\Codeception\Extension\ReadinessCheckerFactory;
use Mcustiel\Phiremock\Codeception\Extension\ReadinessCheckerInterface;

class Phiremock extends CodeceptionExtension
{
    /** @var array */
    public static $events = [
        'suite.before' => 'startProcess',
        'suite.after'  => 'stopProcess',
    ];

    /** @var array */
    protected array $config = Config::DEFAULT_CONFIG;

    /** @var PhiremockProcessManager */
    private $process;

    /** @var Config */
    private $extensionConfig;

    /** @var Config[] */
    private $startedInstances = [];

    /**  @throws ConfigurationException */
    public function __construct(
        array $config,
        array $options,
        ?PhiremockProcessManager $process = null
    ) {
        $this->setDefaultLogsPath();
        parent::__construct($config, $options);
        $this->extensionConfig = new Config($this->config, $this->getOutputCallable());
        $this->initProcess($process);
    }

    public function startProcess(SuiteEvent $event): void
    {
        $suite = $event->getSuite();
        $startedInstances = [];

        if ($this->mustRunForSuite($suite, $this->extensionConfig->getSuites())) {
            $this->writeln('Starting default phiremock instance...');
            $this->process->start($this->extensionConfig);
            $startedInstances[] = $this->extensionConfig;
        }

        foreach ($this->extensionConfig->getExtraInstances() as $configInstance) {
            if ($this->mustRunForSuite($suite, $configInstance->getSuites())) {
                $this->writeln('Starting extra phiremock instance...');
                $this->process->start($configInstance);
                $startedInstances[] = $configInstance;
            }
        }

        $this->startedInstances = $startedInstances;

        if ($startedInstances === []) {
            return;
        }

        $this->executeDelay();
        $this->waitUntilReady($startedInstances);
    }

    public function stopProcess(): void
    {
        if ($this->startedInstances === []) {
            return;
        }

        $this->writeln('Stopping phiremock...');
        $this->process->stop();
        $this->startedInstances = [];
    }

    public function getOutputCallable(): callable
    {
        return function (string $message) {
            $this->writeln($message);
        };
    }

    private function mustRunForSuite(Suite $suite, array $allowedSuites): bool
    {
        return empty($allowedSuites) || in_array($suite->getBaseName(), $allowedSuites, true);
    }

    private function executeDelay(): void
    {
        $delay = $this->extensionConfig->getDelay();
        if ($delay > 0) {
            sleep($delay);
        }
    }

    private function initProcess(?PhiremockProcessManager $process): void
    {
        $this->process = $process ?? new PhiremockProcessManager($this->getOutputCallable());
    }

    /** @throws ConfigurationException */
    private function setDefaultLogsPath(): void
    {
        if (!isset($this->config['logs_path'])) {
            $this->config['logs_path'] = Config::getDefaultLogsPath();
        }
    }

    /**
     * @param Config[] $instances
     */
    private function waitUntilReady(array $instances): void
    {
        $instancesToWaitFor = \array_filter(
            $instances,
            static function (Config $instance): bool {
                return $instance->waitUntilReady();
            }
        );

        if ($instancesToWaitFor === []) {
            return;
        }

        $this->writeln('Waiting until Phiremock is ready...');

        foreach ($instancesToWaitFor as $instance) {
            $this->waitForInstance($instance);
        }

        $this->writeln('Phiremock is ready!');
    }

    private function waitForInstance(Config $instance): void
    {
        $readinessChecker = ReadinessCheckerFactory::create(
            $instance->getInterface(),
            $instance->getPort(),
            $instance->isSecure(),
            $instance->getCertificatePath()
        );

        $start = \microtime(true);
        $interval = $instance->getWaitUntilReadyIntervalMicros();
        $timeout = $instance->getWaitUntilReadyTimeout();
        while (true) {
            if (!$this->process->isRunning()) {
                throw new \RuntimeException(
                    \sprintf(
                        'Phiremock process on %s:%s exited before becoming ready',
                        $instance->getInterface(),
                        $instance->getPort()
                    )
                );
            }

            if ($readinessChecker->isReady()) {
                return;
            }
            \usleep($interval);
            $elapsed = (int) (\microtime(true) - $start);

            if ($elapsed > $timeout) {
                throw new \RuntimeException(
                    \sprintf(
                        'Phiremock failed to start on %s:%s within %d seconds%s',
                        $instance->getInterface(),
                        $instance->getPort(),
                        $timeout,
                        $this->formatReadinessFailure($readinessChecker)
                    )
                );
            }
        }
    }

    private function formatReadinessFailure(ReadinessCheckerInterface $readinessChecker): string
    {
        if (!$readinessChecker instanceof FailureReportingReadinessCheckerInterface) {
            return '';
        }

        $message = $readinessChecker->getLastFailureMessage();

        return $message !== null && $message !== '' ? ' Last error: ' . $message : '';
    }
}
