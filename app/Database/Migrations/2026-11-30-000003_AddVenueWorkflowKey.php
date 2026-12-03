<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

final class AddVenueWorkflowKey extends Migration
{
    public function up(): void
    {
        if (! $this->db->fieldExists('workflow_key', 'venue_requests')) {
            $this->forge->addColumn('venue_requests', [
                'workflow_key' => ['type' => 'CHAR', 'constraint' => 32, 'null' => true],
            ]);
        }
        if (! isset($this->db->getIndexData('venue_requests')['venue_requests_workflow_key_unique'])) {
            $this->forge->addUniqueKey('workflow_key', 'venue_requests_workflow_key_unique');
            $this->forge->processIndexes('venue_requests');
        }
    }

    public function down(): void
    {
        $this->forge->dropKey('venue_requests', 'venue_requests_workflow_key_unique');
        $this->forge->dropColumn('venue_requests', 'workflow_key');
    }
}
