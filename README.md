# Dynamic API PHP SDK (`sinhsac/dynamic-api-php`)

> 🌐 **Languages:** **English** | [Tiếng Việt (Vietnamese)](./README.vi.md)

[![CI](https://github.com/sinhsac/dynamic-api-php/actions/workflows/ci.yml/badge.svg)](https://github.com/sinhsac/dynamic-api-php/actions/workflows/ci.yml)
[![Release](https://github.com/sinhsac/dynamic-api-php/actions/workflows/release.yml/badge.svg)](https://github.com/sinhsac/dynamic-api-php/releases)
[![PHP 8.1+](https://img.shields.io/badge/PHP-8.1%2B-777BB4.svg)](https://www.php.net/)
[![License: MIT](https://img.shields.io/badge/License-MIT-indigo.svg)](./LICENSE)

Official **zero-dependency PHP 8.1+ SDK** for [**Dynamic API Platform**](https://github.com/sinhsac/php-mongo-jwt-api) (live cloud: **[hotrogiaiphapso.info](https://hotrogiaiphapso.info)**).

Built for **Laravel, Symfony, WordPress, CodeIgniter, and plain PHP** — uses native `ext-curl` & `ext-json` with zero third-party composer dependencies.

---

## 📦 Installation

### Option 1: Composer via GitHub VCS (Instant — No Packagist Required)

Add the repository to your `composer.json`:

```json
{
  "repositories": [
    {
      "type": "vcs",
      "url": "https://github.com/sinhsac/dynamic-api-php"
    }
  ],
  "require": {
    "sinhsac/dynamic-api-php": "^1.0"
  }
}
```

Then run:

```bash
composer update sinhsac/dynamic-api-php
```

### Option 2: Download Release Archive

Download the latest `.zip` or `.tar.gz` from [GitHub Releases](https://github.com/sinhsac/dynamic-api-php/releases) and include the files from `src/`.

---

## 🚀 Quick Start

### 1. Public Analytics & Headless CMS (API Key)

```php
<?php
require 'vendor/autoload.php';

use DynamicApi\DynamicApiClient;

$api = new DynamicApiClient([
    'base_url' => 'https://hotrogiaiphapso.info',
    'api_key'  => 'ak_your_api_key_here',
]);

// Track a server-side event / lead
$api->track('leads', [
    'name'   => 'Alex Nguyen',
    'email'  => 'alex@company.com',
    'source' => 'laravel_checkout',
]);

// Batch ingest (automatically chunks >50 events)
$api->batch([
    ['schema' => 'events', 'data' => ['action' => 'order_paid', 'amount' => 490000]],
    ['schema' => 'events', 'data' => ['action' => 'invoice_sent']],
]);

// Public Headless CMS Read (requires 'read' scope on API Key)
$posts = $api->cmsList('posts', [
    'q'      => 'api',
    'fields' => ['title', 'slug'],
    'limit'  => 10,
    'order'  => 'desc',
]);
```

### 2. Authenticated Private CRUD & Multi-Project Workspaces (JWT)

```php
<?php
use DynamicApi\DynamicApiClient;
use DynamicApi\DynamicApiException;

$api = new DynamicApiClient([
    'base_url'   => 'https://hotrogiaiphapso.info',
    'project_id' => 'shop', // X-Project-Id workspace header
]);

// Login once — JWT is stored automatically
$api->login('your_username', 'YourStrongPassword123');

// Fluent collection CRUD
$orders = $api->collection('orders');

$created = $orders->create([
    'customer' => 'Alex',
    'amount'   => 490000,
    'status'   => 'paid',
]);

$list = $orders->list([
    'q'      => 'alex',
    'range'  => 'amount:100000..1000000',
    'fields' => ['customer', 'amount', 'status'],
]);

$orders->update($created['data']['id'], ['status' => 'shipped']);
$orders->delete($created['data']['id']);
```

### 3. Error Handling

```php
try {
    $api->me();
} catch (DynamicApiException $e) {
    if ($e->isUnauthorized()) {
        // Re-authenticate
    } elseif ($e->isRateLimited()) {
        $wait = $e->getRetryAfter();
    } elseif ($e->isValidationError()) {
        var_dump($e->getDetails());
    }
}
```

---

## 🔗 Official SDK Family

- **TypeScript / JavaScript:** [sinhsac/dynamic-api-sdk](https://github.com/sinhsac/dynamic-api-sdk)
- **PHP:** [sinhsac/dynamic-api-php](https://github.com/sinhsac/dynamic-api-php) *(this repo)*
- **Python:** [sinhsac/dynamic-api-python](https://github.com/sinhsac/dynamic-api-python)
- **Java:** [sinhsac/dynamic-api-java](https://github.com/sinhsac/dynamic-api-java)
- **Backend Platform:** [sinhsac/php-mongo-jwt-api](https://github.com/sinhsac/php-mongo-jwt-api) · [Live Docs](https://hotrogiaiphapso.info/docs)

## 📄 License

[MIT License](./LICENSE)
