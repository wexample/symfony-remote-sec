# symfony-remote-sec

Version: 2.0.0

The SEC's EDGAR as a symfony-remote: a company's filings with the second each was accepted, its results among them, and the company behind a ticker

## Table of Contents

- [Installation](#installation)
- [Introduction](#introduction)

## Installation

```php
// config/bundles.php
Wexample\SymfonyRemote\WexampleSymfonyRemoteBundle::class => ['all' => true],
Wexample\SymfonyRemoteSec\WexampleSymfonyRemoteSecBundle::class => ['all' => true],
```

No key. The SEC asks those who read it to say who they are, with an address to write to; its data host answers without one, its site does not:

```yaml
# config/packages/wexample_symfony_remote_sec.yaml — every value optional
wexample_symfony_remote_sec:
  user_agent: 'Company admin@company.com'
  options: { timeout: 30, retries: 3, retry_delay: 5 }    # php-api ClientOptions, in seconds
```

It refuses whoever asks more than ten times a second, until ten minutes later. The package keeps to five, counted across every process of the application; `wexample_symfony_remote.rate_limits.sec` changes it.

`symfony-remote-sec` reads EDGAR, where the companies listed in the United States file what they must tell: their results, a new director, a merger. Each filing is public from the second the SEC accepts it, and says so.

`SecClient` gives a company's filings since a day, its results among them — back to August 2004, when the form that tells them began to say what it holds.

It is a `symfony-remote`: `remote:status` says whether the SEC answers.
