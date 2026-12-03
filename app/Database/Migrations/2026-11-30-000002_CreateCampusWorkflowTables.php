<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

final class CreateCampusWorkflowTables extends Migration
{
    public function up(): void
    {
        $this->table('users', [
            'email' => $this->text(254),
            'password_hash' => $this->text(255),
            'full_name' => $this->text(120),
            'role' => $this->text(16),
            'created_at' => $this->dateTime(),
        ], unique: [['email']], indexes: [['role']]);

        $this->table('student_profiles', [
            'user_id' => $this->id(),
            'student_number' => $this->text(60),
            'department' => $this->text(120),
        ], unique: [['user_id'], ['student_number']], references: [
            'user_id' => ['users', 'CASCADE'],
        ]);

        $this->table('faculty_profiles', [
            'user_id' => $this->id(),
            'staff_number' => $this->text(60),
            'department' => $this->text(120),
        ], unique: [['user_id'], ['staff_number']], references: [
            'user_id' => ['users', 'CASCADE'],
        ]);

        $this->table('venue_requests', [
            'requester_id' => $this->id(),
            'event_id' => $this->id(true),
            'reviewer_id' => $this->id(true),
            'request_type' => $this->text(16),
            'title' => $this->text(200),
            'venue' => $this->text(200),
            'department' => $this->text(120),
            'purpose' => $this->text(300),
            'description' => ['type' => 'TEXT'],
            'equipment' => ['type' => 'TEXT', 'null' => true],
            'expected_attendance' => ['type' => 'INT', 'unsigned' => true],
            'starts_at' => $this->dateTime(),
            'ends_at' => $this->dateTime(),
            'fee' => $this->fee(),
            'payment_deadline' => ['type' => 'DATE', 'null' => true],
            'status' => $this->text(16) + ['default' => 'pending'],
            'review_note' => ['type' => 'TEXT', 'null' => true],
            'reviewed_at' => $this->dateTime(true),
            'created_at' => $this->dateTime(),
            'updated_at' => $this->dateTime(true),
        ], unique: [['event_id']], indexes: [['status', 'starts_at'], ['venue', 'starts_at'], ['requester_id', 'status']], references: [
            'requester_id' => ['users', 'RESTRICT'],
            'event_id' => ['events', 'SET NULL'],
            'reviewer_id' => ['users', 'SET NULL'],
        ]);

        $this->table('event_posts', [
            'event_id' => $this->id(),
            'author_id' => $this->id(),
            'title' => $this->text(200),
            'body' => ['type' => 'TEXT'],
            'photo_path' => $this->text(2048, true),
            'status' => $this->text(16) + ['default' => 'draft'],
            'published_at' => $this->dateTime(true),
            'created_at' => $this->dateTime(),
            'updated_at' => $this->dateTime(true),
        ], indexes: [['status', 'published_at'], ['event_id', 'status']], references: [
            'event_id' => ['events', 'RESTRICT'],
            'author_id' => ['users', 'RESTRICT'],
        ]);

        $this->table('post_reports', [
            'post_id' => $this->id(),
            'reporter_id' => $this->id(true),
            'resolver_id' => $this->id(true),
            'reason' => ['type' => 'TEXT'],
            'status' => $this->text(16) + ['default' => 'open'],
            'created_at' => $this->dateTime(),
            'resolved_at' => $this->dateTime(true),
        ], indexes: [['status', 'created_at']], references: [
            'post_id' => ['event_posts', 'RESTRICT'],
            'reporter_id' => ['users', 'SET NULL'],
            'resolver_id' => ['users', 'SET NULL'],
        ]);

        $this->table('event_registrations', [
            'event_id' => $this->id(),
            'student_id' => $this->id(),
            'pass_token_hash' => ['type' => 'CHAR', 'constraint' => 64, 'null' => true],
            'fee_due' => $this->fee(),
            'payment_status' => $this->text(16) + ['default' => 'free'],
            'receipt_path' => $this->text(1024, true),
            'payment_reviewer_id' => $this->id(true),
            'payment_reviewed_at' => $this->dateTime(true),
            'registered_at' => $this->dateTime(),
        ], unique: [['event_id', 'student_id'], ['pass_token_hash']], indexes: [['event_id', 'payment_status']], references: [
            'event_id' => ['events', 'RESTRICT'],
            'student_id' => ['student_profiles', 'RESTRICT'],
            'payment_reviewer_id' => ['users', 'SET NULL'],
        ]);

        $this->table('event_attendance', [
            'event_id' => $this->id(),
            'student_id' => $this->id(),
            'checked_in_by' => $this->id(true),
            'check_in_method' => $this->text(16),
            'checked_in_at' => $this->dateTime(),
        ], unique: [['event_id', 'student_id']], references: [
            'event_id' => ['events', 'RESTRICT'],
            'student_id' => ['student_profiles', 'RESTRICT'],
            'checked_in_by' => ['users', 'SET NULL'],
        ]);

        $this->table('event_feedback', [
            'event_id' => $this->id(),
            'student_id' => $this->id(true),
            'rating' => ['type' => 'TINYINT', 'unsigned' => true],
            'message' => ['type' => 'TEXT'],
            'submitted_at' => $this->dateTime(),
        ], indexes: [['event_id', 'submitted_at']], references: [
            'event_id' => ['events', 'RESTRICT'],
            'student_id' => ['student_profiles', 'SET NULL'],
        ]);

        $this->table('reminder_preferences', [
            'user_id' => $this->id(),
            'days_before' => ['type' => 'TINYINT', 'unsigned' => true],
        ], unique: [['user_id', 'days_before']], references: [
            'user_id' => ['users', 'CASCADE'],
        ]);
    }

    public function down(): void
    {
        foreach ([
            'reminder_preferences', 'event_feedback', 'event_attendance', 'event_registrations',
            'post_reports', 'event_posts', 'venue_requests', 'faculty_profiles', 'student_profiles', 'users',
        ] as $table) {
            $this->forge->dropTable($table, true);
        }
    }

    private function table(
        string $name,
        array $fields,
        array $unique = [],
        array $indexes = [],
        array $references = [],
    ): void {
        $this->forge->addField(['id' => $this->id() + ['auto_increment' => true]] + $fields);
        $this->forge->addPrimaryKey('id');
        foreach ($unique as $columns) {
            $this->forge->addUniqueKey($columns);
        }
        foreach ($indexes as $columns) {
            $this->forge->addKey($columns);
        }
        foreach ($references as $column => [$parent, $onDelete]) {
            $this->forge->addForeignKey($column, $parent, 'id', 'RESTRICT', $onDelete);
        }
        $this->forge->createTable($name, true, ['ENGINE' => 'InnoDB']);
    }

    private function id(bool $nullable = false): array
    {
        return ['type' => 'INT', 'unsigned' => true, 'null' => $nullable];
    }

    private function text(int $length, bool $nullable = false): array
    {
        return ['type' => 'VARCHAR', 'constraint' => $length, 'null' => $nullable];
    }

    private function dateTime(bool $nullable = false): array
    {
        return ['type' => 'DATETIME', 'null' => $nullable];
    }

    private function fee(): array
    {
        return ['type' => 'DECIMAL', 'constraint' => '10,2', 'default' => 0];
    }
}
