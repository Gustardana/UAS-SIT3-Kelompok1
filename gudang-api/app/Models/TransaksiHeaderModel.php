<?php

namespace App\Models;

use CodeIgniter\Model;

class TransaksiHeaderModel extends Model
{
    protected $table            = 'transaksi_header';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'kode_transaksi',
        'user_id',
        'idempotency_key',
        'total_item',
        'total_harga',
        'bayar',
        'kembalian',
        'metode_bayar',
        'status',
        'tanggal',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
}
