<?php

namespace App\Models;

use CodeIgniter\Model;

class IntegrationLogModel extends Model
{
    protected $table            = 'integration_logs';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'request_id',
        'direction',
        'endpoint',
        'method',
        'http_status',
        'duration_ms',
        'summary',
        'created_at',
    ];

    protected $useTimestamps = false;
}
