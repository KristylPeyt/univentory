<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

final class AddEventRequestPoster extends Migration
{
    public function up(): void
    {
        $this->forge->addColumn('venue_requests', [
            'poster_data' => ['type' => 'MEDIUMTEXT', 'null' => true],
        ]);
    }

    public function down(): void
    {
        $this->forge->dropColumn('venue_requests', 'poster_data');
    }
}
