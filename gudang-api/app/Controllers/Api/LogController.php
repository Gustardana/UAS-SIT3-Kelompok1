<?php

namespace App\Controllers\Api;

use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;

class LogController extends BaseApiController
{
    public function integration(): ResponseInterface
    {
        $direction  = strtoupper(trim((string) ($this->request->getGet('direction') ?? '')));
        $httpStatus = $this->request->getGet('http_status');
        $limitRaw   = $this->request->getGet('limit');
        $limit      = ($limitRaw !== null && $limitRaw !== '' && filter_var($limitRaw, FILTER_VALIDATE_INT) !== false)
            ? max(1, min(50, (int) $limitRaw))
            : 50;

        $db      = Database::connect();
        $builder = $db->table('integration_logs');

        if ($direction !== '' && in_array($direction, ['INBOUND_API', 'OUTBOUND_WEBHOOK'], true)) {
            $builder->where('direction', $direction);
        }
        if ($httpStatus !== null && $httpStatus !== '' && filter_var($httpStatus, FILTER_VALIDATE_INT) !== false) {
            $builder->where('http_status', (int) $httpStatus);
        }

        $rows = $builder
            ->orderBy('id', 'DESC')
            ->limit($limit)
            ->get()
            ->getResultArray();

        $data = array_map(static fn (array $row): array => [
            'id'          => (int) $row['id'],
            'request_id'  => (string) $row['request_id'],
            'direction'   => (string) $row['direction'],
            'endpoint'    => (string) $row['endpoint'],
            'method'      => (string) $row['method'],
            'http_status' => (int) $row['http_status'],
            'duration_ms' => (int) $row['duration_ms'],
            'summary'     => (string) ($row['summary'] ?? ''),
            'created_at'  => (string) ($row['created_at'] ?? ''),
        ], $rows);

        return $this->respondSuccess($data, 'Log integrasi berhasil diambil.', 200, [
            'limit'    => $limit,
            'returned' => count($data),
        ]);
    }
}
