<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

final class ExpandEventPostPhotos extends Migration
{
    public function up(): void
    {
        $this->forge->addColumn('event_posts', ['photo_data' => ['type' => 'MEDIUMTEXT', 'null' => true]]);
    }

    public function down(): void
    {
        $this->forge->dropColumn('event_posts', 'photo_data');
    }
}
