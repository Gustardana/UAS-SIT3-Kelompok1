<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateStokMutasiTable extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 10,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'produk_id' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
            ],
            'user_id' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
            ],
            'tipe' => [
                'type'       => 'ENUM',
                'constraint' => ['IN', 'OUT', 'ADJUSTMENT', 'VOID_RETURN'],
            ],
            'qty_perubahan' => [
                'type'       => 'INT',
                'constraint' => 11,
            ],
            'stok_sebelum' => [
                'type'       => 'INT',
                'constraint' => 11,
            ],
            'stok_sesudah' => [
                'type'       => 'INT',
                'constraint' => 11,
            ],
            'referensi_kode' => [
                'type'       => 'VARCHAR',
                'constraint' => 64,
                'null'       => true,
            ],
            'keterangan' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);

        $this->forge->addPrimaryKey('id');
        $this->forge->addKey(['produk_id', 'created_at'], false, false, 'idx_stok_mutasi_produk_created');
        $this->forge->addKey('user_id', false, false, 'idx_stok_mutasi_user_id');
        $this->forge->addKey('tipe', false, false, 'idx_stok_mutasi_tipe');
        $this->forge->addKey('referensi_kode', false, false, 'idx_stok_mutasi_ref');
        $isMysql = strtolower($this->db->DBDriver) === 'mysqli';
        $this->forge->addForeignKey('produk_id', 'produk', 'id', 'CASCADE', 'RESTRICT', $isMysql ? 'fk_stok_mutasi_produk' : '');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'RESTRICT', $isMysql ? 'fk_stok_mutasi_user' : '');

        $attributes = $isMysql
            ? ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_general_ci']
            : [];

        $this->forge->createTable('stok_mutasi', true, $attributes);
    }

    public function down(): void
    {
        $this->forge->dropTable('stok_mutasi', true);
    }
}
