<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateTransaksiHeaderTable extends Migration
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
            'kode_transaksi' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
            ],
            'user_id' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
            ],
            'idempotency_key' => [
                'type'       => 'VARCHAR',
                'constraint' => 64,
            ],
            'total_item' => [
                'type'       => 'INT',
                'constraint' => 11,
            ],
            'total_harga' => [
                'type'       => 'BIGINT',
                'constraint' => 20,
                'unsigned'   => true,
            ],
            'bayar' => [
                'type'       => 'BIGINT',
                'constraint' => 20,
                'unsigned'   => true,
            ],
            'kembalian' => [
                'type'       => 'BIGINT',
                'constraint' => 20,
                'unsigned'   => true,
                'default'    => 0,
            ],
            'metode_bayar' => [
                'type'       => 'ENUM',
                'constraint' => ['TUNAI', 'QRIS', 'TRANSFER'],
                'default'    => 'TUNAI',
            ],
            'status' => [
                'type'       => 'ENUM',
                'constraint' => ['PAID', 'VOID'],
                'default'    => 'PAID',
            ],
            'tanggal' => [
                'type' => 'DATETIME',
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);

        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey('kode_transaksi', 'uq_transaksi_kode');
        $this->forge->addUniqueKey('idempotency_key', 'uq_transaksi_idempotency_key');
        $this->forge->addKey('user_id', false, false, 'idx_transaksi_user_id');
        $this->forge->addKey(['tanggal', 'status'], false, false, 'idx_transaksi_tanggal_status');
        $isMysql = strtolower($this->db->DBDriver) === 'mysqli';
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'RESTRICT', $isMysql ? 'fk_transaksi_header_user' : '');

        $attributes = $isMysql
            ? ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_general_ci']
            : [];

        $this->forge->createTable('transaksi_header', true, $attributes);
    }

    public function down(): void
    {
        $this->forge->dropTable('transaksi_header', true);
    }
}
