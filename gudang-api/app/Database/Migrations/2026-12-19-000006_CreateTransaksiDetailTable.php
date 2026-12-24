<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateTransaksiDetailTable extends Migration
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
            'transaksi_id' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
            ],
            'produk_id' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
            ],
            'nama_produk_snapshot' => [
                'type'       => 'VARCHAR',
                'constraint' => 200,
            ],
            'harga_satuan' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
            ],
            'qty' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
            ],
            'subtotal' => [
                'type'       => 'BIGINT',
                'constraint' => 20,
                'unsigned'   => true,
            ],
        ]);

        $this->forge->addPrimaryKey('id');
        $this->forge->addKey('transaksi_id', false, false, 'idx_trx_detail_transaksi_id');
        $this->forge->addKey('produk_id', false, false, 'idx_trx_detail_produk_id');
        $isMysql = strtolower($this->db->DBDriver) === 'mysqli';
        $this->forge->addForeignKey('transaksi_id', 'transaksi_header', 'id', 'CASCADE', 'CASCADE', $isMysql ? 'fk_trx_detail_header' : '');
        $this->forge->addForeignKey('produk_id', 'produk', 'id', 'CASCADE', 'RESTRICT', $isMysql ? 'fk_trx_detail_produk' : '');

        $attributes = $isMysql
            ? ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_general_ci']
            : [];

        $this->forge->createTable('transaksi_detail', true, $attributes);
    }

    public function down(): void
    {
        $this->forge->dropTable('transaksi_detail', true);
    }
}
