<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

final class AddProgramLabels extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'program_type' => ['type' => 'VARCHAR', 'constraint' => 16],
            'name' => ['type' => 'VARCHAR', 'constraint' => 100],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey(['program_type', 'name']);
        $this->forge->createTable('program_labels', true, ['ENGINE' => 'InnoDB']);

        if (! $this->db->fieldExists('label_id', 'venue_requests')) {
            $this->forge->addColumn('venue_requests', ['label_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true]]);
        }
        $foreign = $this->db->getForeignKeyData('venue_requests');
        if (! isset($foreign['venue_requests_label_fk'])) {
            $this->forge->addForeignKey('label_id', 'program_labels', 'id', 'RESTRICT', 'SET NULL', 'venue_requests_label_fk');
            $this->forge->processIndexes('venue_requests');
        }
    }

    public function down(): void
    {
        $this->forge->dropForeignKey('venue_requests', 'venue_requests_label_fk');
        $this->forge->dropColumn('venue_requests', 'label_id');
        $this->forge->dropTable('program_labels', true);
    }
}
