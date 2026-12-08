<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/DynamicApiException.php';
require_once __DIR__ . '/../src/CollectionClient.php';
require_once __DIR__ . '/../src/DynamicApiClient.php';

use DynamicApi\DynamicApiClient;
use DynamicApi\DynamicApiException;

$passed = 0;
function assertTrue(bool $cond, string $label): void
{
    global $passed;
    if (!$cond) {
        fwrite(STDERR, "FAIL: {$label}\n");
        exit(1);
    }
    $passed++;
    echo "PASS: {$label}\n";
}

// 1. Login + Collection CRUD + X-Project-Id
$calls = [];
$client = new DynamicApiClient([
    'base_url'   => 'https://hotrogiaiphapso.info/',
    'project_id' => 'shop',
    'transport'  => function (string $method, string $url, array $headers, ?string $body) use (&$calls): array {
        $calls[] = compact('method', 'url', 'headers', 'body');
        if (str_ends_with($url, '/login')) {
            return ['status' => 200, 'headers' => [], 'body' => json_encode(['token' => 'jwt_php_123', 'user' => ['username' => 'alice']])];
        }
        if (str_contains($url, '/data/orders')) {
            return ['status' => 200, 'headers' => [], 'body' => json_encode(['data' => [['id' => 'o1']], 'total' => 1])];
        }
        return ['status' => 404, 'headers' => [], 'body' => json_encode(['error' => 'Not found'])];
    },
]);

$login = $client->login('alice', 'Secret123');
assertTrue(($login['token'] ?? '') === 'jwt_php_123', 'login stores JWT token');
assertTrue($client->getToken() === 'jwt_php_123', 'getToken returns stored JWT');

$orders = $client->collection('orders');
$res = $orders->list(['q' => 'alex', 'fields' => ['customer', 'amount'], 'limit' => 10]);
assertTrue(($res['total'] ?? 0) === 1, 'collection->list returns total');
assertTrue(($calls[1]['headers']['Authorization'] ?? '') === 'Bearer jwt_php_123', 'sends Bearer header');
assertTrue(($calls[1]['headers']['X-Project-Id'] ?? '') === 'shop', 'sends X-Project-Id header');
assertTrue(str_contains($calls[1]['url'], 'q=alex'), 'appends q query param');

// 2. Public track + batch chunking (>50) + pixelUrl + CMS read
$pubCalls = [];
$pub = new DynamicApiClient([
    'base_url'  => 'https://hotrogiaiphapso.info',
    'api_key'   => 'ak_php_key',
    'transport' => function (string $method, string $url, array $headers, ?string $body) use (&$pubCalls): array {
        $pubCalls[] = compact('method', 'url', 'headers', 'body');
        $parsed = json_decode((string)$body, true) ?: [];
        if (str_ends_with($url, '/public/collect')) {
            return ['status' => 201, 'headers' => [], 'body' => json_encode(['ok' => true, 'id' => 'ev1'])];
        }
        if (str_ends_with($url, '/public/batch')) {
            return ['status' => 201, 'headers' => [], 'body' => json_encode(['ok' => true, 'inserted' => count($parsed['events'] ?? [])])];
        }
        if (str_contains($url, '/public/data/posts')) {
            return ['status' => 200, 'headers' => [], 'body' => json_encode(['data' => [['id' => 'p1', 'data' => ['title' => 'Hello']]], 'total' => 1])];
        }
        return ['status' => 404, 'headers' => [], 'body' => '{}'];
    },
]);

$tr = $pub->track('pageviews', ['path' => '/home']);
assertTrue(($tr['ok'] ?? false) === true, 'public track returns ok');
assertTrue(($pubCalls[0]['headers']['X-API-Key'] ?? '') === 'ak_php_key', 'sends X-API-Key header');

$many = [];
for ($i = 0; $i < 65; $i++) {
    $many[] = ['schema' => 'clicks', 'data' => ['i' => $i]];
}
$batch = $pub->batch($many);
assertTrue($batch['inserted'] === 65 && count($pubCalls) === 3, 'batch auto-chunks 65 events into 2 calls');

$cms = $pub->cmsList('posts', ['fields' => ['title']]);
assertTrue(($cms['data'][0]['data']['title'] ?? '') === 'Hello', 'cmsList reads public data');

$px = $pub->pixelUrl('pageviews', 'https://demo.test', 'Home');
assertTrue(str_contains($px, '/public/pixel.gif?') && str_contains($px, 'api_key=ak_php_key'), 'pixelUrl builds valid URL');

// 3. Retry on 503 + typed exception on 401
$attempts = 0;
$retryClient = new DynamicApiClient([
    'base_url'       => 'https://hotrogiaiphapso.info',
    'token'          => 'expired',
    'retries'        => 2,
    'retry_delay_ms' => 50,
    'transport'      => function (string $method, string $url) use (&$attempts): array {
        $attempts++;
        if (str_ends_with($url, '/health') && $attempts === 1) {
            return ['status' => 503, 'headers' => [], 'body' => json_encode(['error' => 'Temporary outage'])];
        }
        if (str_ends_with($url, '/health')) {
            return ['status' => 200, 'headers' => [], 'body' => json_encode(['status' => 'ok'])];
        }
        return ['status' => 401, 'headers' => [], 'body' => json_encode(['error' => 'Invalid token'])];
    },
]);

$h = $retryClient->health();
assertTrue(($h['status'] ?? '') === 'ok' && $attempts === 2, 'retries transient 503 and succeeds');

$caught401 = false;
try {
    $retryClient->me();
} catch (DynamicApiException $e) {
    $caught401 = $e->isUnauthorized() && $e->getStatusCode() === 401;
}
assertTrue($caught401, 'throws typed DynamicApiException on 401');

echo "\nAll {$passed} PHP SDK tests passed!\n";
