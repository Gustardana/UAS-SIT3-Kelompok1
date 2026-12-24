<?php

namespace App\Controllers;

use CodeIgniter\HTTP\RedirectResponse;

class StokController extends BaseWebController
{
    public function index(): string|RedirectResponse
    {
        if ($denied = $this->denyUnlessRole(['admin_gudang', 'supervisor'])) {
            return $denied;
        }

        $produkId = trim((string) ($this->request->getGet('produk_id') ?? ''));
        $tipe     = trim((string) ($this->request->getGet('tipe') ?? ''));
        $dateFrom = trim((string) ($this->request->getGet('date_from') ?? ''));
        $dateTo   = trim((string) ($this->request->getGet('date_to') ?? ''));
        $page     = max(1, (int) ($this->request->getGet('page') ?? 1));

        $mutasiRes = $this->api->get('/stok/mutasi', [
            'produk_id' => $produkId,
            'tipe'      => $tipe,
            'date_from' => $dateFrom,
            'date_to'   => $dateTo,
            'page'      => $page,
            'per_page'  => 20,
        ]);

        if ($redirect = $this->redirectIfReloginRequired($mutasiRes)) {
            return $redirect;
        }

        $preloadedHealth = null;
        if (! empty($mutasiRes['service_unavailable'])) {
            $produkRes       = ['ok' => false, 'data' => [], 'message' => $mutasiRes['message']];
            $preloadedHealth = $this->offlineHealth($mutasiRes);
        } else {
            $produkRes = $this->api->get('/produk', ['per_page' => 100]);
            if ($redirect = $this->redirectIfReloginRequired($produkRes)) {
                return $redirect;
            }
            if (! empty($produkRes['service_unavailable'])) {
                $preloadedHealth = $this->offlineHealth($produkRes);
            }
        }

        $apiError = null;
        if (! $mutasiRes['ok']) {
            $apiError = $mutasiRes['message'];
        } elseif (! $produkRes['ok']) {
            $apiError = $produkRes['message'];
        }

        return view('stok/index', $this->layoutData(
            'Kartu Stok & Restock',
            'stok',
            [
                'mutations' => $mutasiRes['ok'] ? (array) ($mutasiRes['data'] ?? []) : [],
                'meta'      => $mutasiRes['ok'] ? (array) ($mutasiRes['meta'] ?? []) : [],
                'products'  => $produkRes['ok'] ? (array) ($produkRes['data'] ?? []) : [],
                'filters'   => [
                    'produk_id' => $produkId,
                    'tipe'      => $tipe,
                    'date_from' => $dateFrom,
                    'date_to'   => $dateTo,
                ],
                'apiError'  => $apiError,
            ],
            $preloadedHealth
        ));
    }

    public function store(): RedirectResponse
    {
        if ($denied = $this->denyUnlessRole(['admin_gudang', 'supervisor'])) {
            return $denied;
        }

        $redirectTo = trim((string) ($this->request->getPost('redirect_to') ?? '/stok'));
        if (! in_array($redirectTo, ['/stok', '/produk'], true)) {
            $redirectTo = '/stok';
        }

        $res = $this->api->post('/stok/mutasi', [
            'produk_id'      => (int) $this->request->getPost('produk_id'),
            'tipe'           => strtoupper(trim((string) $this->request->getPost('tipe'))),
            'qty_perubahan'  => (int) $this->request->getPost('qty_perubahan'),
            'referensi_kode' => trim((string) ($this->request->getPost('referensi_kode') ?? '')),
            'keterangan'     => trim((string) ($this->request->getPost('keterangan') ?? '')),
        ]);

        if ($redirect = $this->redirectIfReloginRequired($res)) {
            return $redirect;
        }

        if (! $res['ok']) {
            return redirect()->to($redirectTo)->with('error', $this->formatApiErrorMessage($res));
        }

        $d = (array) ($res['data'] ?? []);
        $msg = sprintf(
            'Mutasi %s (%+d) untuk %s berhasil. Stok sekarang: %d.',
            (string) ($d['tipe'] ?? ''),
            (int) ($d['qty_perubahan'] ?? 0),
            (string) ($d['nama_produk'] ?? 'produk'),
            (int) ($d['stok_sesudah'] ?? 0)
        );

        return redirect()->to($redirectTo)->with('success', $msg);
    }
}
