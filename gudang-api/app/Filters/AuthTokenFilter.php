<?php

namespace App\Filters;

use App\Models\UserModel;
use App\Models\UserTokenModel;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Services;

class AuthTokenFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $authContext = Services::authContext();
        $authContext->clearAuth();

        $authHeader = $request->getHeaderLine('Authorization');
        if ($authHeader === '' && isset($_SERVER['HTTP_AUTHORIZATION'])) {
            $authHeader = (string) $_SERVER['HTTP_AUTHORIZATION'];
        }

        if (! preg_match('/^\s*Bearer\s+([A-Za-z0-9\-._~+\/]+=*)\s*$/', $authHeader, $matches)) {
            return $this->jsonError($request, 401, 'Token autentikasi tidak valid atau tidak disertakan.');
        }

        $plainToken = $matches[1];
        $now        = date('Y-m-d H:i:s');

        $tokenModel = new UserTokenModel();
        $tokenRow   = $tokenModel
            ->where('auth_key', $plainToken)
            ->where('revoked_at', null)
            ->where('expired_at >', $now)
            ->first();

        if (! $tokenRow) {
            return $this->jsonError($request, 401, 'Token autentikasi tidak valid atau sudah kedaluwarsa.');
        }

        $userModel = new UserModel();
        $user      = $userModel->find((int) $tokenRow['user_id']);

        if (! $user) {
            return $this->jsonError($request, 401, 'Pengguna pemilik token tidak ditemukan.');
        }

        if ((int) $user['is_active'] !== 1) {
            return $this->jsonError($request, 403, 'Akun Anda sedang dinonaktifkan. Hubungi Supervisor.');
        }

        unset($user['password']);
        $authContext->setAuth($user, $tokenRow);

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
