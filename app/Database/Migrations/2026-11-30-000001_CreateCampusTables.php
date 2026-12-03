<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

final class CreateCampusTables extends Migration
{
    public function up()
    {
        $this->createTable('events', [
            'title' => ['type' => 'VARCHAR', 'constraint' => 200],
            'description' => ['type' => 'TEXT'],
            'category' => ['type' => 'VARCHAR', 'constraint' => 100, 'default' => ''],
            'venue' => ['type' => 'VARCHAR', 'constraint' => 200, 'default' => ''],
            'starts_at' => ['type' => 'DATETIME'],
            'ends_at' => ['type' => 'DATETIME', 'null' => true],
            'fee' => ['type' => 'DECIMAL', 'constraint' => '10,2', 'default' => 0],
            'image_url' => ['type' => 'VARCHAR', 'constraint' => 2048, 'default' => ''],
            'featured' => ['type' => 'BOOLEAN', 'default' => false],
            'status' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'pending'],
        ], ['status', 'starts_at']);

        $this->createTable('announcements', [
            'title' => ['type' => 'VARCHAR', 'constraint' => 200],
            'body' => ['type' => 'TEXT'],
            'published_at' => ['type' => 'DATETIME', 'null' => true],
        ], ['published_at']);
    }

    public function down()
    {
        $this->forge->dropTable('announcements', true);
        $this->forge->dropTable('events', true);
    }

    private function createTable(string $table, array $fields, array $index): void
    {
        $this->forge->addField(['id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true]] + $fields);
        $this->forge->addPrimaryKey('id');
        $this->forge->addKey($index);
        $this->forge->createTable($table, true);
    }
}
