<?php

namespace App\Services;

use App\Exceptions\ApiException;
use CodeIgniter\Database\BaseConnection;
use Config\Database;
use Throwable;

class TransaksiService
{
    private BaseConnection $db;
    private WebhookService $webhookService;

    public function __construct(?BaseConnection $db = null, ?WebhookService $webhookService = null)
    {
        $this->db             = $db ?? Database::connect();
        $this->webhookService = $webhookService ?? new WebhookService();
    }

    /**
     * Memproses checkout multi-item secara atomik dengan validasi Idempotency-Key,
     * pengurutan produk_id ASC + FOR UPDATE, kalkulasi harga di server,
     * pencatatan stok_mutasi (OUT), dan notifikasi Low-Stock Webhook pasca-commit.
     *
     * @param array<string, mixed> $user
     * @param array<string, mixed> $payload
     *
     * @return array{replayed: bool, transaksi: array<string, mixed>, low_stock_alerts: list<array<string, mixed>>}
     */
    public function checkout(array $user, array $payload, string $idempotencyKey): array
    {
        $idempotencyKey = trim($idempotencyKey);
        if ($idempotencyKey === '' || strlen($idempotencyKey) > 64) {
            throw new ApiException(
                'Header Idempotency-Key wajib disertakan untuk proses checkout.',
                400,
                ['Idempotency-Key' => 'Header Idempotency-Key tidak boleh kosong (maks 64 karakter).']
            );
        }

        // 1. Cek Idempotency-Key: jika sudah ada, kembalikan transaksi lama tanpa potong stok ulang
        $existing = $this->findHeaderByIdempotencyKey($idempotencyKey);
        if ($existing !== null) {
            return [
                'replayed'         => true,
                'transaksi'        => $this->getTransaksiDetailById((int) $existing['id']),
                'low_stock_alerts' => [],
            ];
        }

        // 2. Validasi payload checkout & gabungkan produk_id duplikat
        $validationErrors = [];

        $metodeBayar = strtoupper(trim((string) ($payload['metode_bayar'] ?? '')));
        if (! in_array($metodeBayar, ['TUNAI', 'QRIS', 'TRANSFER'], true)) {
            $validationErrors['metode_bayar'] = 'Metode bayar harus salah satu dari: TUNAI, QRIS, TRANSFER.';
        }

        $itemsRaw = $payload['items'] ?? null;
        if (! is_array($itemsRaw) || $itemsRaw === []) {
            $validationErrors['items'] = 'Daftar items wajib berupa array dan minimal berisi 1 produk.';
        }

        $mergedItems = [];
        if (is_array($itemsRaw)) {
            foreach ($itemsRaw as $idx => $item) {
                if (! is_array($item)) {
                    $validationErrors["items.{$idx}"] = 'Format item tidak valid.';
                    continue;
                }

                $pidRaw = $item['produk_id'] ?? null;
                $qtyRaw = $item['qty'] ?? null;

                $pid = (! is_bool($pidRaw) && filter_var($pidRaw, FILTER_VALIDATE_INT) !== false)
                    ? (int) $pidRaw
                    : 0;
                $qty = (! is_bool($qtyRaw) && filter_var($qtyRaw, FILTER_VALIDATE_INT) !== false)
                    ? (int) $qtyRaw
                    : 0;

                if ($pid < 1) {
                    $validationErrors["items.{$idx}.produk_id"] = 'produk_id harus bilangan bulat >= 1.';
                }
                if ($qty < 1) {
                    $validationErrors["items.{$idx}.qty"] = 'Jumlah qty setiap item harus bilangan bulat >= 1.';
                }

                if ($pid >= 1 && $qty >= 1) {
                    $mergedItems[$pid] = ($mergedItems[$pid] ?? 0) + $qty;
                }
            }
        }

        $bayarProvided = array_key_exists('bayar', $payload) && $payload['bayar'] !== null && $payload['bayar'] !== '';
        $bayarInput    = null;
        if ($bayarProvided) {
            if (is_bool($payload['bayar']) || filter_var($payload['bayar'], FILTER_VALIDATE_INT) === false || (int) $payload['bayar'] < 0) {
                $validationErrors['bayar'] = 'Nominal bayar harus berupa bilangan bulat >= 0.';
            } else {
                $bayarInput = (int) $payload['bayar'];
            }
        } elseif ($metodeBayar === 'TUNAI') {
            $validationErrors['bayar'] = 'Nominal bayar wajib diisi untuk metode TUNAI.';
        }

        if ($validationErrors !== []) {
            throw new ApiException('Validasi payload checkout gagal.', 422, $validationErrors);
        }

        // 3. Urutkan produk_id ascending untuk mencegah database deadlock
        ksort($mergedItems, SORT_NUMERIC);

        $now              = date('Y-m-d H:i:s');
        $lockClause       = strtolower($this->db->DBDriver) === 'sqlite3' ? '' : ' FOR UPDATE';
        $affectedProducts = [];
        $transaksiId      = 0;
        $kodeTransaksi    = '';

        // 4. Mulai Database Transaction atomik
        $this->db->transBegin();

        try {
            $lockedRows = [];
            $totalHarga = 0;
            $totalItem  = 0;

            // 5 & 6. Kunci setiap baris produk (FOR UPDATE) & verifikasi stok
            foreach ($mergedItems as $produkId => $qty) {
                $sql    = 'SELECT id, kode_produk, nama_produk, harga_jual, stok, min_stok, is_active FROM ' . $this->db->prefixTable('produk') . ' WHERE id = ? AND deleted_at IS NULL' . $lockClause;
                $produk = $this->db->query($sql, [$produkId])->getRowArray();

                if (! $produk || (int) $produk['is_active'] !== 1) {
                    $this->db->transRollback();
                    throw new ApiException(
                        "Produk dengan ID {$produkId} tidak ditemukan atau sudah tidak aktif.",
                        404,
                        ['produk_id' => $produkId]
                    );
                }

                $stokTersedia = (int) $produk['stok'];
                if ($stokTersedia < $qty) {
                    $this->db->transRollback();
                    throw new ApiException(
                        "Stok tidak mencukupi untuk produk {$produk['nama_produk']} (diminta: {$qty}, tersedia: {$stokTersedia}).",
                        409,
                        [
                            'produk_id'     => $produkId,
                            'nama_produk'   => (string) $produk['nama_produk'],
                            'qty_diminta'   => $qty,
                            'stok_tersedia' => $stokTersedia,
                        ]
                    );
                }

                // 7. Kalkulasi harga murni di sisi server
                $hargaSatuan = (int) $produk['harga_jual'];
                $subtotal    = $hargaSatuan * $qty;
                $totalHarga += $subtotal;
                $totalItem  += $qty;

                $lockedRows[] = [
                    'produk'       => $produk,
                    'qty'          => $qty,
                    'harga_satuan' => $hargaSatuan,
                    'subtotal'     => $subtotal,
                    'stok_sebelum' => $stokTersedia,
                    'stok_sesudah' => $stokTersedia - $qty,
                ];
            }

            // Validasi nominal pembayaran
            $bayar = $bayarInput ?? $totalHarga;
            if ($bayar < $totalHarga) {
                $this->db->transRollback();
                throw new ApiException(
                    'Nominal pembayaran kurang dari total belanja.',
                    409,
                    [
                        'total_harga' => $totalHarga,
                        'bayar'       => $bayar,
                        'kurang'      => $totalHarga - $bayar,
                    ]
                );
            }

            $kembalian     = $bayar - $totalHarga;
            $kodeTransaksi = $this->generateKodeTransaksi();

            // 8. Insert transaksi_header
            $this->db->table('transaksi_header')->insert([
                'kode_transaksi'  => $kodeTransaksi,
                'user_id'         => (int) $user['id'],
                'idempotency_key' => $idempotencyKey,
                'total_item'      => $totalItem,
                'total_harga'     => $totalHarga,
                'bayar'           => $bayar,
                'kembalian'       => $kembalian,
                'metode_bayar'    => $metodeBayar,
                'status'          => 'PAID',
                'tanggal'         => $now,
                'created_at'      => $now,
                'updated_at'      => $now,
            ]);
            $transaksiId = (int) $this->db->insertID();

            // Insert transaksi_detail, kurangi produk.stok, dan catat stok_mutasi (OUT)
            foreach ($lockedRows as $row) {
                $produk = $row['produk'];

                $this->db->table('transaksi_detail')->insert([
                    'transaksi_id'         => $transaksiId,
                    'produk_id'            => (int) $produk['id'],
                    'nama_produk_snapshot' => (string) $produk['nama_produk'],
                    'harga_satuan'         => $row['harga_satuan'],
                    'qty'                  => $row['qty'],
                    'subtotal'             => $row['subtotal'],
                ]);

                $this->db->table('produk')
                    ->where('id', (int) $produk['id'])
                    ->update([
                        'stok'       => $row['stok_sesudah'],
                        'updated_at' => $now,
                    ]);

                $this->db->table('stok_mutasi')->insert([
                    'produk_id'      => (int) $produk['id'],
                    'user_id'        => (int) $user['id'],
                    'tipe'           => 'OUT',
                    'qty_perubahan'  => -$row['qty'],
                    'stok_sebelum'   => $row['stok_sebelum'],
                    'stok_sesudah'   => $row['stok_sesudah'],
                    'referensi_kode' => $kodeTransaksi,
                    'keterangan'     => 'Penjualan POS',
                    'created_at'     => $now,
                ]);

                $affectedProducts[] = [
                    'id'          => (int) $produk['id'],
                    'kode_produk' => (string) $produk['kode_produk'],
                    'nama_produk' => (string) $produk['nama_produk'],
                    'stok'        => $row['stok_sesudah'],
                    'min_stok'    => (int) $produk['min_stok'],
                ];
            }

            if ($this->db->transStatus() === false) {
                $this->db->transRollback();
                throw new ApiException('Gagal menyelesaikan transaksi checkout.', 500);
            }

            // 9. Commit transaksi
            $this->db->transCommit();
        } catch (ApiException $e) {
            throw $e;
        } catch (Throwable $e) {
            $this->db->transRollback();

            // Penanganan race condition jika request concurrent dengan Idempotency-Key sama baru saja commit
            $replayed = $this->findHeaderByIdempotencyKey($idempotencyKey);
            if ($replayed !== null) {
                return [
                    'replayed'         => true,
                    'transaksi'        => $this->getTransaksiDetailById((int) $replayed['id']),
                    'low_stock_alerts' => [],
                ];
            }

            log_message('error', 'TransaksiService::checkout error: ' . $e->getMessage());
            throw new ApiException('Terjadi kesalahan saat memproses transaksi checkout.', 500);
        }

        // 10. Post-commit: panggil WebhookService di dalam blok try-catch (kegagalan webhook tidak menggagalkan checkout)
        $lowStockAlerts = [];
        try {
            $lowStockAlerts = $this->webhookService->notifyLowStockIfNeeded($affectedProducts, $kodeTransaksi);
        } catch (Throwable $e) {
            log_message('warning', 'Webhook low-stock pasca-checkout gagal: ' . $e->getMessage());
        }

        $detailData                     = $this->getTransaksiDetailById($transaksiId);
        $detailData['low_stock_alerts'] = $lowStockAlerts;

        return [
            'replayed'         => false,
            'transaksi'        => $detailData,
            'low_stock_alerts' => $lowStockAlerts,
        ];
    }

    /**
     * Membatalkan transaksi PAID -> VOID secara atomik, mengembalikan stok,
     * dan mencatat VOID_RETURN di stok_mutasi.
     *
     * @param array<string, mixed> $user
     *
     * @return array<string, mixed>
     */
    public function void(array $user, int $transaksiId, ?string $alasan = null): array
    {
        $now        = date('Y-m-d H:i:s');
        $lockClause = strtolower($this->db->DBDriver) === 'sqlite3' ? '' : ' FOR UPDATE';

        $this->db->transBegin();

        try {
            $headerSql = 'SELECT * FROM ' . $this->db->prefixTable('transaksi_header') . ' WHERE id = ?' . $lockClause;
            $header    = $this->db->query($headerSql, [$transaksiId])->getRowArray();

            if (! $header) {
                $this->db->transRollback();
                throw new ApiException("Transaksi dengan ID {$transaksiId} tidak ditemukan.", 404);
            }

            if ($header['status'] === 'VOID') {
                $this->db->transRollback();
                throw new ApiException(
                    "Transaksi {$header['kode_transaksi']} sudah berstatus VOID dan tidak dapat dibatalkan ulang.",
                    409,
                    null,
                    [
                        'id'     => $transaksiId,
                        'status' => 'VOID',
                    ]
                );
            }

            $details = $this->db->table('transaksi_detail')
                ->where('transaksi_id', $transaksiId)
                ->orderBy('produk_id', 'ASC')
                ->get()
                ->getResultArray();

            $this->db->table('transaksi_header')
                ->where('id', $transaksiId)
                ->update([
                    'status'     => 'VOID',
                    'updated_at' => $now,
                ]);

            $returnedItems = [];
            $alasanClean   = trim((string) ($alasan ?? ''));
            $keterangan    = $alasanClean !== ''
                ? substr("Void transaksi: {$alasanClean}", 0, 255)
                : 'Pembatalan transaksi (VOID) oleh Supervisor';

            foreach ($details as $detail) {
                $produkId  = (int) $detail['produk_id'];
                $qtyReturn = (int) $detail['qty'];

                $produkSql = 'SELECT id, nama_produk, stok FROM ' . $this->db->prefixTable('produk') . ' WHERE id = ?' . $lockClause;
                $produk    = $this->db->query($produkSql, [$produkId])->getRowArray();

                if (! $produk) {
                    $this->db->transRollback();
                    throw new ApiException("Produk ID {$produkId} pada detail transaksi tidak ditemukan.", 500);
                }

                $stokSebelum = (int) $produk['stok'];
                $stokSesudah = $stokSebelum + $qtyReturn;

                $this->db->table('produk')
                    ->where('id', $produkId)
                    ->update([
                        'stok'       => $stokSesudah,
                        'updated_at' => $now,
                    ]);

                $this->db->table('stok_mutasi')->insert([
                    'produk_id'      => $produkId,
                    'user_id'        => (int) $user['id'],
                    'tipe'           => 'VOID_RETURN',
                    'qty_perubahan'  => $qtyReturn,
                    'stok_sebelum'   => $stokSebelum,
                    'stok_sesudah'   => $stokSesudah,
                    'referensi_kode' => (string) $header['kode_transaksi'],
                    'keterangan'     => $keterangan,
                    'created_at'     => $now,
                ]);

                $returnedItems[] = [
                    'produk_id'        => $produkId,
                    'nama_produk'      => (string) $detail['nama_produk_snapshot'],
                    'qty_dikembalikan' => $qtyReturn,
                    'stok_sesudah'     => $stokSesudah,
                ];
            }

            if ($this->db->transStatus() === false) {
                $this->db->transRollback();
                throw new ApiException('Gagal memproses pembatalan transaksi.', 500);
            }

            $this->db->transCommit();
        } catch (ApiException $e) {
            throw $e;
        } catch (Throwable $e) {
            $this->db->transRollback();
            log_message('error', 'TransaksiService::void error: ' . $e->getMessage());
            throw new ApiException('Terjadi kesalahan saat membatalkan transaksi.', 500);
        }

        return [
            'id'             => $transaksiId,
            'kode_transaksi' => (string) $header['kode_transaksi'],
            'status'         => 'VOID',
            'voided_by'      => (string) ($user['nama'] ?? ''),
            'updated_at'     => $now,
            'returned_items' => $returnedItems,
        ];
    }

    /**
     * Mengambil detail lengkap transaksi beserta array items.
     *
     * @return array<string, mixed>
     */
    public function getTransaksiDetailById(int $transaksiId): array
    {
        $header = $this->db->table('transaksi_header th')
            ->select('th.*, u.nama AS kasir_nama')
            ->join('users u', 'u.id = th.user_id', 'left')
            ->where('th.id', $transaksiId)
            ->get()
            ->getRowArray();

        if (! $header) {
            throw new ApiException("Transaksi dengan ID {$transaksiId} tidak ditemukan.", 404);
        }

        $items = $this->db->table('transaksi_detail')
            ->where('transaksi_id', $transaksiId)
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        $formattedItems = array_map(static fn (array $row): array => [
            'id'                   => (int) $row['id'],
            'produk_id'            => (int) $row['produk_id'],
            'nama_produk_snapshot' => (string) $row['nama_produk_snapshot'],
            'harga_satuan'         => (int) $row['harga_satuan'],
            'qty'                  => (int) $row['qty'],
            'subtotal'             => (int) $row['subtotal'],
        ], $items);

        return [
            'id'              => (int) $header['id'],
            'kode_transaksi'  => (string) $header['kode_transaksi'],
            'idempotency_key' => (string) $header['idempotency_key'],
            'user_id'         => (int) $header['user_id'],
            'kasir_nama'      => (string) ($header['kasir_nama'] ?? ''),
            'total_item'      => (int) $header['total_item'],
            'total_harga'     => (int) $header['total_harga'],
            'bayar'           => (int) $header['bayar'],
            'kembalian'       => (int) $header['kembalian'],
            'metode_bayar'    => (string) $header['metode_bayar'],
            'status'          => (string) $header['status'],
            'tanggal'         => (string) $header['tanggal'],
            'items'           => $formattedItems,
        ];
    }

    private function findHeaderByIdempotencyKey(string $idempotencyKey): ?array
    {
        $row = $this->db->table('transaksi_header')
            ->where('idempotency_key', $idempotencyKey)
            ->get()
            ->getRowArray();

        return $row ?: null;
    }

    private function generateKodeTransaksi(): string
    {
        $datePart = date('Ymd');
        $prefix   = "TRX-{$datePart}-";

        $last = $this->db->table('transaksi_header')
            ->select('kode_transaksi')
            ->like('kode_transaksi', $prefix, 'after')
            ->orderBy('id', 'DESC')
            ->limit(1)
            ->get()
            ->getRowArray();

        $nextNum = 1;
        if ($last && preg_match('/-(\d+)$/', (string) $last['kode_transaksi'], $matches)) {
            $nextNum = ((int) $matches[1]) + 1;
        }

        $candidate = $prefix . str_pad((string) $nextNum, 4, '0', STR_PAD_LEFT);

        while ($this->db->table('transaksi_header')->where('kode_transaksi', $candidate)->countAllResults() > 0) {
            $nextNum++;
            $candidate = $prefix . str_pad((string) $nextNum, 4, '0', STR_PAD_LEFT);
        }

        return $candidate;
    }
}
