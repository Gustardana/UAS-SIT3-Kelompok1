<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class WebRoleFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $role = (string) (session()->get('user_role') ?? '');
        if ($role === '') {
            return redirect()->to('/login')->with('error', 'Sesi login tidak ditemukan.');
        }

        $allowedRoles = is_array($arguments) ? array_map('trim', $arguments) : [];
        if ($allowedRoles !== [] && ! in_array($role, $allowedRoles, true)) {
            return redirect()->to('/dashboard')->with('error', 'Akses ditolak. Peran Anda tidak memiliki izin membuka halaman tersebut.');
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return $response;
    }
}
