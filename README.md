# Phiremock Codeception Extension

Phiremock Codeception Extension starts and stops [Phiremock Server](https://github.com/mcustiel/phiremock-server) around your Codeception suites. It can launch a default server instance and any number of additional instances, wait until each one is ready, and shut them down when the suite ends. Use it when acceptance tests need a real HTTP or HTTPS endpoint that returns controlled responses.

Phiremock Codeception Extension gives you:

* Phiremock Server started during Codeception's `suite.before` event and stopped during `suite.after`.
* One default instance plus any number of extra instances, each with its own configuration.
* Per-instance suite filtering by Codeception suite base name.
* Optional readiness checks for every started instance.
* HTTP and HTTPS listeners, with independent certificate settings per instance.
* Readiness checks through Phiremock Client for HTTP, with `ext-curl` used for HTTPS and when the client is not installed.
* Expectation directories passed to Phiremock Server, including directories that do not exist yet and paths containing spaces.
* Optional custom Phiremock Server factory passed with `-f`.

[![Version](https://img.shields.io/packagist/v/mcustiel/phiremock-codeception-extension)](https://packagist.org/packages/mcustiel/phiremock-codeception-extension)
[![CI](https://github.com/mcustiel/phiremock-codeception-extension/actions/workflows/ci.yml/badge.svg)](https://github.com/mcustiel/phiremock-codeception-extension/actions/workflows/ci.yml)
[![Packagist Downloads](https://img.shields.io/packagist/dm/mcustiel/phiremock-codeception-extension)](https://packagist.org/packages/mcustiel/phiremock-codeception-extension)

## Requirements

- PHP 8.3 or newer.
- Codeception 5.
- Composer.
- Optional: `mcustiel/phiremock-server` 3.x. The extension starts it automatically from `vendor/bin/phiremock`. Without it, point `bin_path` to a Phiremock Server executable, phar or wrapper script.
- Optional: `mcustiel/phiremock-client` 3.x for the preferred HTTP readiness check. Install `guzzlehttp/guzzle` 8.x with it, because Phiremock Client uses Guzzle as its default PSR-18 client. Without Phiremock Client, HTTP readiness uses `ext-curl`. HTTPS readiness always requires `ext-curl` so the configured certificate can be used as CA. If no usable checker is available and `wait_until_ready` is enabled, the suite fails with a runtime error.
- Optional: `guzzlehttp/guzzle` 8.x, used by the Phiremock Client readiness path and by the custom factory example.

## Installation

Install the extension as a development dependency:

```bash
composer require --dev mcustiel/phiremock-codeception-extension:^4.0
```

To let the extension start Phiremock Server automatically, install the server too:

```bash
composer require --dev mcustiel/phiremock-server:^3.0
```

If Phiremock Server is not installed through Composer, set `bin_path` to the server executable instead.

To use Phiremock Client for readiness checks, install it with its default PSR-18 client:

```bash
composer require --dev mcustiel/phiremock-client:^3.0 guzzlehttp/guzzle:^8.0
```

Phiremock Client is optional. HTTP readiness checks use it when installed and fall back to `ext-curl` otherwise. HTTPS readiness always uses `ext-curl`.

## Configuration

Enable the extension in `codeception.yml` or in a suite configuration file:

```yaml
extensions:
    enabled:
        - \Codeception\Extension\Phiremock
```

With the defaults, and Phiremock Server installed through Composer, this starts `vendor/bin/phiremock` on `0.0.0.0:8086` before each suite and stops it afterwards.

Options are configured under the extension's fully qualified name:

```yaml
extensions:
    enabled:
        - \Codeception\Extension\Phiremock
    config:
        \Codeception\Extension\Phiremock:
            listen: 127.0.0.1:18080
            expectations_path: tests/_expectations
            wait_until_ready: true
```

Relative paths are resolved against the Codeception project directory; absolute paths are used as they are.

### Parameters

| Option | Default | Description |
| --- | --- | --- |
| `listen` | `0.0.0.0:8086` | Interface and port where this instance listens. |
| `bin_path` | `vendor/bin/phiremock` | Phiremock Server executable. A directory is accepted and `phiremock` is appended. |
| `logs_path` | Codeception tests output directory | Directory or file where Phiremock Server writes its output. |
| `debug` | `false` | Enables Phiremock Server debug output. |
| `start_delay` | `0` | Seconds to wait after starting the instances, before readiness checks and tests. |
| `wait_until_ready` | `false` | Polls the instance until it answers with a 2xx status before running tests. |
| `wait_until_ready_timeout` | `30` | Retry timeout in seconds, checked between readiness attempts; an in-flight request and the polling sleep can exceed it. |
| `wait_until_ready_interval` | `50000` | Delay between readiness attempts, in microseconds. |
| `expectations_path` | `null` (unset) | Directory of JSON expectation files passed to the server with `-e`. |
| `certificate` | `null` | TLS certificate for an HTTPS listener. Must be set with `certificate_key`. |
| `certificate_key` | `null` | Private key for `certificate`. Must be set with `certificate`. |
| `cert_passphrase` | `null` | Passphrase for an encrypted `certificate_key`. |
| `server_factory` | `default` | Fully qualified factory class passed to the server with `-f`. |
| `extra_instances` | `[]` | Additional Phiremock Server instances. |
| `suites` | `[]` | Suite base names for which this instance runs. Empty means every suite. |

#### listen

Interface and port where Phiremock Server listens, in `interface:port` format.

**Default:** `0.0.0.0:8086`

#### bin_path

Path to the Phiremock Server executable. Relative paths are resolved against the Codeception project directory. If the path is a file, it is executed directly. If it is a directory, the extension appends `phiremock` and executes that file, which is how the default `vendor/bin` directory works. Point it to a phar or a wrapper script when the server is not installed through Composer.

**Default:** `vendor/bin/phiremock` (relative to the Codeception project directory)

#### logs_path

Where Phiremock Server writes its output. If the path is an existing directory, the extension writes to `phiremock.log` inside it. Otherwise the path is used as the log file. Give each extra instance a distinct `logs_path` if you need separate logs.

**Default:** Codeception's tests output directory (`tests/_output` by default)

#### debug

Passes `-d` to Phiremock Server, enabling its debug output in the log.

**Default:** `false`

#### start_delay

Seconds to wait after starting the instances selected for a suite, before readiness checks and tests. This is useful when readiness checks are disabled. The top-level value is applied once per suite; `start_delay` inside an extra instance is not applied separately.

**Default:** `0`

#### wait_until_ready

Whether the extension should wait for this instance to accept requests before running tests. When enabled, the extension polls the instance until it answers the readiness request with a 2xx status. Each started instance is checked independently, using its own timeout, interval and TLS settings.

For HTTP instances the preferred implementation uses Phiremock Client when `mcustiel/phiremock-client` is installed, and falls back to `ext-curl` otherwise. For HTTPS instances the curl checker is always used and `ext-curl` is required, even when Phiremock Client is installed, because the configured `certificate` is used as the CA when verifying the TLS connection; this accepts the self-signed certificate used by the test server while keeping peer and hostname verification enabled. If no usable checker is available, the suite fails with a runtime error explaining the missing dependency. Secure readiness never falls back to a checker that cannot verify the configured certificate.

**Default:** `false`

#### wait_until_ready_timeout

Retry timeout in seconds. The extension checks the elapsed time after a failed readiness attempt and the polling sleep, so a single in-flight request or polling sleep can exceed this value; it is not a strict overall deadline. When it expires, the suite fails with a runtime error.

**Default:** `30`

#### wait_until_ready_interval

Time between readiness attempts, in microseconds. `50000` is 50 milliseconds.

**Default:** `50000`

#### expectations_path

Directory where Phiremock Server loads JSON expectation files at startup. The value is passed to the server with `-e`. The directory does not need to exist when the suite starts: the path is passed even when the directory is missing, and Phiremock Server creates it. Paths containing spaces are supported.

When this option is unset, no `-e` argument is passed and Phiremock Server uses its own default (`~/.phiremock/expectations`). Relative paths are resolved against the Codeception project directory.

**Default:** `null` (unset)

#### certificate

Path to the TLS certificate file for an HTTPS listener. Configure it together with `certificate_key`; HTTPS is enabled only when both are set. When readiness checks are enabled for an HTTPS instance, `ext-curl` is required and this certificate is used as the CA to verify the TLS connection.

**Default:** `null`

#### certificate_key

Path to the private key for `certificate`. Configure it together with `certificate`. Relative paths are resolved against the Codeception project directory.

**Default:** `null`

#### cert_passphrase

Passphrase used to decrypt an encrypted `certificate_key`. It is passed to Phiremock Server with `-s` only when set.

**Default:** `null`

#### server_factory

Fully qualified class name of a factory extending `Mcustiel\Phiremock\Server\Factory\Factory`. The extension passes the class name to Phiremock Server with `-f`. The value `default` means the server's built-in factory and no `-f` argument.

The custom class must be loadable through the same Composer autoloader, so this works when Phiremock Server is installed as a project dependency. Extra instances can use their own factory.

**Default:** `default`

#### extra_instances

List of additional Phiremock Server instances. Each entry accepts the same options as the top-level configuration, except `extra_instances`.

Entries are merged with the built-in defaults, not with the top-level configuration. Set `wait_until_ready`, `expectations_path`, `logs_path`, certificates and other options explicitly in each entry when you need them. Each extra instance has its own `suites` list, is started only for matching suites, and is readiness-checked independently.

Use a different `listen` port for each instance, and give each one its own `logs_path` if you want separate log files.

**Default:** `[]`

#### suites

Codeception suite base names for which this instance is started. The comparison uses the suite base name, so `acceptance` matches `acceptance.suite.yml`. An empty list means every suite. The default instance and each extra instance have their own list.

**Default:** `[]`

## How it works

Codeception emits `suite.before` before a suite runs and `suite.after` after it finishes. The extension listens to both events.

When a suite starts:

1. The default instance starts when its `suites` list is empty or contains the current suite's base name.
2. Each extra instance whose `suites` list matches starts as well. Instances that do not match are not started.
3. The top-level `start_delay` is applied once, after the starts.
4. Every started instance with `wait_until_ready` enabled is polled until it answers with a 2xx status or its timeout expires.

When the suite ends, the extension stops every Phiremock Server process it started, using a short graceful stop. Because each run starts its own processes, tests in different suites do not share a running Phiremock Server instance.

## Examples

### Minimal configuration

With Phiremock Server installed through Composer, enabling the extension is enough:

```yaml
extensions:
    enabled:
        - \Codeception\Extension\Phiremock
```

This starts `vendor/bin/phiremock` on `0.0.0.0:8086` before every suite and stops it afterwards.

### Acceptance configuration

```yaml
extensions:
    enabled:
        - \Codeception\Extension\Phiremock
    config:
        \Codeception\Extension\Phiremock:
            listen: 127.0.0.1:18080
            expectations_path: tests/_expectations
            debug: true
            wait_until_ready: true
            wait_until_ready_timeout: 15
            suites:
                - acceptance
```

Tests can reach this instance at `http://127.0.0.1:18080`. The extension starts it only for the `acceptance` suite.

### HTTP and HTTPS instances

```yaml
extensions:
    enabled:
        - \Codeception\Extension\Phiremock
    config:
        \Codeception\Extension\Phiremock:
            listen: 127.0.0.1:18080
            expectations_path: tests/_expectations/http
            wait_until_ready: true
            suites:
                - acceptance
            extra_instances:
                -
                    listen: 127.0.0.1:18443
                    expectations_path: tests/_expectations/https
                    certificate: tests/_data/certificate-cert.pem
                    certificate_key: tests/_data/certificate-key.key
                    wait_until_ready: true
                    suites:
                        - acceptance
```

The default instance listens over HTTP on port `18080`. The extra instance listens over HTTPS on port `18443` and uses its own certificate and key. `wait_until_ready` is repeated in the extra instance because extra instances do not inherit the top-level configuration. Both instances run only for the `acceptance` suite.

Tests can reach the HTTP instance at `http://127.0.0.1:18080` and the HTTPS instance at `https://127.0.0.1:18443`.

### Custom server factory

Extend Phiremock Server's factory when you need a different PSR-18 HTTP client, for example to control redirects, TLS verification or error handling in proxied responses:

```php
<?php
namespace My\Namespace;

use GuzzleHttp\Client as GuzzleClient;
use Mcustiel\Phiremock\Server\Factory\Factory;
use Psr\Http\Client\ClientInterface;

class FactoryWithGuzzle extends Factory
{
    public function createHttpClient(): ClientInterface
    {
        return new GuzzleClient([
            'http_errors'     => false,
            'allow_redirects' => false,
        ]);
    }
}
```

Provide the fully qualified class name in the extension configuration:

```yaml
extensions:
    enabled:
        - \Codeception\Extension\Phiremock
    config:
        \Codeception\Extension\Phiremock:
            server_factory: \My\Namespace\FactoryWithGuzzle
```

The extension passes `\My\Namespace\FactoryWithGuzzle` to Phiremock Server as the `-f` argument. This only works when Phiremock Server is installed as a Composer dependency, because the class must be autoloadable by the same Composer autoloader.

## Development

Clone the repository and install the dependencies:

```bash
composer install
```

Run the unit tests:

```bash
vendor/bin/phpunit
```

Run the acceptance suites, including the HTTPS configuration:

```bash
./run-tests.sh
```

Continuous integration runs the tests on PHP 8.3, 8.4, 8.5 and 8.6, and checks the coding standard with PHP-CS-Fixer.

## See also

* [Phiremock Server](https://github.com/mcustiel/phiremock-server) - the HTTP mocking server.
* [Phiremock Client](https://github.com/mcustiel/phiremock-client) - the PHP client for Phiremock Server.
* [Phiremock Codeception Module](https://github.com/mcustiel/phiremock-codeception-module) - alternative Codeception module.

## Contributing

Pull requests are welcome. Run the unit tests, the acceptance suites and the coding standard fixer before submitting a change, and update this documentation when you change the public behavior.

## License

Phiremock Codeception Extension is released under the GPL-3.0-or-later license. See [LICENSE](LICENSE) for the full text.
