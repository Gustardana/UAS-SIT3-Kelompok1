<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Exceptions\ApiException;
use CodeIgniter\API\ResponseTrait;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Services;

abstract class BaseApiController extends BaseController
{
    use ResponseTrait;

    protected function respondSuccess(
        mixed $data = null,
        string $message = 'Permintaan berhasil diproses.',
        int $code = 200,
        ?array $meta = null
    ): ResponseInterface {
        $payload = [
            'code'    => $code,
            'status'  => true,
            'message' => $message,
            'data'    => $data,
            'errors'  => null,
            'meta'    => $meta,
        ];

        return $this->respond($payload, $code);
    }

    protected function respondError(
        string $message,
        int $code = 400,
        mixed $errors = null,
        mixed $data = null
    ): ResponseInterface {
        $payload = [
            'code'    => $code,
            'status'  => false,
            'message' => $message,
            'data'    => $data,
            'errors'  => $errors,
            'meta'    => null,
        ];

        return $this->respond($payload, $code);
    }

    protected function respondValidationError(
        array $errors,
        string $message = 'Validasi data gagal.'
    ): ResponseInterface {
        return $this->respondError($message, 422, $errors);
    }

    protected function respondFromApiException(ApiException $e): ResponseInterface
    {
        return $this->respondError(
            $e->getMessage(),
            $e->getHttpStatus(),
            $e->getErrors(),
            $e->getData()
        );
    }

    /**
     * Mem-parse body JSON request secara ketat.
     * Melempar ApiException 400 jika body JSON rusak/bukan object.
     *
     * @return array<string, mixed>
     */
    protected function getJsonBody(bool $allowEmpty = false): array
    {
        $rawBody = trim((string) $this->request->getBody());

        if ($rawBody === '') {
            $post = $this->request->getPost();
            if (is_array($post) && $post !== []) {
                return $post;
            }

            if ($allowEmpty) {
                return [];
            }

            throw new ApiException('Format JSON request tidak valid.', 400);
        }

        $decoded = json_decode($rawBody, true);
        if (json_last_error() !== JSON_ERROR_NONE || ! is_array($decoded)) {
            throw new ApiException('Format JSON request tidak valid.', 400);
        }

        return $decoded;
    }

    protected function currentUser(): ?array
    {
        return Services::authContext()->getUser();
    }

    protected function currentToken(): ?array
    {
        return Services::authContext()->getToken();
    }

    protected function setLogSummary(string $summary): void
    {
        Services::authContext()->setLogSummary($summary);
    }

    /**
     * @return array{page: int, per_page: int, offset: int}
     */
    protected function parsePagination(int $defaultPerPage = 10, int $maxPerPage = 100): array
    {
        $pageRaw    = $this->request->getGet('page');
        $perPageRaw = $this->request->getGet('per_page');

        $errors = [];

        if ($pageRaw !== null && $pageRaw !== '') {
            if (! is_numeric($pageRaw) || (int) $pageRaw < 1 || (string) (int) $pageRaw !== trim((string) $pageRaw)) {
                $errors['page'] = 'Nilai page harus bilangan bulat >= 1.';
            }
        }

        if ($perPageRaw !== null && $perPageRaw !== '') {
            if (
                ! is_numeric($perPageRaw)
                || (int) $perPageRaw < 1
                || (int) $perPageRaw > $maxPerPage
                || (string) (int) $perPageRaw !== trim((string) $perPageRaw)
            ) {
                $errors['per_page'] = "Nilai per_page harus antara 1 sampai {$maxPerPage}.";
            }
        }

        if ($errors !== []) {
            throw new ApiException('Parameter pagination tidak valid.', 422, $errors);
        }

        $page    = ($pageRaw !== null && $pageRaw !== '') ? (int) $pageRaw : 1;
        $perPage = ($perPageRaw !== null && $perPageRaw !== '') ? (int) $perPageRaw : $defaultPerPage;

        return [
            'page'     => $page,
            'per_page' => $perPage,
            'offset'   => ($page - 1) * $perPage,
        ];
    }

    /**
     * @return array{page: int, per_page: int, total: int, total_pages: int}
     */
    protected function buildPaginationMeta(int $page, int $perPage, int $total): array
    {
        return [
            'page'        => $page,
            'per_page'    => $perPage,
            'total'       => $total,
            'total_pages' => $total > 0 ? (int) ceil($total / $perPage) : 0,
        ];
    }
}
