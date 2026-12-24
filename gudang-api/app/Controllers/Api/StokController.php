<?php

namespace App\Controllers\Api;

use App\Exceptions\ApiException;
use App\Services\StokService;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;

class StokController extends BaseApiController
{
    public function index(): ResponseInterface
    {
        try {
            $paging = $this->parsePagination(20, 100);
        } catch (ApiException $e) {
            return $this->respondFromApiException($e);
        }

        $produkId = $this->request->getGet('produk_id');
        $tipe     = strtoupper(trim((string) ($this->request->getGet('tipe') ?? '')));
        $dateFrom = trim((string) ($this->request->getGet('date_from') ?? ''));
        $dateTo   = trim((string) ($this->request->getGet('date_to') ?? ''));

        $db = Database::connect();

        $applyFilters = static function ($builder) use ($produkId, $tipe, $dateFrom, $dateTo): void {
            if ($produkId !== null && $produkId !== '' && filter_var($produkId, FILTER_VALIDATE_INT) !== false) {
                $builder->where('sm.produk_id', (int) $produkId);
            }
            if ($tipe !== '' && in_array($tipe, ['IN', 'OUT', 'ADJUSTMENT', 'VOID_RETURN'], true)) {
                $builder->where('sm.tipe', $tipe);
            }
            if ($dateFrom !== '') {
                $builder->where('sm.created_at >=', $dateFrom . ' 00:00:00');
            }
            if ($dateTo !== '') {
                $builder->where('sm.created_at <=', $dateTo . ' 23:59:59');
            }
        };

        $countBuilder = $db->table('stok_mutasi sm');
        $applyFilters($countBuilder);
        $total = $countBuilder->countAllResults();

        $listBuilder = $db->table('stok_mutasi sm')
            ->select('sm.*, p.kode_produk, p.nama_produk, u.nama AS user_nama')
            ->join('produk p', 'p.id = sm.produk_id', 'left')
            ->join('users u', 'u.id = sm.user_id', 'left');
        $applyFilters($listBuilder);

        $rows = $listBuilder
            ->orderBy('sm.id', 'DESC')
            ->limit($paging['per_page'], $paging['offset'])
            ->get()
            ->getResultArray();

        $data = array_map(static fn (array $row): array => [
            'id'             => (int) $row['id'],
            'produk_id'      => (int) $row['produk_id'],
            'kode_produk'    => (string) ($row['kode_produk'] ?? ''),
            'nama_produk'    => (string) ($row['nama_produk'] ?? ''),
            'user_id'        => (int) $row['user_id'],
            'user_nama'      => (string) ($row['user_nama'] ?? ''),
            'tipe'           => (string) $row['tipe'],
            'qty_perubahan'  => (int) $row['qty_perubahan'],
            'stok_sebelum'   => (int) $row['stok_sebelum'],
            'stok_sesudah'   => (int) $row['stok_sesudah'],
            'referensi_kode' => (string) ($row['referensi_kode'] ?? ''),
            'keterangan'     => (string) ($row['keterangan'] ?? ''),
            'created_at'     => (string) ($row['created_at'] ?? ''),
        ], $rows);

        return $this->respondSuccess(
            $data,
            'Daftar mutasi stok berhasil diambil.',
            200,
            $this->buildPaginationMeta($paging['page'], $paging['per_page'], $total)
        );
    }

    public function create(): ResponseInterface
    {
        try {
            $payload = $this->getJsonBody();
            $service = new StokService();
            $result  = $service->catatMutasi($this->currentUser(), $payload);
        } catch (ApiException $e) {
            return $this->respondFromApiException($e);
        }

        $this->setLogSummary(
            "Mutasi stok {$result['tipe']} ({$result['qty_perubahan']}) untuk {$result['kode_produk']} -> stok={$result['stok_sesudah']}"
        );

        return $this->respondSuccess($result, 'Mutasi stok berhasil dicatat.', 201);
    }
}
