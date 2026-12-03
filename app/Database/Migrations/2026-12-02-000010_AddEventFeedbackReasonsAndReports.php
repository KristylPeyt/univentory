<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

final class AddEventFeedbackReasonsAndReports extends Migration
{
    public function up(): void
    {
        $this->forge->addColumn('event_feedback', [
            'reason' => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
        ]);
        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'event_id' => ['type' => 'INT', 'unsigned' => true],
            'submitted_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'author_role' => ['type' => 'VARCHAR', 'constraint' => 12],
            'reason' => ['type' => 'VARCHAR', 'constraint' => 80],
            'message' => ['type' => 'TEXT'],
            'submitted_at' => ['type' => 'DATETIME'],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addKey(['event_id', 'submitted_at']);
        $this->forge->addForeignKey('event_id', 'events', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('submitted_by', 'users', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('event_reports');
    }

    public function down(): void
    {
        $this->forge->dropTable('event_reports');
        $this->forge->dropColumn('event_feedback', 'reason');
    }
}
