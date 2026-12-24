<?php

namespace App\Libraries;

use App\Exceptions\ApiException;
use App\Filters\ApiLoggerFilter;
use App\Filters\CorsFilter;
use CodeIgniter\Debug\ExceptionHandlerInterface;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Throwable;

class ApiExceptionHandler implements ExceptionHandlerInterface
{
    public function handle(
        Throwable $exception,
        RequestInterface $request,
        ResponseInterface $response,
        int $statusCode,
        int $exitCode
    ): void {
        if ($exception instanceof ApiException) {
            $code    = $exception->getHttpStatus();
            $message = $exception->getMessage();
            $errors  = $exception->getErrors();
            $data    = $exception->getData();
        } elseif ($exception instanceof PageNotFoundException || $statusCode === 404) {
            $code    = 404;
            $message = 'Endpoint tidak ditemukan.';
            $errors  = null;
            $data    = null;
        } else {
            $code    = ($statusCode >= 400 && $statusCode < 600) ? $statusCode : 500;
            $message = $code >= 500
                ? 'Terjadi kesalahan internal pada server gudang.'
                : $exception->getMessage();
            $errors = null;
            $data   = null;
        }

        $payload = [
            'code'    => $code,
            'status'  => false,
            'message' => $message,
            'data'    => $data,
            'errors'  => $errors,
            'meta'    => null,
        ];

        $response->setStatusCode($code)
            ->setHeader('Content-Type', 'application/json; charset=UTF-8')
            ->setJSON($payload);

        CorsFilter::attachHeaders($request, $response);
        ApiLoggerFilter::record($request, $response);
        $response->send();

        if (ENVIRONMENT !== 'testing') {
            exit($exitCode);
        }
    }
}
