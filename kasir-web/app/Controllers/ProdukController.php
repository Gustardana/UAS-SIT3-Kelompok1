<?php

namespace App\Controllers;

use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;

class ProdukController extends BaseWebController
{
    public function index(): string|RedirectResponse
    {
        if ($denied = $this->denyUnlessRole(['admin_gudang', 'supervisor'])) {
            return $denied;
        }

        $search     = trim((string) ($this->request->getGet('search') ?? ''));
        $kategoriId = trim((string) ($this->request->getGet('kategori_id') ?? ''));
        $lowStock   = (string) ($this->request->getGet('low_stock') ?? '');
        $page       = max(1, (int) ($this->request->getGet('page') ?? 1));

        $produkRes = $this->api->get('/produk', [
            'search'      => $search,
            'kategori_id' => $kategoriId,
            'low_stock'   => $lowStock === '1' ? '1' : '',
            'page'        => $page,
            'per_page'    => 10,
        ]);

        if ($redirect = $this->redirectIfReloginRequired($produkRes)) {
            return $redirect;
        }

        $preloadedHealth = null;
        if (! empty($produkRes['service_unavailable'])) {
            $kategoriRes     = ['ok' => false, 'data' => [], 'message' => $produkRes['message']];
            $preloadedHealth = $this->offlineHealth($produkRes);
        } else {
            $kategoriRes = $this->api->get('/kategori', ['per_page' => 100]);
            if ($redirect = $this->redirectIfReloginRequired($kategoriRes)) {
                return $redirect;
            }
            if (! empty($kategoriRes['service_unavailable'])) {
                $preloadedHealth = $this->offlineHealth($kategoriRes);
            }
        }

        $apiError = null;
        if (! $produkRes['ok']) {
            $apiError = $produkRes['message'];
        } elseif (! $kategoriRes['ok']) {
            $apiError = $kategoriRes['message'];
        }

        return view('produk/index', $this->layoutData(
            'Master Produk & Restock',
            'produk',
            [
                'products'   => $produkRes['ok'] ? (array) ($produkRes['data'] ?? []) : [],
                'meta'       => $produkRes['ok'] ? (array) ($produkRes['meta'] ?? []) : [],
                'categories' => $kategoriRes['ok'] ? (array) ($kategoriRes['data'] ?? []) : [],
                'filters'    => [
                    'search'      => $search,
                    'kategori_id' => $kategoriId,
                    'low_stock'   => $lowStock,
                ],
                'apiError'   => $apiError,
            ],
            $preloadedHealth
        ));
    }

    public function detail($id = null): string|RedirectResponse
    {
        if ($denied = $this->denyUnlessRole(['admin_gudang', 'supervisor'])) {
            return $denied;
        }

        $produkId = (int) $id;
        $res      = $this->api->get("/produk/{$produkId}");

        if ($redirect = $this->redirectIfReloginRequired($res)) {
            return $redirect;
        }

        if (! $res['ok'] && empty($res['service_unavailable'])) {
            return redirect()->to('/produk')->with('error', $this->formatApiErrorMessage($res));
        }

        return view('produk/detail', $this->layoutData(
            'Detail Produk & Kartu Stok',
            'produk',
            [
                'produk'   => $res['ok'] ? (array) ($res['data'] ?? []) : null,
                'apiError' => ! $res['ok'] ? $res['message'] : null,
            ]
        ));
    }

    public function lookupBarcode($kode = null): ResponseInterface
    {
        $cleanKode = trim((string) $kode);
        if ($cleanKode === '') {
            return $this->response->setStatusCode(422)->setJSON([
                'ok'      => false,
                'message' => 'Kode barcode tidak boleh kosong.',
                'data'    => null,
            ]);
        }

        $res = $this->api->get('/produk/barcode/' . rawurlencode($cleanKode));

        if (! empty($res['require_relogin'])) {
            return $this->response->setStatusCode(401)->setJSON([
                'ok'              => false,
                'require_relogin' => true,
                'message'         => 'Sesi login telah berakhir. Silakan login kembali.',
                'data'            => null,
            ]);
        }

        $httpStatus = $res['ok'] ? 200 : (($res['http_status'] >= 400 && $res['http_status'] < 600) ? $res['http_status'] : 503);

        return $this->response->setStatusCode($httpStatus)->setJSON([
            'ok'      => (bool) $res['ok'],
            'message' => (string) $res['message'],
            'data'    => $res['data'],
            'errors'  => $res['errors'],
        ]);
    }

    public function store(): RedirectResponse
    {
        if ($denied = $this->denyUnlessRole(['admin_gudang', 'supervisor'])) {
            return $denied;
        }

        $res = $this->api->post('/produk', [
            'kategori_id' => (int) $this->request->getPost('kategori_id'),
            'kode_produk' => trim((string) $this->request->getPost('kode_produk')),
            'nama_produk' => trim((string) $this->request->getPost('nama_produk')),
            'harga_beli'  => (int) $this->request->getPost('harga_beli'),
            'harga_jual'  => (int) $this->request->getPost('harga_jual'),
            'stok'        => (int) $this->request->getPost('stok'),
            'min_stok'    => (int) $this->request->getPost('min_stok'),
            'is_active'   => (int) ($this->request->getPost('is_active') ?? 1),
        ]);

        if ($redirect = $this->redirectIfReloginRequired($res)) {
            return $redirect;
        }

        if (! $res['ok']) {
            return redirect()->to('/produk')->with('error', $this->formatApiErrorMessage($res));
        }

        return redirect()->to('/produk')->with('success', $res['message']);
    }

    public function update($id = null): RedirectResponse
    {
        if ($denied = $this->denyUnlessRole(['admin_gudang', 'supervisor'])) {
            return $denied;
        }

        $produkId = (int) $id;
        $res      = $this->api->put("/produk/{$produkId}", [
            'kategori_id' => (int) $this->request->getPost('kategori_id'),
            'kode_produk' => trim((string) $this->request->getPost('kode_produk')),
            'nama_produk' => trim((string) $this->request->getPost('nama_produk')),
            'harga_beli'  => (int) $this->request->getPost('harga_beli'),
            'harga_jual'  => (int) $this->request->getPost('harga_jual'),
            'min_stok'    => (int) $this->request->getPost('min_stok'),
            'is_active'   => (int) ($this->request->getPost('is_active') ?? 1),
        ]);

        if ($redirect = $this->redirectIfReloginRequired($res)) {
            return $redirect;
        }

        if (! $res['ok']) {
            return redirect()->to('/produk')->with('error', $this->formatApiErrorMessage($res));
        }

        return redirect()->to('/produk')->with('success', $res['message']);
    }

    public function delete($id = null): RedirectResponse
    {
        if ($denied = $this->denyUnlessRole(['admin_gudang', 'supervisor'])) {
            return $denied;
        }

        $produkId = (int) $id;
        $res      = $this->api->delete("/produk/{$produkId}");

        if ($redirect = $this->redirectIfReloginRequired($res)) {
            return $redirect;
        }

        if (! $res['ok']) {
            return redirect()->to('/produk')->with('error', $this->formatApiErrorMessage($res));
        }

        return redirect()->to('/produk')->with('success', $res['message']);
    }
}
