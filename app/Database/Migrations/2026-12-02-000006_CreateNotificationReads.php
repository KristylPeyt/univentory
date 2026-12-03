<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

final class CreateNotificationReads extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'user_id' => ['type' => 'INT', 'unsigned' => true],
            'notification_key' => ['type' => 'CHAR', 'constraint' => 64],
        ]);
        $this->forge->addPrimaryKey(['user_id', 'notification_key']);
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('notification_reads');
    }

    public function down(): void
    {
        $this->forge->dropTable('notification_reads');
    }
}
