<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateProdukTable extends Migration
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
            'kategori_id' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
            ],
            'kode_produk' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
            ],
            'nama_produk' => [
                'type'       => 'VARCHAR',
                'constraint' => 200,
            ],
            'harga_beli' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
                'default'    => 0,
            ],
            'harga_jual' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
                'default'    => 0,
            ],
            'stok' => [
                'type'       => 'INT',
                'constraint' => 11,
                'default'    => 0,
            ],
            'min_stok' => [
                'type'       => 'INT',
                'constraint' => 11,
                'default'    => 5,
            ],
            'is_active' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 1,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'deleted_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);

        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey('kode_produk', 'uq_produk_kode');
        $this->forge->addKey('kategori_id', false, false, 'idx_produk_kategori_id');
        $this->forge->addKey('nama_produk', false, false, 'idx_produk_nama');
        $this->forge->addKey(['stok', 'min_stok'], false, false, 'idx_produk_low_stock');
        $this->forge->addKey('deleted_at', false, false, 'idx_produk_deleted_at');
        $isMysql = strtolower($this->db->DBDriver) === 'mysqli';
        $this->forge->addForeignKey('kategori_id', 'kategori', 'id', 'CASCADE', 'RESTRICT', $isMysql ? 'fk_produk_kategori' : '');

        $attributes = $isMysql
            ? ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_general_ci']
            : [];

        $this->forge->createTable('produk', true, $attributes);
    }

    public function down(): void
    {
        $this->forge->dropTable('produk', true);
    }
}
