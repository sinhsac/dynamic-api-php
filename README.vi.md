# Dynamic API PHP SDK (`sinhsac/dynamic-api-php`)

> 🌐 **Ngôn ngữ:** [English](./README.md) | **Tiếng Việt (Vietnamese)**

[![CI](https://github.com/sinhsac/dynamic-api-php/actions/workflows/ci.yml/badge.svg)](https://github.com/sinhsac/dynamic-api-php/actions/workflows/ci.yml)
[![Release](https://github.com/sinhsac/dynamic-api-php/actions/workflows/release.yml/badge.svg)](https://github.com/sinhsac/dynamic-api-php/releases)
[![PHP 8.1+](https://img.shields.io/badge/PHP-8.1%2B-777BB4.svg)](https://www.php.net/)
[![License: MIT](https://img.shields.io/badge/License-MIT-indigo.svg)](./LICENSE)

Thư viện **PHP 8.1+ chính thức (0 dependency ngoài)** dành cho [**Dynamic API Platform**](https://github.com/sinhsac/php-mongo-jwt-api) (Cloud demo: **[hotrogiaiphapso.info](https://hotrogiaiphapso.info)**).

Tương thích hoàn hảo với **Laravel, Symfony, WordPress, CodeIgniter và PHP thuần** — chỉ dùng `ext-curl` và `ext-json` có sẵn của PHP.

---

## 📦 Cài đặt

### Cách 1: Cài bằng Composer trực tiếp từ GitHub

Thêm repository vào file `composer.json` của bạn:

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

Sau đó chạy:

```bash
composer update sinhsac/dynamic-api-php
```

### Cách 2: Tải gói Release thủ công

Tải file `.zip` hoặc `.tar.gz` mới nhất tại [GitHub Releases](https://github.com/sinhsac/dynamic-api-php/releases) và nhúng thư mục `src/`.

---

## 🚀 Bắt đầu nhanh

### 1. Thu thập dữ liệu & Đọc Headless CMS (API Key)

```php
<?php
require 'vendor/autoload.php';

use DynamicApi\DynamicApiClient;

$api = new DynamicApiClient([
    'base_url' => 'https://hotrogiaiphapso.info',
    'api_key'  => 'ak_api_key_cua_ban',
]);

// Gửi sự kiện / lead từ server-side
$api->track('leads', [
    'name'   => 'Nguyễn Minh',
    'email'  => 'minh@congty.vn',
    'source' => 'wordpress_checkout',
]);

// Gửi hàng loạt (tự động chia gói 50 sự kiện/lần)
$api->batch([
    ['schema' => 'events', 'data' => ['action' => 'order_paid', 'amount' => 490000]],
    ['schema' => 'events', 'data' => ['action' => 'invoice_sent']],
]);

// Đọc dữ liệu công khai Headless CMS (yêu cầu API Key có quyền 'read')
$posts = $api->cmsList('posts', [
    'q'      => 'api',
    'fields' => ['title', 'slug'],
    'limit'  => 10,
    'order'  => 'desc',
]);
```

### 2. CRUD dữ liệu riêng tư & Multi-Project Workspace (JWT)

```php
<?php
use DynamicApi\DynamicApiClient;
use DynamicApi\DynamicApiException;

$api = new DynamicApiClient([
    'base_url'   => 'https://hotrogiaiphapso.info',
    'project_id' => 'shop', // Header X-Project-Id
]);

// Đăng nhập 1 lần — SDK tự lưu JWT token
$api->login('ten_dang_nhap', 'MatKhauManh123');

$orders = $api->collection('orders');

$created = $orders->create([
    'customer' => 'Nguyễn Minh',
    'amount'   => 490000,
    'status'   => 'paid',
]);

$list = $orders->list([
    'q'      => 'minh',
    'range'  => 'amount:100000..1000000',
    'fields' => ['customer', 'amount', 'status'],
]);

$orders->update($created['data']['id'], ['status' => 'shipped']);
$orders->delete($created['data']['id']);
```

### 3. Bắt lỗi chi tiết

```php
try {
    $api->me();
} catch (DynamicApiException $e) {
    if ($e->isUnauthorized()) {
        // Phiên đăng nhập hết hạn
    } elseif ($e->isRateLimited()) {
        $wait = $e->getRetryAfter();
    } elseif ($e->isValidationError()) {
        var_dump($e->getDetails());
    }
}
```

---

## 🔗 Hệ sinh thái SDK chính thức

- **TypeScript / JavaScript:** [sinhsac/dynamic-api-sdk](https://github.com/sinhsac/dynamic-api-sdk)
- **PHP:** [sinhsac/dynamic-api-php](https://github.com/sinhsac/dynamic-api-php) *(repo hiện tại)*
- **Python:** [sinhsac/dynamic-api-python](https://github.com/sinhsac/dynamic-api-python)
- **Java:** [sinhsac/dynamic-api-java](https://github.com/sinhsac/dynamic-api-java)
- **Nền tảng Backend:** [sinhsac/php-mongo-jwt-api](https://github.com/sinhsac/php-mongo-jwt-api) · [Tài liệu API](https://hotrogiaiphapso.info/docs)

## 📄 Giấy phép

[MIT License](./LICENSE)
