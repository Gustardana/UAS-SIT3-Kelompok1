<?php

namespace App\Controllers\Api;

use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;

class DashboardController extends BaseApiController
{
    public function summary(): ResponseInterface
    {
        $db        = Database::connect();
        $today     = date('Y-m-d');
        $startDay  = $today . ' 00:00:00';
        $endDay    = $today . ' 23:59:59';

        $paidAgg = $db->table('transaksi_header')
            ->selectSum('total_harga', 'omzet')
            ->selectCount('id', 'jumlah')
            ->where('status', 'PAID')
            ->where('tanggal >=', $startDay)
            ->where('tanggal <=', $endDay)
            ->get()
            ->getRowArray();

        $voidCount = $db->table('transaksi_header')
            ->where('status', 'VOID')
            ->where('tanggal >=', $startDay)
            ->where('tanggal <=', $endDay)
            ->countAllResults();

        $totalProdukAktif = $db->table('produk')
            ->where('deleted_at', null)
            ->where('is_active', 1)
            ->countAllResults();

        $lowStockRows = $db->table('produk p')
            ->select('p.id, p.kode_produk, p.nama_produk, k.nama_kategori, p.stok, p.min_stok')
            ->join('kategori k', 'k.id = p.kategori_id', 'left')
            ->where('p.deleted_at', null)
            ->where('p.is_active', 1)
            ->where('p.stok <= p.min_stok', null, false)
            ->orderBy('p.stok', 'ASC')
            ->get()
            ->getResultArray();

        $lowStockProducts = array_map(static fn (array $row): array => [
            'id'            => (int) $row['id'],
            'kode_produk'   => (string) $row['kode_produk'],
            'nama_produk'   => (string) $row['nama_produk'],
            'nama_kategori' => (string) ($row['nama_kategori'] ?? ''),
            'stok'          => (int) $row['stok'],
            'min_stok'      => (int) $row['min_stok'],
        ], $lowStockRows);

        $recentRows = $db->table('transaksi_header th')
            ->select('th.id, th.kode_transaksi, u.nama AS kasir_nama, th.total_harga, th.metode_bayar, th.status, th.tanggal')
            ->join('users u', 'u.id = th.user_id', 'left')
            ->orderBy('th.id', 'DESC')
            ->limit(5)
            ->get()
            ->getResultArray();

        $recentTransactions = array_map(static fn (array $row): array => [
            'id'             => (int) $row['id'],
            'kode_transaksi' => (string) $row['kode_transaksi'],
            'kasir_nama'     => (string) ($row['kasir_nama'] ?? ''),
            'total_harga'    => (int) $row['total_harga'],
            'metode_bayar'   => (string) $row['metode_bayar'],
            'status'         => (string) $row['status'],
            'tanggal'        => (string) $row['tanggal'],
        ], $recentRows);

        return $this->respondSuccess([
            'tanggal'                 => $today,
            'omzet_hari_ini'          => (int) ($paidAgg['omzet'] ?? 0),
            'transaksi_hari_ini'      => (int) ($paidAgg['jumlah'] ?? 0),
            'transaksi_void_hari_ini' => (int) $voidCount,
            'total_produk_aktif'      => (int) $totalProdukAktif,
            'jumlah_low_stock'        => count($lowStockProducts),
            'low_stock_products'      => $lowStockProducts,
            'recent_transactions'     => $recentTransactions,
        ], 'Ringkasan dashboard berhasil diambil.', 200);
    }
}
