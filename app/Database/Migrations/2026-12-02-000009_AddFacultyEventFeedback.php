<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

final class AddFacultyEventFeedback extends Migration
{
    public function up(): void
    {
        $this->forge->addColumn('event_feedback', [
            'submitted_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'author_role' => ['type' => 'VARCHAR', 'constraint' => 12, 'default' => 'student'],
        ]);
        $this->forge->addForeignKey('submitted_by', 'users', 'id', 'CASCADE', 'SET NULL', 'event_feedback_author_fk');
        $this->forge->processIndexes('event_feedback');
    }

    public function down(): void
    {
        $this->forge->dropForeignKey('event_feedback', 'event_feedback_author_fk');
        $this->forge->dropColumn('event_feedback', ['submitted_by', 'author_role']);
    }
}
