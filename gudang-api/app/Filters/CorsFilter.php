<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Services;

class CorsFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (strtoupper($request->getMethod()) === 'OPTIONS') {
            $response = Services::response();
            self::attachHeaders($request, $response);

            return $response->setStatusCode(204);
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return self::attachHeaders($request, $response);
    }

    public static function attachHeaders(RequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $rawOrigins     = (string) env('CORS_ALLOWED_ORIGINS', 'http://localhost:8081');
        $allowedOrigins = array_values(array_filter(array_map('trim', explode(',', $rawOrigins))));
        $requestOrigin  = trim($request->getHeaderLine('Origin'));

        if ($requestOrigin !== '' && (in_array('*', $allowedOrigins, true) || in_array($requestOrigin, $allowedOrigins, true))) {
            $response->setHeader('Access-Control-Allow-Origin', $requestOrigin);
            $response->setHeader('Vary', 'Origin');
        } elseif ($allowedOrigins !== []) {
            $response->setHeader('Access-Control-Allow-Origin', $allowedOrigins[0]);
            $response->setHeader('Vary', 'Origin');
        }

        $response->setHeader('Access-Control-Allow-Methods', 'GET, POST, PUT, PATCH, DELETE, OPTIONS');
        $response->setHeader('Access-Control-Allow-Headers', 'Authorization, Content-Type, Accept, Idempotency-Key, X-Request-Id');
        $response->setHeader('Access-Control-Expose-Headers', 'X-Request-Id');
        $response->setHeader('Access-Control-Max-Age', '86400');

        return $response;
    }
}
