<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateUserTokensTable extends Migration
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
            'user_id' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
            ],
            'auth_key' => [
                'type'       => 'VARCHAR',
                'constraint' => 128,
            ],
            'device_info' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'expired_at' => [
                'type' => 'DATETIME',
            ],
            'revoked_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);

        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey('auth_key', 'uq_user_tokens_auth_key');
        $this->forge->addKey('user_id', false, false, 'idx_user_tokens_user_id');
        $this->forge->addKey(['auth_key', 'revoked_at', 'expired_at'], false, false, 'idx_user_tokens_lookup');
        $isMysql = strtolower($this->db->DBDriver) === 'mysqli';
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'CASCADE', $isMysql ? 'fk_user_tokens_user' : '');

        $attributes = $isMysql
            ? ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_general_ci']
            : [];

        $this->forge->createTable('user_tokens', true, $attributes);
    }

    public function down(): void
    {
        $this->forge->dropTable('user_tokens', true);
    }
}
