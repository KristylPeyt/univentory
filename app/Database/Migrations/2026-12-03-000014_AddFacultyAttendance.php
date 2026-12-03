<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

final class AddFacultyAttendance extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'event_id' => ['type' => 'INT', 'unsigned' => true],
            'faculty_id' => ['type' => 'INT', 'unsigned' => true],
            'checked_in_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'checked_in_at' => ['type' => 'DATETIME'],
        ]);
        $this->forge->addPrimaryKey(['event_id', 'faculty_id']);
        $this->forge->addKey(['faculty_id', 'checked_in_at']);
        $this->forge->addForeignKey('event_id', 'events', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('faculty_id', 'users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('checked_in_by', 'users', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('faculty_event_attendance');
    }

    public function down(): void
    {
        $this->forge->dropTable('faculty_event_attendance');
    }
}
