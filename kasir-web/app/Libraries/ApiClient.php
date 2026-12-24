<?php

namespace App\Libraries;

use Config\Services;
use Throwable;

/**
 * REST Client pembungkus CI4 CURLRequest untuk komunikasi eksklusif
 * kasir-web (:8081) -> gudang-api (:8080).
 */
class ApiClient
{
    private string $baseUrl;
    private float $timeout;
    private float $connectTimeout;
    private float $healthTimeout;
    private int $maxRetries;

    public const UNAVAILABLE_MESSAGE = 'Koneksi ke Server Gudang sedang terganggu. Silakan coba beberapa saat lagi.';

    public function __construct()
    {
        $this->baseUrl        = rtrim((string) env('API_BASE_URL', 'http://localhost:8080/api/v1'), '/');
        $this->timeout        = max(1.0, (float) env('API_TIMEOUT', 10));
        $this->connectTimeout = max(1.0, (float) env('API_CONNECT_TIMEOUT', 3));
        $this->healthTimeout  = max(1.0, (float) env('API_HEALTH_TIMEOUT', 3));
        $this->maxRetries     = max(0, (int) env('API_MAX_RETRIES', 2));
    }

    public function getBaseUrl(): string
    {
        return $this->baseUrl;
    }

    /**
     * @param array<string, mixed>  $query
     * @param array<string, string> $headers
     *
     * @return array<string, mixed>
     */
    public function get(string $path, array $query = [], array $headers = []): array
    {
        if ($query !== []) {
            $filtered = array_filter($query, static fn ($v): bool => $v !== null && $v !== '');
            if ($filtered !== []) {
                $path .= (str_contains($path, '?') ? '&' : '?') . http_build_query($filtered);
            }
        }

        return $this->request('GET', $path, null, $headers);
    }

    /**
     * @param array<string, mixed>  $payload
     * @param array<string, string> $headers
     *
     * @return array<string, mixed>
     */
    public function post(string $path, array $payload = [], array $headers = [], bool $withAuth = true): array
    {
        return $this->request('POST', $path, $payload, $headers, $withAuth);
    }

    /**
     * @param array<string, mixed>  $payload
     * @param array<string, string> $headers
     *
     * @return array<string, mixed>
     */
    public function put(string $path, array $payload = [], array $headers = []): array
    {
        return $this->request('PUT', $path, $payload, $headers);
    }

    /**
     * @param array<string, string> $headers
     *
     * @return array<string, mixed>
     */
    public function delete(string $path, array $headers = []): array
    {
        return $this->request('DELETE', $path, null, $headers);
    }

    /**
     * Cek kesehatan koneksi ke gudang-api (/health) secara cepat tanpa retry.
     *
     * @return array{online: bool, latency_ms: int, database: string, message: string, base_url: string}
     */
    public function healthCheck(): array
    {
        $startedAt = microtime(true);
        $url       = $this->baseUrl . '/health';

        try {
            $client = Services::curlrequest([
                'timeout'         => min($this->healthTimeout, $this->timeout),
                'connect_timeout' => min($this->healthTimeout, $this->connectTimeout),
                'http_errors'     => false,
            ], null, null, false);

            $response  = $client->request('GET', $url, [
                'headers' => [
                    'Accept'       => 'application/json',
                    'X-Request-Id' => generate_uuid_v4(),
                ],
            ]);
            $latencyMs = (int) round((microtime(true) - $startedAt) * 1000);
            $status    = $response->getStatusCode();
            $decoded   = json_decode((string) $response->getBody(), true);

            if ($status === 200 && is_array($decoded) && ($decoded['status'] ?? false) === true) {
                return [
                    'online'     => true,
                    'latency_ms' => max(1, $latencyMs),
                    'database'   => (string) ($decoded['data']['database'] ?? 'connected'),
                    'message'    => (string) ($decoded['message'] ?? 'Server gudang-api beroperasi normal.'),
                    'base_url'   => $this->baseUrl,
                ];
            }

            return [
                'online'     => false,
                'latency_ms' => max(1, $latencyMs),
                'database'   => (string) ($decoded['data']['database'] ?? 'disconnected'),
                'message'    => (string) ($decoded['message'] ?? self::UNAVAILABLE_MESSAGE),
                'base_url'   => $this->baseUrl,
            ];
        } catch (Throwable $e) {
            $latencyMs = (int) round((microtime(true) - $startedAt) * 1000);
            log_message('warning', 'ApiClient::healthCheck gagal: ' . $e->getMessage());

            return [
                'online'     => false,
                'latency_ms' => max(1, $latencyMs),
                'database'   => 'unreachable',
                'message'    => self::UNAVAILABLE_MESSAGE,
                'base_url'   => $this->baseUrl,
            ];
        }
    }

    /**
     * Eksekusi HTTP request dengan auto-header, retry aman terbatas (khusus GET atau
     * request yang membawa Idempotency-Key), dan pemetaan status error standar.
     *
     * @param array<string, mixed>|null $payload
     * @param array<string, string>     $extraHeaders
     *
     * @return array<string, mixed>
     */
    private function request(
        string $method,
        string $path,
        ?array $payload = null,
        array $extraHeaders = [],
        bool $withAuth = true
    ): array {
        $method   = strtoupper($method);
        $cleanUri = '/' . ltrim($path, '/');
        $url      = $this->baseUrl . $cleanUri;
        $session  = session();

        $headers = [
            'Accept'       => 'application/json',
            'X-Request-Id' => generate_uuid_v4(),
        ];

        if ($payload !== null) {
            $headers['Content-Type'] = 'application/json';
        }

        if ($withAuth) {
            $token = (string) ($session->get('token') ?? '');
            if ($token !== '') {
                $headers['Authorization'] = 'Bearer ' . $token;
            }
        }

        foreach ($extraHeaders as $k => $v) {
            $headers[$k] = $v;
        }

        $hasIdempotencyKey = false;
        foreach ($headers as $hk => $hv) {
            if (strtolower($hk) === 'idempotency-key' && trim($hv) !== '') {
                $hasIdempotencyKey = true;
                break;
            }
        }

        // Retry hanya diperbolehkan untuk GET atau request yang membawa Idempotency-Key
        $canRetry    = ($method === 'GET') || $hasIdempotencyKey;
        $maxAttempts = 1 + ($canRetry ? $this->maxRetries : 0);

        $options = ['headers' => $headers];
        if ($payload !== null) {
            $options['body'] = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }

        $startedAt   = microtime(true);
        $lastError   = '';
        $isLoginCall = str_starts_with($cleanUri, '/auth/login');

        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            try {
                $client = Services::curlrequest([
                    'timeout'         => $this->timeout,
                    'connect_timeout' => $this->connectTimeout,
                    'http_errors'     => false,
                ], null, null, false);

                $response   = $client->request($method, $url, $options);
                $statusCode = $response->getStatusCode();
                $latencyMs  = (int) round((microtime(true) - $startedAt) * 1000);
                $decoded    = json_decode((string) $response->getBody(), true);

                // Retry terbatas untuk 502/503/504 sementara pada metode aman
                if ($canRetry && in_array($statusCode, [502, 503, 504], true) && $attempt < $maxAttempts) {
                    usleep(150_000);
                    continue;
                }

                if ($statusCode === 200 || $statusCode === 201) {
                    return [
                        'ok'                  => true,
                        'http_status'         => $statusCode,
                        'message'             => (string) ($decoded['message'] ?? 'Permintaan berhasil.'),
                        'data'                => $decoded['data'] ?? null,
                        'errors'              => null,
                        'meta'                => $decoded['meta'] ?? null,
                        'require_relogin'     => false,
                        'service_unavailable' => false,
                        'latency_ms'          => max(1, $latencyMs),
                    ];
                }

                if ($statusCode === 401) {
                    if (! $isLoginCall) {
                        $this->clearAuthSession();
                    }

                    return [
                        'ok'                  => false,
                        'http_status'         => 401,
                        'message'             => (string) ($decoded['message'] ?? 'Sesi autentikasi berakhir. Silakan login kembali.'),
                        'data'                => null,
                        'errors'              => is_array($decoded['errors'] ?? null) ? $decoded['errors'] : null,
                        'meta'                => null,
                        'require_relogin'     => ! $isLoginCall,
                        'service_unavailable' => false,
                        'latency_ms'          => max(1, $latencyMs),
                    ];
                }

                if (in_array($statusCode, [400, 403, 404, 409, 422], true)) {
                    return [
                        'ok'                  => false,
                        'http_status'         => $statusCode,
                        'message'             => (string) ($decoded['message'] ?? "Permintaan ditolak (HTTP {$statusCode})."),
                        'data'                => $decoded['data'] ?? null,
                        'errors'              => is_array($decoded['errors'] ?? null) ? $decoded['errors'] : null,
                        'meta'                => $decoded['meta'] ?? null,
                        'require_relogin'     => false,
                        'service_unavailable' => false,
                        'latency_ms'          => max(1, $latencyMs),
                    ];
                }

                // 500+ atau respons non-JSON tak terduga
                return [
                    'ok'                  => false,
                    'http_status'         => $statusCode,
                    'message'             => self::UNAVAILABLE_MESSAGE,
                    'data'                => null,
                    'errors'              => null,
                    'meta'                => null,
                    'require_relogin'     => false,
                    'service_unavailable' => true,
                    'latency_ms'          => max(1, $latencyMs),
                ];
            } catch (Throwable $e) {
                $lastError = $e->getMessage();
                log_message('warning', "ApiClient [{$method} {$cleanUri}] attempt {$attempt}/{$maxAttempts} failed: {$lastError}");

                if ($attempt < $maxAttempts) {
                    usleep(150_000);
                    continue;
                }
            }
        }

        $latencyMs = (int) round((microtime(true) - $startedAt) * 1000);

        return [
            'ok'                  => false,
            'http_status'         => 0,
            'message'             => self::UNAVAILABLE_MESSAGE,
            'data'                => null,
            'errors'              => null,
            'meta'                => null,
            'require_relogin'     => false,
            'service_unavailable' => true,
            'latency_ms'          => max(1, $latencyMs),
        ];
    }

    public function clearAuthSession(): void
    {
        session()->remove([
            'token',
            'user_id',
            'user_nama',
            'user_email',
            'user_role',
            'token_expired_at',
            'pos_idempotency_key',
        ]);
    }
}
