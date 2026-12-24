<?php

namespace App\Services;

use App\Exceptions\ApiException;
use CodeIgniter\Database\BaseConnection;
use Config\Database;
use Throwable;

class StokService
{
    private BaseConnection $db;
    private WebhookService $webhookService;

    public function __construct(?BaseConnection $db = null, ?WebhookService $webhookService = null)
    {
        $this->db             = $db ?? Database::connect();
        $this->webhookService = $webhookService ?? new WebhookService();
    }

    /**
     * Mencatat mutasi stok manual (IN atau ADJUSTMENT) secara atomik dengan FOR UPDATE.
     *
     * @param array<string, mixed> $user
     * @param array<string, mixed> $payload
     *
     * @return array<string, mixed>
     */
    public function catatMutasi(array $user, array $payload): array
    {
        $errors = [];

        $produkIdRaw = $payload['produk_id'] ?? null;
        $produkId    = (! is_bool($produkIdRaw) && filter_var($produkIdRaw, FILTER_VALIDATE_INT) !== false)
            ? (int) $produkIdRaw
            : 0;
        if ($produkId < 1) {
            $errors['produk_id'] = 'Produk wajib dipilih dengan ID yang valid.';
        }

        $tipe = strtoupper(trim((string) ($payload['tipe'] ?? '')));
        if (! in_array($tipe, ['IN', 'ADJUSTMENT'], true)) {
            $errors['tipe'] = 'Tipe mutasi manual hanya boleh IN atau ADJUSTMENT.';
        }

        $qtyRaw = $payload['qty_perubahan'] ?? null;
        $qty    = (! is_bool($qtyRaw) && filter_var($qtyRaw, FILTER_VALIDATE_INT) !== false)
            ? (int) $qtyRaw
            : null;
        if ($qty === null || $qty === 0) {
            $errors['qty_perubahan'] = 'Nilai qty_perubahan wajib bilangan bulat dan tidak boleh 0.';
        } elseif ($tipe === 'IN' && $qty < 1) {
            $errors['qty_perubahan'] = 'Untuk tipe IN, qty_perubahan harus lebih besar dari 0.';
        }

        $referensiKode = trim((string) ($payload['referensi_kode'] ?? ''));
        if (strlen($referensiKode) > 64) {
            $errors['referensi_kode'] = 'Referensi kode maksimal 64 karakter.';
        }

        $keterangan = trim((string) ($payload['keterangan'] ?? ''));
        if (strlen($keterangan) > 255) {
            $errors['keterangan'] = 'Keterangan maksimal 255 karakter.';
        }

        if ($errors !== []) {
            throw new ApiException('Validasi mutasi stok gagal.', 422, $errors);
        }

        $now = date('Y-m-d H:i:s');
        if ($referensiKode === '') {
            $prefix        = $tipe === 'IN' ? 'RESTOCK' : 'ADJ';
            $referensiKode = $prefix . '-' . date('Ymd-His') . '-' . str_pad((string) random_int(1, 999), 3, '0', STR_PAD_LEFT);
        }

        $lockClause = strtolower($this->db->DBDriver) === 'sqlite3' ? '' : ' FOR UPDATE';

        $this->db->transBegin();

        try {
            $sql    = 'SELECT id, kode_produk, nama_produk, stok, min_stok FROM ' . $this->db->prefixTable('produk') . ' WHERE id = ? AND deleted_at IS NULL' . $lockClause;
            $produk = $this->db->query($sql, [$produkId])->getRowArray();

            if (! $produk) {
                $this->db->transRollback();
                throw new ApiException("Produk dengan ID {$produkId} tidak ditemukan.", 404);
            }

            $stokSebelum = (int) $produk['stok'];
            $stokSesudah = $stokSebelum + $qty;

            if ($stokSesudah < 0) {
                $this->db->transRollback();
                throw new ApiException(
                    "Penyesuaian ditolak: stok produk {$produk['nama_produk']} saat ini {$stokSebelum}, tidak dapat dikurangi sebesar " . abs($qty) . '.',
                    409,
                    null,
                    [
                        'produk_id'     => $produkId,
                        'stok_tersedia' => $stokSebelum,
                        'qty_perubahan' => $qty,
                    ]
                );
            }

            $this->db->table('produk')
                ->where('id', $produkId)
                ->update([
                    'stok'       => $stokSesudah,
                    'updated_at' => $now,
                ]);

            $this->db->table('stok_mutasi')->insert([
                'produk_id'      => $produkId,
                'user_id'        => (int) $user['id'],
                'tipe'           => $tipe,
                'qty_perubahan'  => $qty,
                'stok_sebelum'   => $stokSebelum,
                'stok_sesudah'   => $stokSesudah,
                'referensi_kode' => $referensiKode,
                'keterangan'     => $keterangan !== '' ? $keterangan : ($tipe === 'IN' ? 'Restock gudang' : 'Penyesuaian stok'),
                'created_at'     => $now,
            ]);
            $mutasiId = (int) $this->db->insertID();

            if ($this->db->transStatus() === false) {
                $this->db->transRollback();
                throw new ApiException('Gagal menyimpan mutasi stok ke database.', 500);
            }

            $this->db->transCommit();
        } catch (ApiException $e) {
            throw $e;
        } catch (Throwable $e) {
            $this->db->transRollback();
            log_message('error', 'StokService::catatMutasi error: ' . $e->getMessage());
            throw new ApiException('Terjadi kesalahan saat memproses mutasi stok.', 500);
        }

        $lowStockTriggered = false;
        if ($stokSesudah <= (int) $produk['min_stok'] && $qty < 0) {
            try {
                $alerts = $this->webhookService->notifyLowStockIfNeeded([
                    [
                        'id'          => (int) $produk['id'],
                        'kode_produk' => (string) $produk['kode_produk'],
                        'nama_produk' => (string) $produk['nama_produk'],
                        'stok'        => $stokSesudah,
                        'min_stok'    => (int) $produk['min_stok'],
                    ],
                ], $referensiKode);
                $lowStockTriggered = $alerts !== [];
            } catch (Throwable $e) {
                log_message('warning', 'Webhook low-stock pada StokService gagal: ' . $e->getMessage());
            }
        }

        return [
            'id'                  => $mutasiId,
            'produk_id'           => $produkId,
            'kode_produk'         => (string) $produk['kode_produk'],
            'nama_produk'         => (string) $produk['nama_produk'],
            'tipe'                => $tipe,
            'qty_perubahan'       => $qty,
            'stok_sebelum'        => $stokSebelum,
            'stok_sesudah'        => $stokSesudah,
            'referensi_kode'      => $referensiKode,
            'keterangan'          => $keterangan !== '' ? $keterangan : ($tipe === 'IN' ? 'Restock gudang' : 'Penyesuaian stok'),
            'low_stock_triggered' => $lowStockTriggered,
            'created_at'          => $now,
        ];
    }
}
