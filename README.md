# DevDad CI4 OpenAI

[![Tests](https://github.com/DevDadZa/ci4-openai/actions/workflows/tests.yml/badge.svg)](https://github.com/DevDadZa/ci4-openai/actions/workflows/tests.yml)
![PHP](https://img.shields.io/badge/PHP-8.2%2B-777BB4?logo=php&logoColor=white)
![CodeIgniter](https://img.shields.io/badge/CodeIgniter-4.7.4%2B-EF4223?logo=codeigniter&logoColor=white)
![License](https://img.shields.io/badge/license-proprietary-lightgrey)

**OpenAI for CodeIgniter 4 — text generation, summaries and structured data.**

By Alwyn C. Joubert · [DevDad](https://devdad.co.za) · [LinkedIn](https://www.linkedin.com/in/acjoubert/)

A small Composer package connecting CI4 applications to the OpenAI Responses API.
Designed for practical business workflows, with an injectable HTTP transport and
tests that run without an API key. Independent project; not affiliated with OpenAI.

## Features

- Discoverable `service('openai')` integration and CI4 environment configuration.
- Generate text, summarize content, or extract a JSON object using a strict schema.
- Configurable model, connection/request timeouts and output token limit.
- Explicit handling of authentication failures, quota/rate limits, refusals and incomplete responses.
- Response storage disabled (`store: false`); API keys and payloads are not logged by this package.
- Offline support-ticket demonstration and PHPUnit tests.

## Installation

PHP 8.2+, CI4 4.7.4+, Composer, cURL, and CI4's required extensions.
This package is hosted on GitHub and is not yet published on Packagist. Add a
VCS repository to your CI4 application's `composer.json` (keep its other settings):

```json
{
  "repositories": [
    {"type": "vcs", "url": "https://github.com/DevDadZa/ci4-openai"}
  ]
}
```

Then run from that application:

```shell
composer require devdadza/ci4-openai:dev-main
```

Keep Composer package discovery enabled (the CI4 default). Add the following to
the **application's** `.env` file. Never commit your real API key.

```ini
openai.apiKey = 'your-api-key'
openai.model = 'gpt-4.1-mini'
openai.timeout = 60
openai.connectTimeout = 10
openai.maxOutputTokens = 1200
```

The example model is configurable; select a model your OpenAI project can access
that supports Responses and, for extraction, structured outputs. API usage is billed
by OpenAI separately from a ChatGPT subscription.

## Usage in a CI4 controller or service

```php
$ai = service('openai');
$text = $ai->generate('Write a friendly acknowledgement for a support ticket.');
$summary = $ai->summarize($ticketText);
```

### Structured extraction

Pass a full JSON Schema, not a shorthand list of PHP types. Strict schemas need
all fields required and `additionalProperties: false` on objects. Use nullable
types for missing values when appropriate.

```php
$schema = [
    'type' => 'object',
    'properties' => [
        'summary' => ['type' => 'string'],
        'priority' => ['type' => 'string', 'enum' => ['low', 'medium', 'high']],
    ],
    'required' => ['summary', 'priority'],
    'additionalProperties' => false,
];

$result = service('openai')->extract($ticketText, $schema, 'ticket');
```

The API enforces the supplied schema; the client checks JSON decoding and the
top-level object. It does not implement a separate local JSON Schema validator.

### Error handling

```php
try {
    $summary = service('openai')->summarize($ticketText);
} catch (\DevDad\OpenAI\Exception\OpenAIException $e) {
    // $e->httpStatus is 0 for connection/output failures, or the API HTTP status.
    // Show a suitable message and let the user retry deliberately.
} catch (\InvalidArgumentException $e) {
    // Missing key, invalid configuration, schema name or empty input.
}
```

The package does not retry POST requests automatically: a timeout can occur after
the provider has processed a request. Automatic retries could duplicate charges.
It does not return truncated output as a successful result.

## Support-ticket demo

From this package directory:

```shell
git clone https://github.com/DevDadZa/ci4-openai.git
cd ci4-openai
composer install
composer demo
```

The default mode uses a labelled fixture, makes **no network request**, and prints:

```json
{
    "summary": "All five branch staff cannot access the ticket system.",
    "category": "outage",
    "priority": "high",
    "suggested_reply": "Thank you for reporting this. Please share the error message and when the issue started so we can investigate."
}
```

For a real call, explicitly set `OPENAI_API_KEY` in your shell and run:

```shell
php examples/support-ticket.php --live
```

The standalone demo uses `OPENAI_API_KEY` and optional `OPENAI_MODEL`; it does not
load a CI4 `.env`. Live mode sends only the fictional ticket and incurs API usage.
Suggested replies are drafts for human review and are never sent automatically.

## Tests

```shell
composer test
composer validate --strict
```

GitHub Actions is configured for PHP 8.2–8.4. Tests use fake transports and no
credentials. The library has no database tables or schema changes.

The initial verification passed 15 tests with 28 assertions on PHP 8.2, 8.3 and
8.4. Text generation, summarization and structured extraction were also checked
against the live API through CI4's service integration. These checks establish
the tested behavior, not compatibility with every model or application.

## Application responsibilities

### Local PHP certificate configuration

If PHP cannot connect while a browser can, check the PHP cURL CA configuration.
Configure `curl.cainfo` in the relevant PHP installation to an up-to-date trusted
CA bundle. Keep TLS certificate verification enabled. CLI PHP and your web server
may use different `php.ini` files. A successful offline demo does not test TLS,
API credentials, billing or model access.

### Before a live release

Run generation, summarization and extraction with a valid project API key in a
real CI4 application. Automated fake-response tests cannot establish live API
compatibility. Do not put a key in an issue, README, commit or screenshot.

Keep keys on the server. Protect any AI endpoints with authentication, request
validation and rate limits. Escape generated text when rendering HTML. Decide
which data you may send to OpenAI before making requests. `store: false` is a
Responses storage setting, not a guarantee of zero data retention. This package
does not mask personal information or sandbox model output.

## Scope

This initial version supports synchronous text and JSON-object responses.
Streaming, file uploads, tool execution and conversation persistence are outside
the current implementation. See [OpenAI Responses documentation](https://developers.openai.com/api/docs/guides/migrate-to-responses)
and [CI4 Composer packages](https://codeigniter.com/user_guide/extending/composer_packages.html).

## License

Copyright (c) 2026 Alwyn C. Joubert (DevDad). All rights reserved.
Source is published for review and portfolio purposes. Use, modification and
redistribution require permission; see [LICENSE](LICENSE). Dependencies retain
their respective licenses.

---

Built by [DevDad](https://devdad.co.za) · [Connect on LinkedIn](https://www.linkedin.com/in/acjoubert/)

<!-- // Colossians 3:23 - Whatever you do, work at it with all your heart. -->
