<?php

namespace App\Controllers;

use CodeIgniter\HTTP\RedirectResponse;

class AuthController extends BaseWebController
{
    public function login(): string|RedirectResponse
    {
        if ($this->session->get('token') && $this->session->get('user_role')) {
            return redirect()->to('/dashboard');
        }

        $apiHealth = $this->api->healthCheck();

        return view('auth/login', [
            'pageTitle'  => 'Masuk',
            'apiHealth'  => $apiHealth,
            'apiBaseUrl' => $this->api->getBaseUrl(),
        ]);
    }

    public function attempt(): RedirectResponse
    {
        $email    = trim((string) $this->request->getPost('email'));
        $password = (string) $this->request->getPost('password');

        $validationErrors = [];
        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $validationErrors['email'] = 'Email wajib diisi dengan format yang valid.';
        }
        if ($password === '') {
            $validationErrors['password'] = 'Password wajib diisi.';
        }

        if ($validationErrors !== []) {
            return redirect()->to('/login')
                ->withInput()
                ->with('validation_errors', $validationErrors)
                ->with('error', 'Periksa kembali email dan password Anda.');
        }

        $res = $this->api->post('/auth/login', [
            'email'       => $email,
            'password'    => $password,
            'device_info' => substr('kasir-web ' . $this->request->getUserAgent()->getAgentString(), 0, 255),
        ], [], false);

        if (! $res['ok']) {
            $redirect = redirect()->to('/login')
                ->withInput()
                ->with('error', $this->formatApiErrorMessage($res));

            if (is_array($res['errors'])) {
                $redirect->with('validation_errors', $res['errors']);
            }

            return $redirect;
        }

        $data = (array) ($res['data'] ?? []);
        $user = (array) ($data['user'] ?? []);

        $this->session->set([
            'token'               => (string) ($data['token'] ?? ''),
            'token_expired_at'    => (string) ($data['expired_at'] ?? ''),
            'user_id'             => (int) ($user['id'] ?? 0),
            'user_nama'           => (string) ($user['nama'] ?? ''),
            'user_email'          => (string) ($user['email'] ?? ''),
            'user_role'           => (string) ($user['role'] ?? ''),
            'pos_idempotency_key' => generate_uuid_v4(),
        ]);

        return redirect()->to('/dashboard')->with('success', 'Selamat datang, ' . (string) ($user['nama'] ?? 'Pengguna') . '.');
    }

    public function logout(): RedirectResponse
    {
        if ($this->session->get('token')) {
            $this->api->post('/auth/logout', []);
        }

        $this->api->clearAuthSession();

        return redirect()->to('/login')->with('success', 'Anda telah keluar dari sistem.');
    }
}
