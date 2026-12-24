<?php

namespace App\Controllers;

use CodeIgniter\HTTP\RedirectResponse;

class KategoriController extends BaseWebController
{
    public function index(): string|RedirectResponse
    {
        if ($denied = $this->denyUnlessRole(['admin_gudang', 'supervisor'])) {
            return $denied;
        }

        $search = trim((string) ($this->request->getGet('search') ?? ''));
        $page   = max(1, (int) ($this->request->getGet('page') ?? 1));

        $res = $this->api->get('/kategori', [
            'search'   => $search,
            'page'     => $page,
            'per_page' => 20,
        ]);

        if ($redirect = $this->redirectIfReloginRequired($res)) {
            return $redirect;
        }

        return view('kategori/index', $this->layoutData(
            'Master Kategori',
            'kategori',
            [
                'categories' => $res['ok'] ? (array) ($res['data'] ?? []) : [],
                'meta'       => $res['ok'] ? (array) ($res['meta'] ?? []) : [],
                'search'     => $search,
                'apiError'   => ! $res['ok'] ? $res['message'] : null,
            ],
            ! empty($res['service_unavailable']) ? $this->offlineHealth($res) : null
        ));
    }

    public function store(): RedirectResponse
    {
        if ($denied = $this->denyUnlessRole(['admin_gudang', 'supervisor'])) {
            return $denied;
        }

        $res = $this->api->post('/kategori', [
            'kode_kategori' => trim((string) $this->request->getPost('kode_kategori')),
            'nama_kategori' => trim((string) $this->request->getPost('nama_kategori')),
        ]);

        if ($redirect = $this->redirectIfReloginRequired($res)) {
            return $redirect;
        }

        if (! $res['ok']) {
            return redirect()->to('/kategori')->with('error', $this->formatApiErrorMessage($res));
        }

        return redirect()->to('/kategori')->with('success', $res['message']);
    }

    public function update($id = null): RedirectResponse
    {
        if ($denied = $this->denyUnlessRole(['admin_gudang', 'supervisor'])) {
            return $denied;
        }

        $kategoriId = (int) $id;
        $res        = $this->api->put("/kategori/{$kategoriId}", [
            'kode_kategori' => trim((string) $this->request->getPost('kode_kategori')),
            'nama_kategori' => trim((string) $this->request->getPost('nama_kategori')),
        ]);

        if ($redirect = $this->redirectIfReloginRequired($res)) {
            return $redirect;
        }

        if (! $res['ok']) {
            return redirect()->to('/kategori')->with('error', $this->formatApiErrorMessage($res));
        }

        return redirect()->to('/kategori')->with('success', $res['message']);
    }

    public function delete($id = null): RedirectResponse
    {
        if ($denied = $this->denyUnlessRole(['admin_gudang', 'supervisor'])) {
            return $denied;
        }

        $kategoriId = (int) $id;
        $res        = $this->api->delete("/kategori/{$kategoriId}");

        if ($redirect = $this->redirectIfReloginRequired($res)) {
            return $redirect;
        }

        if (! $res['ok']) {
            return redirect()->to('/kategori')->with('error', $this->formatApiErrorMessage($res));
        }

        return redirect()->to('/kategori')->with('success', $res['message']);
    }
}
