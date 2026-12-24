<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateIntegrationLogsTable extends Migration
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
            'request_id' => [
                'type'       => 'VARCHAR',
                'constraint' => 64,
            ],
            'direction' => [
                'type'       => 'ENUM',
                'constraint' => ['INBOUND_API', 'OUTBOUND_WEBHOOK'],
            ],
            'endpoint' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
            ],
            'method' => [
                'type'       => 'VARCHAR',
                'constraint' => 10,
            ],
            'http_status' => [
                'type'       => 'INT',
                'constraint' => 11,
            ],
            'duration_ms' => [
                'type'       => 'INT',
                'constraint' => 11,
                'default'    => 0,
            ],
            'summary' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);

        $this->forge->addPrimaryKey('id');
        $this->forge->addKey(['direction', 'created_at'], false, false, 'idx_integration_logs_dir_created');
        $this->forge->addKey('request_id', false, false, 'idx_integration_logs_request_id');
        $this->forge->addKey('http_status', false, false, 'idx_integration_logs_status');

        $attributes = strtolower($this->db->DBDriver) === 'mysqli'
            ? ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_general_ci']
            : [];

        $this->forge->createTable('integration_logs', true, $attributes);
    }

    public function down(): void
    {
        $this->forge->dropTable('integration_logs', true);
    }
}
