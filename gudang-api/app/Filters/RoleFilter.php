<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Services;

class RoleFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $user = Services::authContext()->getUser();

        if (! $user) {
            return $this->jsonError($request, 401, 'Token autentikasi tidak valid atau sudah kedaluwarsa.');
        }

        $allowedRoles = is_array($arguments) ? array_map('trim', $arguments) : [];

        if ($allowedRoles !== [] && ! in_array($user['role'], $allowedRoles, true)) {
            $message = 'Akses ditolak. Peran Anda tidak memiliki izin untuk aksi ini.';
            if ($allowedRoles === ['supervisor']) {
                $message = 'Akses ditolak. Hanya Supervisor yang berwenang melakukan aksi ini.';
            }

            return $this->jsonError($request, 403, $message);
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return $response;
    }

    private function jsonError(RequestInterface $request, int $code, string $message): ResponseInterface
    {
        $response = Services::response()
            ->setStatusCode($code)
            ->setJSON([
                'code'    => $code,
                'status'  => false,
                'message' => $message,
                'data'    => null,
                'errors'  => null,
                'meta'    => null,
            ]);

        CorsFilter::attachHeaders($request, $response);

        return ApiLoggerFilter::record($request, $response);
    }
}
