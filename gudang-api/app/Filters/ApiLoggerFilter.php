<?php

namespace App\Filters;

use App\Libraries\AuthContext;
use App\Models\IntegrationLogModel;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Services;
use Throwable;

class ApiLoggerFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $incomingId = trim($request->getHeaderLine('X-Request-Id'));
        $requestId  = $incomingId !== '' ? substr($incomingId, 0, 64) : AuthContext::generateUuidV4();

        Services::authContext()->resetRequest($requestId);

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return self::record($request, $response);
    }

    public static function record(RequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $authContext = Services::authContext();
        $requestId   = $authContext->getRequestId();
        $durationMs  = (int) round((microtime(true) - $authContext->getStartTime()) * 1000);

        $response->setHeader('X-Request-Id', $requestId);

        $method = strtoupper($request->getMethod());
        if ($method === 'OPTIONS') {
            return $response;
        }

        $uriPath = '/' . ltrim($request->getUri()->getPath(), '/');
        $status  = $response->getStatusCode();
        $summary = $authContext->getLogSummary();

        if ($summary === null || $summary === '') {
            $body    = (string) $response->getBody();
            $json    = json_decode($body, true);
            $msg     = is_array($json) && isset($json['message']) ? (string) $json['message'] : "HTTP {$status}";
            $user    = $authContext->getUser();
            $summary = $user ? "{$msg} ({$user['email']})" : $msg;
        }

        try {
            $logModel = new IntegrationLogModel();
            $logModel->insert([
                'request_id'  => $requestId,
                'direction'   => 'INBOUND_API',
                'endpoint'    => substr($uriPath, 0, 255),
                'method'      => substr($method, 0, 10),
                'http_status' => $status,
                'duration_ms' => max(0, $durationMs),
                'summary'     => $summary,
                'created_at'  => date('Y-m-d H:i:s'),
            ]);
        } catch (Throwable $e) {
            log_message('error', 'ApiLoggerFilter gagal mencatat log: ' . $e->getMessage());
        }

        return $response;
    }
}
