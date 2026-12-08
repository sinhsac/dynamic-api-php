<?php
declare(strict_types=1);

namespace DynamicApi;

/**
 * Official Zero-Dependency PHP 8.1+ SDK for Dynamic API Platform.
 */
class DynamicApiClient
{
    private string $baseUrl;
    private ?string $apiKey;
    private ?string $token;
    private string $projectId;
    private int $timeout;
    private int $retries;
    private int $retryDelayMs;
    /** @var array<string, string> */
    private array $customHeaders;
    /** @var callable|null */
    private $transport;

    /**
     * @param array<string, mixed> $config
     *   - base_url (string, required)
     *   - api_key (?string)
     *   - token (?string)
     *   - project_id (string, default 'default')
     *   - timeout (int seconds, default 15)
     *   - retries (int, default 2)
     *   - retry_delay_ms (int, default 400)
     *   - headers (array<string, string>)
     *   - transport (?callable) custom transport for testing: fn(string $method, string $url, array $headers, ?string $body): array{status:int, headers:array<string,string>, body:string}
     */
    public function __construct(array $config)
    {
        $baseUrl = rtrim(trim((string)($config['base_url'] ?? '')), '/');
        if ($baseUrl === '') {
            throw new DynamicApiException('DynamicApiClient requires a non-empty base_url');
        }

        $this->baseUrl       = $baseUrl;
        $this->apiKey        = isset($config['api_key']) && $config['api_key'] !== '' ? (string)$config['api_key'] : null;
        $this->token         = isset($config['token']) && $config['token'] !== '' ? (string)$config['token'] : null;
        $this->projectId     = (string)($config['project_id'] ?? 'default');
        $this->timeout       = max(1, (int)($config['timeout'] ?? 15));
        $this->retries       = max(0, (int)($config['retries'] ?? 2));
        $this->retryDelayMs  = max(50, (int)($config['retry_delay_ms'] ?? 400));
        $this->customHeaders = is_array($config['headers'] ?? null) ? $config['headers'] : [];
        $this->transport     = is_callable($config['transport'] ?? null) ? $config['transport'] : null;
    }

    public function getBaseUrl(): string
    {
        return $this->baseUrl;
    }

    public function setToken(?string $token): self
    {
        $this->token = $token !== null && $token !== '' ? $token : null;
        return $this;
    }

    public function getToken(): ?string
    {
        return $this->token;
    }

    public function setApiKey(?string $apiKey): self
    {
        $this->apiKey = $apiKey !== null && $apiKey !== '' ? $apiKey : null;
        return $this;
    }

    public function setProject(string $projectId): self
    {
        $this->projectId = $projectId !== '' ? $projectId : 'default';
        return $this;
    }

    public function getProject(): string
    {
        return $this->projectId;
    }

    public function collection(string $schema): CollectionClient
    {
        return new CollectionClient($this, $schema);
    }

    // ==================== Health & Auth ====================

    /** @return array<string, mixed> */
    public function health(): array
    {
        return $this->request('GET', '/health', auth: 'none');
    }

    /** @return array<string, mixed> */
    public function getChallenge(): array
    {
        return $this->request('GET', '/auth/challenge', auth: 'none');
    }

    /** @return array<string, mixed> */
    public function login(string $username, string $password): array
    {
        $res = $this->request('POST', '/login', body: [
            'username' => $username,
            'password' => $password,
        ], auth: 'none', retries: 0);

        if (!empty($res['token']) && is_string($res['token'])) {
            $this->setToken($res['token']);
        }
        return $res;
    }

    /** @return array<string, mixed> */
    public function logout(): array
    {
        try {
            return $this->request('POST', '/logout', auth: 'jwt', retries: 0);
        } finally {
            $this->token = null;
        }
    }

    /** @return array<string, mixed> */
    public function me(): array
    {
        return $this->request('GET', '/me', auth: 'jwt');
    }

    /** @return array<string, mixed> */
    public function changePassword(string $currentPassword, string $newPassword): array
    {
        $res = $this->request('POST', '/me/password', body: [
            'current_password' => $currentPassword,
            'new_password'     => $newPassword,
        ], auth: 'jwt', retries: 0);

        if (!empty($res['token']) && is_string($res['token'])) {
            $this->setToken($res['token']);
        }
        return $res;
    }

    // ==================== Public Analytics & Collector ====================

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function track(string $schema, array $data, ?string $apiKey = null): array
    {
        return $this->request('POST', '/public/collect', body: [
            'schema' => $schema,
            'data'   => $data,
        ], auth: 'apikey', apiKey: $apiKey);
    }

    /**
     * Batch ingest events (automatically splits into chunks of 50).
     *
     * @param array<int, array{schema:string, data:array<string, mixed>}> $events
     * @return array{ok:bool, inserted:int}
     */
    public function batch(array $events, ?string $apiKey = null): array
    {
        if (empty($events)) {
            return ['ok' => true, 'inserted' => 0];
        }

        $totalInserted = 0;
        foreach (array_chunk($events, 50) as $chunk) {
            $res = $this->request('POST', '/public/batch', body: [
                'events' => $chunk,
            ], auth: 'apikey', apiKey: $apiKey);
            $totalInserted += (int)($res['inserted'] ?? count($chunk));
        }

        return ['ok' => true, 'inserted' => $totalInserted];
    }

    public function pixelUrl(string $schema = 'pageviews', ?string $url = null, ?string $title = null, ?string $apiKey = null): string
    {
        $key = $apiKey ?? $this->apiKey;
        if ($key === null || $key === '') {
            throw new DynamicApiException('Missing API Key for pixelUrl()', 401);
        }
        $params = ['api_key' => $key, 'schema' => $schema];
        if ($url !== null) {
            $params['url'] = $url;
        }
        if ($title !== null) {
            $params['t'] = $title;
        }
        return $this->baseUrl . '/public/pixel.gif?' . http_build_query($params);
    }

    // ==================== Public Headless CMS & Hosted Forms ====================

    /**
     * @param array<string, mixed> $options
     * @return array<string, mixed>
     */
    public function cmsList(string $schema, array $options = [], ?string $apiKey = null): array
    {
        return $this->request(
            'GET',
            '/public/data/' . rawurlencode($schema),
            query: $this->buildListQuery($options),
            auth: 'apikey',
            apiKey: $apiKey
        );
    }

    /**
     * @param array<int, string>|string|null $fields
     * @return array<string, mixed>
     */
    public function cmsGet(string $schema, string $id, array|string|null $fields = null, ?string $apiKey = null): array
    {
        $query = [];
        if ($fields !== null) {
            $query['fields'] = is_array($fields) ? implode(',', $fields) : $fields;
        }
        return $this->request(
            'GET',
            '/public/data/' . rawurlencode($schema) . '/' . rawurlencode($id),
            query: $query,
            auth: 'apikey',
            apiKey: $apiKey
        );
    }

    /** @return array<string, mixed> */
    public function getFormConfig(string $slug): array
    {
        return $this->request('GET', '/public/forms/' . rawurlencode($slug), auth: 'none');
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function submitForm(string $slug, array $payload): array
    {
        return $this->request('POST', '/public/forms/' . rawurlencode($slug), body: $payload, auth: 'none', retries: 0);
    }

    // ==================== Private Dynamic CRUD Data ====================

    /**
     * @param array<string, mixed> $options
     * @return array<string, mixed>
     */
    public function listData(string $schema, array $options = []): array
    {
        $projectId = isset($options['project_id']) ? (string)$options['project_id'] : null;
        return $this->request(
            'GET',
            '/data/' . rawurlencode($schema),
            query: $this->buildListQuery($options),
            auth: 'jwt',
            projectId: $projectId
        );
    }

    /** @return array<string, mixed> */
    public function getData(string $schema, string $id, ?string $projectId = null): array
    {
        return $this->request(
            'GET',
            '/data/' . rawurlencode($schema) . '/' . rawurlencode($id),
            auth: 'jwt',
            projectId: $projectId
        );
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function createData(string $schema, array $data, ?string $projectId = null): array
    {
        return $this->request(
            'POST',
            '/data/' . rawurlencode($schema),
            body: $data,
            auth: 'jwt',
            projectId: $projectId
        );
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function replaceData(string $schema, string $id, array $data, ?string $projectId = null): array
    {
        return $this->request(
            'PUT',
            '/data/' . rawurlencode($schema) . '/' . rawurlencode($id),
            body: $data,
            auth: 'jwt',
            projectId: $projectId
        );
    }

    /**
     * @param array<string, mixed> $patch
     * @return array<string, mixed>
     */
    public function updateData(string $schema, string $id, array $patch, ?string $projectId = null): array
    {
        return $this->request(
            'PATCH',
            '/data/' . rawurlencode($schema) . '/' . rawurlencode($id),
            body: $patch,
            auth: 'jwt',
            projectId: $projectId
        );
    }

    /** @return array<string, mixed> */
    public function deleteData(string $schema, string $id, ?string $projectId = null): array
    {
        return $this->request(
            'DELETE',
            '/data/' . rawurlencode($schema) . '/' . rawurlencode($id),
            auth: 'jwt',
            projectId: $projectId
        );
    }

    /**
     * @param array<int, array<string, mixed>> $items
     * @return array<string, mixed>
     */
    public function bulkImport(string $schema, array $items, ?string $projectId = null): array
    {
        return $this->request(
            'POST',
            '/data/' . rawurlencode($schema) . '/bulk-import',
            body: ['items' => $items],
            auth: 'jwt',
            projectId: $projectId,
            retries: 0
        );
    }

    /**
     * @param array<int, string> $ids
     * @return array<string, mixed>
     */
    public function bulkDelete(string $schema, array $ids, ?string $projectId = null): array
    {
        return $this->request(
            'POST',
            '/data/' . rawurlencode($schema) . '/bulk-delete',
            body: ['ids' => $ids],
            auth: 'jwt',
            projectId: $projectId,
            retries: 0
        );
    }

    // ==================== Projects, Schemas, Keys, Webhooks, Analytics & Plans ====================

    /** @return array<string, mixed> */
    public function listProjects(): array
    {
        return $this->request('GET', '/projects', auth: 'jwt');
    }

    /** @param array<string, mixed> $payload @return array<string, mixed> */
    public function createProject(array $payload): array
    {
        return $this->request('POST', '/projects', body: $payload, auth: 'jwt', retries: 0);
    }

    /** @return array<string, mixed> */
    public function deleteProject(string $slug): array
    {
        return $this->request('DELETE', '/projects/' . rawurlencode($slug), auth: 'jwt');
    }

    /** @return array<string, mixed> */
    public function listSchemas(?string $projectId = null): array
    {
        return $this->request('GET', '/schemas', auth: 'jwt', projectId: $projectId);
    }

    /** @param array<string, mixed> $payload @return array<string, mixed> */
    public function createSchema(array $payload, ?string $projectId = null): array
    {
        return $this->request('POST', '/schemas', body: $payload, auth: 'jwt', projectId: $projectId, retries: 0);
    }

    /** @return array<string, mixed> */
    public function listApiKeys(?string $projectId = null): array
    {
        return $this->request('GET', '/api-keys', auth: 'jwt', projectId: $projectId);
    }

    /** @param array<string, mixed> $payload @return array<string, mixed> */
    public function createApiKey(array $payload, ?string $projectId = null): array
    {
        return $this->request('POST', '/api-keys', body: $payload, auth: 'jwt', projectId: $projectId, retries: 0);
    }

    /** @return array<string, mixed> */
    public function rotateApiKey(string $id, ?string $projectId = null): array
    {
        return $this->request('POST', '/api-keys/' . rawurlencode($id) . '/rotate', auth: 'jwt', projectId: $projectId, retries: 0);
    }

    /** @return array<string, mixed> */
    public function listWebhooks(?string $projectId = null): array
    {
        return $this->request('GET', '/webhooks', auth: 'jwt', projectId: $projectId);
    }

    /** @param array<string, mixed> $payload @return array<string, mixed> */
    public function createWebhook(array $payload, ?string $projectId = null): array
    {
        return $this->request('POST', '/webhooks', body: $payload, auth: 'jwt', projectId: $projectId, retries: 0);
    }

    /** @return array<string, mixed> */
    public function testWebhook(string $id, ?string $projectId = null): array
    {
        return $this->request('POST', '/webhooks/' . rawurlencode($id) . '/test', auth: 'jwt', projectId: $projectId, retries: 0);
    }

    /** @return array<string, mixed> */
    public function getAnalyticsOverview(int $days = 7, ?string $projectId = null): array
    {
        return $this->request('GET', '/analytics/overview', query: ['days' => (string)$days], auth: 'jwt', projectId: $projectId);
    }

    /** @return array<string, mixed> */
    public function listPlans(): array
    {
        return $this->request('GET', '/plans', auth: 'none');
    }

    /** @param array<string, mixed> $payload @return array<string, mixed> */
    public function requestPlanUpgrade(array $payload): array
    {
        return $this->request('POST', '/plan-requests', body: $payload, auth: 'jwt', retries: 0);
    }

    // ==================== Core HTTP Engine ====================

    /**
     * @param array<string, string> $query
     * @param array<string, mixed>|null $body
     * @return array<string, mixed>
     */
    public function request(
        string $method,
        string $path,
        array $query = [],
        ?array $body = null,
        string $auth = 'jwt',
        ?string $apiKey = null,
        ?string $projectId = null,
        ?int $retries = null
    ): array {
        $method = strtoupper($method);
        $headers = array_merge(['Accept' => 'application/json'], $this->customHeaders);

        $encodedBody = null;
        if ($body !== null) {
            $headers['Content-Type'] = 'application/json';
            $encodedBody = json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        }

        if ($auth === 'jwt') {
            if ($this->token === null) {
                throw new DynamicApiException('Missing JWT token. Call login() or setToken() first.', 401);
            }
            $headers['Authorization'] = 'Bearer ' . $this->token;
            $proj = $projectId ?? $this->projectId;
            if ($proj !== '') {
                $headers['X-Project-Id'] = $proj;
            }
        } elseif ($auth === 'apikey') {
            $key = $apiKey ?? $this->apiKey;
            if ($key === null || $key === '') {
                throw new DynamicApiException('Missing API Key. Provide api_key in config or setApiKey().', 401);
            }
            $headers['X-API-Key'] = $key;
        }

        $qs = !empty($query) ? '?' . http_build_query($query) : '';
        $url = $this->baseUrl . (str_starts_with($path, '/') ? $path : '/' . $path) . $qs;
        $maxRetries = $retries ?? (in_array($method, ['GET', 'POST'], true) ? $this->retries : 0);

        for ($attempt = 0; $attempt <= $maxRetries; $attempt++) {
            $res = $this->executeTransport($method, $url, $headers, $encodedBody);
            $status = (int)$res['status'];
            $rawBody = (string)$res['body'];
            $resHeaders = array_change_key_case((array)($res['headers'] ?? []), CASE_LOWER);

            if ($status === 204) {
                return ['ok' => true];
            }

            $decoded = [];
            if ($rawBody !== '') {
                $parsed = json_decode($rawBody, true);
                $decoded = is_array($parsed) ? $parsed : ['raw' => $rawBody];
            }

            if ($status >= 200 && $status < 300) {
                return $decoded;
            }

            $retryAfter = isset($resHeaders['retry-after']) ? (int)$resHeaders['retry-after'] : (isset($decoded['retry_after']) ? (int)$decoded['retry_after'] : null);
            $retryable = in_array($status, [429, 502, 503, 504], true);
            if ($retryable && $attempt < $maxRetries) {
                $waitMs = ($retryAfter !== null && $retryAfter > 0 && $retryAfter <= 10)
                    ? $retryAfter * 1000
                    : (int)($this->retryDelayMs * (2 ** $attempt));
                usleep($waitMs * 1000);
                continue;
            }

            $message = is_string($decoded['error'] ?? null) ? $decoded['error'] : "HTTP {$status}";
            throw new DynamicApiException($message, $status, $decoded, $retryAfter);
        }

        throw new DynamicApiException('Request failed after retries', 0);
    }

    /**
     * @param array<string, mixed> $options
     * @return array<string, string>
     */
    private function buildListQuery(array $options): array
    {
        $query = [];
        if (isset($options['q']) && $options['q'] !== '') {
            $query['q'] = (string)$options['q'];
        }
        if (!empty($options['from'])) {
            $query['from'] = (string)$options['from'];
        }
        if (!empty($options['to'])) {
            $query['to'] = (string)$options['to'];
        }
        if (!empty($options['range'])) {
            $query['range'] = (string)$options['range'];
        }
        if (!empty($options['fields'])) {
            $query['fields'] = is_array($options['fields']) ? implode(',', $options['fields']) : (string)$options['fields'];
        }
        if (!empty($options['filter']) && is_array($options['filter'])) {
            $query['filter'] = json_encode($options['filter'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        }
        if (isset($options['limit'])) {
            $query['limit'] = (string)(int)$options['limit'];
        }
        if (isset($options['skip'])) {
            $query['skip'] = (string)(int)$options['skip'];
        }
        if (!empty($options['order'])) {
            $query['order'] = (string)$options['order'];
        }
        return $query;
    }

    /**
     * @param array<string, string> $headers
     * @return array{status:int, headers:array<string,string>, body:string}
     */
    private function executeTransport(string $method, string $url, array $headers, ?string $body): array
    {
        if ($this->transport !== null) {
            return ($this->transport)($method, $url, $headers, $body);
        }

        $ch = curl_init($url);
        if ($ch === false) {
            throw new DynamicApiException('Failed to initialize cURL', 0);
        }

        $headerLines = [];
        foreach ($headers as $k => $v) {
            $headerLines[] = "{$k}: {$v}";
        }

        $responseHeaders = [];
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST  => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => $this->timeout,
            CURLOPT_CONNECTTIMEOUT => min(5, $this->timeout),
            CURLOPT_HTTPHEADER     => $headerLines,
            CURLOPT_USERAGENT      => 'dynamic-api-php/1.0.0',
            CURLOPT_HEADERFUNCTION => static function ($ch, string $headerLine) use (&$responseHeaders): int {
                $len = strlen($headerLine);
                $parts = explode(':', $headerLine, 2);
                if (count($parts) === 2) {
                    $responseHeaders[strtolower(trim($parts[0]))] = trim($parts[1]);
                }
                return $len;
            },
        ]);

        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        }

        $raw = curl_exec($ch);
        if ($raw === false) {
            $err = curl_error($ch);
            curl_close($ch);
            throw new DynamicApiException("Network error: {$err}", 0);
        }

        $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        return [
            'status'  => $status,
            'headers' => $responseHeaders,
            'body'    => (string)$raw,
        ];
    }
}
