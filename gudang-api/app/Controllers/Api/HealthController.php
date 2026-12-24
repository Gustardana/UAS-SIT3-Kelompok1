<?php

namespace App\Controllers\Api;

use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;
use Throwable;

class HealthController extends BaseApiController
{
    public function index(): ResponseInterface
    {
        try {
            $db = Database::connect();
            $db->query('SELECT 1');

            return $this->respondSuccess([
                'service'   => 'gudang-api',
                'version'   => '1.0.0',
                'database'  => 'connected',
                'timestamp' => date('Y-m-d H:i:s'),
            ], 'Server gudang-api beroperasi normal.', 200);
        } catch (Throwable $e) {
            log_message('error', 'HealthController DB check failed: ' . $e->getMessage());

            return $this->respondError(
                'Koneksi database db_gudang bermasalah.',
                500,
                null,
                [
                    'service'  => 'gudang-api',
                    'database' => 'disconnected',
                ]
            );
        }
    }

    public function preflight(): ResponseInterface
    {
        return $this->response->setStatusCode(204);
    }
}
