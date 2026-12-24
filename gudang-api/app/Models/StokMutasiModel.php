<?php

namespace App\Models;

use CodeIgniter\Model;

class StokMutasiModel extends Model
{
    protected $table            = 'stok_mutasi';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'produk_id',
        'user_id',
        'tipe',
        'qty_perubahan',
        'stok_sebelum',
        'stok_sesudah',
        'referensi_kode',
        'keterangan',
        'created_at',
    ];

    protected $useTimestamps = false;
}
