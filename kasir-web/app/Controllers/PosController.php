<?php

namespace App\Controllers;

use CodeIgniter\HTTP\RedirectResponse;

class PosController extends BaseWebController
{
    public function index(): string|RedirectResponse
    {
        if ($denied = $this->denyUnlessRole(['kasir', 'supervisor'])) {
            return $denied;
        }

        if (! $this->session->get('pos_idempotency_key')) {
            $this->session->set('pos_idempotency_key', generate_uuid_v4());
        }

        $produkRes = $this->api->get('/produk', ['is_active' => 1, 'per_page' => 100]);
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

        return view('pos/index', $this->layoutData(
            'POS Kasir',
            'pos',
            [
                'products'       => $produkRes['ok'] ? (array) ($produkRes['data'] ?? []) : [],
                'categories'     => $kategoriRes['ok'] ? (array) ($kategoriRes['data'] ?? []) : [],
                'idempotencyKey' => (string) $this->session->get('pos_idempotency_key'),
                'cartBackupJson' => (string) ($this->session->getFlashdata('pos_cart_backup') ?? '[]'),
                'oldMetodeBayar' => (string) ($this->session->getFlashdata('pos_old_metode') ?? 'TUNAI'),
                'oldBayar'       => (string) ($this->session->getFlashdata('pos_old_bayar') ?? ''),
                'apiError'       => $apiError,
            ],
            $preloadedHealth
        ));
    }

    public function checkout(): RedirectResponse
    {
        if ($denied = $this->denyUnlessRole(['kasir', 'supervisor'])) {
            return $denied;
        }

        $itemsJson      = (string) ($this->request->getPost('items_json') ?? '[]');
        $metodeBayar    = strtoupper(trim((string) ($this->request->getPost('metode_bayar') ?? 'TUNAI')));
        $bayarRaw       = trim((string) ($this->request->getPost('bayar') ?? ''));
        $idempotencyKey = trim((string) ($this->request->getPost('idempotency_key') ?? $this->session->get('pos_idempotency_key') ?? ''));

        if ($idempotencyKey === '') {
            $idempotencyKey = generate_uuid_v4();
            $this->session->set('pos_idempotency_key', $idempotencyKey);
        }

        $decodedItems = json_decode($itemsJson, true);
        if (! is_array($decodedItems) || $decodedItems === []) {
            return redirect()->to('/pos')
                ->with('error', 'Keranjang belanja masih kosong. Tambahkan minimal 1 produk terlebih dahulu.');
        }

        $itemsPayload = [];
        foreach ($decodedItems as $item) {
            $pid = (int) ($item['produk_id'] ?? 0);
            $qty = (int) ($item['qty'] ?? 0);
            if ($pid > 0 && $qty > 0) {
                $itemsPayload[] = [
                    'produk_id' => $pid,
                    'qty'       => $qty,
                ];
            }
        }

        if ($itemsPayload === []) {
            return redirect()->to('/pos')
                ->with('error', 'Daftar item keranjang tidak valid.');
        }

        $payload = [
            'metode_bayar' => $metodeBayar,
            'items'        => $itemsPayload,
        ];

        if ($bayarRaw !== '' && is_numeric($bayarRaw)) {
            $payload['bayar'] = (int) $bayarRaw;
        }

        $res = $this->api->post('/transaksi', $payload, [
            'Idempotency-Key' => $idempotencyKey,
        ]);

        if ($redirect = $this->redirectIfReloginRequired($res)) {
            return $redirect;
        }

        if (! $res['ok']) {
            // Jika gagal karena validasi/konflik bisnis (bukan gangguan jaringan), regenerasi key untuk percobaan baru
            if (empty($res['service_unavailable'])) {
                $this->session->set('pos_idempotency_key', generate_uuid_v4());
            }

            return redirect()->to('/pos')
                ->with('pos_cart_backup', json_encode($itemsPayload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT))
                ->with('pos_old_metode', $metodeBayar)
                ->with('pos_old_bayar', $bayarRaw)
                ->with('error', $this->formatApiErrorMessage($res));
        }

        // Sukses (201 Created atau 200 Idempotent replay): buat UUID baru untuk transaksi berikutnya
        $this->session->set('pos_idempotency_key', generate_uuid_v4());

        $trxData = (array) ($res['data'] ?? []);
        $trxId   = (int) ($trxData['id'] ?? 0);
        $kode    = (string) ($trxData['kode_transaksi'] ?? '');

        if ($trxId > 0) {
            return redirect()->to('/transaksi/struk/' . $trxId)
                ->with('success', "Transaksi {$kode} berhasil diproses.");
        }

        return redirect()->to('/transaksi')->with('success', 'Transaksi berhasil diproses.');
    }
}
