<?php

namespace App\Controllers\Api;

use App\Exceptions\ApiException;
use App\Services\TransaksiService;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;

class TransaksiController extends BaseApiController
{
    public function index(): ResponseInterface
    {
        try {
            $paging = $this->parsePagination(10, 100);
        } catch (ApiException $e) {
            return $this->respondFromApiException($e);
        }

        $dateFrom = trim((string) ($this->request->getGet('date_from') ?? ''));
        $dateTo   = trim((string) ($this->request->getGet('date_to') ?? ''));
        $status   = strtoupper(trim((string) ($this->request->getGet('status') ?? '')));
        $search   = trim((string) ($this->request->getGet('search') ?? ''));

        $db = Database::connect();

        $applyFilters = static function ($builder) use ($dateFrom, $dateTo, $status, $search): void {
            if ($dateFrom !== '') {
                $builder->where('th.tanggal >=', $dateFrom . ' 00:00:00');
            }
            if ($dateTo !== '') {
                $builder->where('th.tanggal <=', $dateTo . ' 23:59:59');
            }
            if ($status !== '' && in_array($status, ['PAID', 'VOID'], true)) {
                $builder->where('th.status', $status);
            }
            if ($search !== '') {
                $builder->like('th.kode_transaksi', $search);
            }
        };

        $countBuilder = $db->table('transaksi_header th');
        $applyFilters($countBuilder);
        $total = $countBuilder->countAllResults();

        $listBuilder = $db->table('transaksi_header th')
            ->select('th.*, u.nama AS kasir_nama')
            ->join('users u', 'u.id = th.user_id', 'left');
        $applyFilters($listBuilder);

        $rows = $listBuilder
            ->orderBy('th.id', 'DESC')
            ->limit($paging['per_page'], $paging['offset'])
            ->get()
            ->getResultArray();

        $data = array_map(static fn (array $row): array => [
            'id'             => (int) $row['id'],
            'kode_transaksi' => (string) $row['kode_transaksi'],
            'user_id'        => (int) $row['user_id'],
            'kasir_nama'     => (string) ($row['kasir_nama'] ?? ''),
            'total_item'     => (int) $row['total_item'],
            'total_harga'    => (int) $row['total_harga'],
            'bayar'          => (int) $row['bayar'],
            'kembalian'      => (int) $row['kembalian'],
            'metode_bayar'   => (string) $row['metode_bayar'],
            'status'         => (string) $row['status'],
            'tanggal'        => (string) $row['tanggal'],
        ], $rows);

        return $this->respondSuccess(
            $data,
            'Riwayat transaksi berhasil diambil.',
            200,
            $this->buildPaginationMeta($paging['page'], $paging['per_page'], $total)
        );
    }

    public function show($id = null): ResponseInterface
    {
        try {
            $service = new TransaksiService();
            $detail  = $service->getTransaksiDetailById((int) $id);
        } catch (ApiException $e) {
            return $this->respondFromApiException($e);
        }

        return $this->respondSuccess($detail, 'Detail transaksi berhasil diambil.', 200);
    }

    public function checkout(): ResponseInterface
    {
        $idempotencyKey = $this->request->getHeaderLine('Idempotency-Key');
        if ($idempotencyKey === '' && isset($_SERVER['HTTP_IDEMPOTENCY_KEY'])) {
            $idempotencyKey = (string) $_SERVER['HTTP_IDEMPOTENCY_KEY'];
        }

        try {
            $payload = $this->getJsonBody();
            $service = new TransaksiService();
            $user    = $this->currentUser();
            $result  = $service->checkout($user, $payload, $idempotencyKey);
        } catch (ApiException $e) {
            return $this->respondFromApiException($e);
        }

        $trx = $result['transaksi'];
        if ($result['replayed']) {
            $this->setLogSummary("Idempotent replay {$trx['kode_transaksi']} oleh {$user['email']}");

            return $this->respondSuccess($trx, 'Idempotent replay', 200, ['idempotent_replay' => true]);
        }

        $this->setLogSummary(
            "Checkout {$trx['kode_transaksi']} ({$trx['total_item']} item, Rp "
            . number_format((int) $trx['total_harga'], 0, ',', '.')
            . ") oleh {$user['email']}"
        );

        return $this->respondSuccess($trx, 'Transaksi checkout berhasil diproses.', 201);
    }

    public function void($id = null): ResponseInterface
    {
        try {
            $payload = $this->getJsonBody(true);
            $alasan  = isset($payload['alasan']) ? (string) $payload['alasan'] : null;
            $service = new TransaksiService();
            $user    = $this->currentUser();
            $result  = $service->void($user, (int) $id, $alasan);
        } catch (ApiException $e) {
            return $this->respondFromApiException($e);
        }

        $this->setLogSummary("Void {$result['kode_transaksi']} oleh {$user['email']}");

        return $this->respondSuccess($result, 'Transaksi berhasil dibatalkan (VOID) dan stok telah dikembalikan.', 200);
    }
}
