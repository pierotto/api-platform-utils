# api-platform-utils

Symfony bundle with shared helpers for API Platform: typed reading of URI variables, query and request, filling messages from the URL, and PHPStan rules that keep the raw input out of providers and processors.

```php
$query = $this->queryParserFactory->createFromContext($context);

$branchId = $query->getIdOrNull('branchId');
$date     = $query->getDateOrNull('date');
$status   = $query->getEnumOrNull('status', Status::class);
```

A missing value is `null`, a malformed one is a 400. It is never dropped in silence.

## Requirements

PHP 8.5, Symfony 8.1 or later, API Platform 5.0.14 or later.

## Installation

```bash
composer require pierotto/api-platform-utils
```

```php
// config/bundles.php
Pierotto\ApiPlatformUtils\ApiPlatformUtilsBundle::class => ['all' => true],
```

How to use it: [docs/usage.md](docs/usage.md).
