<?php

namespace App\Controllers\Api;

use App\Exceptions\ApiException;
use App\Models\UserModel;
use App\Models\UserTokenModel;
use CodeIgniter\HTTP\ResponseInterface;

class AuthController extends BaseApiController
{
    public function register(): ResponseInterface
    {
        try {
            $payload = $this->getJsonBody();
        } catch (ApiException $e) {
            return $this->respondFromApiException($e);
        }

        $nama     = trim((string) ($payload['nama'] ?? ''));
        $email    = strtolower(trim((string) ($payload['email'] ?? '')));
        $password = (string) ($payload['password'] ?? '');

        $errors = [];
        if ($nama === '' || strlen($nama) < 2 || strlen($nama) > 150) {
            $errors['nama'] = 'Nama wajib diisi (2 sampai 150 karakter).';
        }
        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
            $errors['email'] = 'Email wajib diisi dengan format yang valid.';
        }
        if (strlen($password) < 8 || strlen($password) > 100) {
            $errors['password'] = 'Password minimal terdiri dari 8 karakter.';
        }

        $userModel = new UserModel();
        if (! isset($errors['email']) && $userModel->where('email', $email)->first()) {
            $errors['email'] = 'Email sudah terdaftar.';
        }

        if ($errors !== []) {
            return $this->respondValidationError($errors, 'Validasi data registrasi gagal.');
        }

        $userId = (int) $userModel->insert([
            'nama'      => $nama,
            'email'     => $email,
            'password'  => password_hash($password, PASSWORD_DEFAULT),
            'role'      => 'kasir',
            'is_active' => 1,
        ]);

        $created = $userModel->find($userId);

        $this->setLogSummary("Registrasi akun baru: {$email} (role: kasir)");

        return $this->respondSuccess([
            'id'         => (int) $created['id'],
            'nama'       => (string) $created['nama'],
            'email'      => (string) $created['email'],
            'role'       => (string) $created['role'],
            'is_active'  => (int) $created['is_active'],
            'created_at' => (string) $created['created_at'],
        ], 'Registrasi akun berhasil.', 201);
    }

    public function login(): ResponseInterface
    {
        try {
            $payload = $this->getJsonBody();
        } catch (ApiException $e) {
            return $this->respondFromApiException($e);
        }

        $email      = strtolower(trim((string) ($payload['email'] ?? '')));
        $password   = (string) ($payload['password'] ?? '');
        $deviceInfo = trim((string) ($payload['device_info'] ?? $this->request->getHeaderLine('User-Agent')));

        $errors = [];
        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Email wajib diisi dengan format yang valid.';
        }
        if ($password === '') {
            $errors['password'] = 'Password wajib diisi.';
        }

        if ($errors !== []) {
            return $this->respondValidationError($errors, 'Validasi login gagal.');
        }

        $userModel = new UserModel();
        $user      = $userModel->where('email', $email)->first();

        if (! $user || ! password_verify($password, (string) $user['password'])) {
            $this->setLogSummary("Login gagal untuk {$email}");

            return $this->respondError('Email atau password tidak valid.', 401);
        }

        if ((int) $user['is_active'] !== 1) {
            $this->setLogSummary("Login ditolak (akun nonaktif): {$email}");

            return $this->respondError('Akun Anda sedang dinonaktifkan. Hubungi Supervisor.', 403);
        }

        $ttlHours  = max(1, (int) env('API_TOKEN_TTL_HOURS', 24));
        $now       = date('Y-m-d H:i:s');
        $expiredAt = date('Y-m-d H:i:s', strtotime("+{$ttlHours} hours"));
        $token     = bin2hex(random_bytes(50));

        $tokenModel = new UserTokenModel();
        $tokenModel->insert([
            'user_id'     => (int) $user['id'],
            'auth_key'    => $token,
            'device_info' => $deviceInfo !== '' ? substr($deviceInfo, 0, 255) : null,
            'expired_at'  => $expiredAt,
            'revoked_at'  => null,
            'created_at'  => $now,
        ]);

        $this->setLogSummary("Login berhasil: {$user['email']} ({$user['role']})");

        return $this->respondSuccess([
            'token'      => $token,
            'token_type' => 'Bearer',
            'expired_at' => $expiredAt,
            'user'       => [
                'id'    => (int) $user['id'],
                'nama'  => (string) $user['nama'],
                'email' => (string) $user['email'],
                'role'  => (string) $user['role'],
            ],
        ], 'Login berhasil.', 200);
    }

    public function me(): ResponseInterface
    {
        $user  = $this->currentUser();
        $token = $this->currentToken();

        if (! $user || ! $token) {
            return $this->respondError('Token autentikasi tidak valid atau sudah kedaluwarsa.', 401);
        }

        return $this->respondSuccess([
            'id'               => (int) $user['id'],
            'nama'             => (string) $user['nama'],
            'email'            => (string) $user['email'],
            'role'             => (string) $user['role'],
            'is_active'        => (int) $user['is_active'],
            'token_expired_at' => (string) $token['expired_at'],
        ], 'Profil pengguna berhasil diambil.', 200);
    }

    public function logout(): ResponseInterface
    {
        $user  = $this->currentUser();
        $token = $this->currentToken();

        if (! $user || ! $token) {
            return $this->respondError('Token autentikasi tidak valid atau sudah kedaluwarsa.', 401);
        }

        $revokedAt  = date('Y-m-d H:i:s');
        $tokenModel = new UserTokenModel();
        $tokenModel->update((int) $token['id'], ['revoked_at' => $revokedAt]);

        $this->setLogSummary("Logout berhasil: {$user['email']}");

        return $this->respondSuccess([
            'revoked_at' => $revokedAt,
        ], 'Logout berhasil. Token telah dicabut.', 200);
    }
}
