<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

final class AddPublicationAudience extends Migration
{
    public function up(): void
    {
        foreach (['announcements', 'venue_requests'] as $table) {
            $this->forge->addColumn($table, [
                'audience' => ['type' => 'VARCHAR', 'constraint' => 12, 'default' => 'all'],
                'audience_department' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            ]);
        }
    }

    public function down(): void
    {
        foreach (['announcements', 'venue_requests'] as $table) {
            $this->forge->dropColumn($table, ['audience', 'audience_department']);
        }
    }
}
