<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

final class AddEventPaymentQr extends Migration
{
    public function up(): void
    {
        $this->forge->addColumn('venue_requests', [
            'payment_qr_method' => ['type' => 'VARCHAR', 'constraint' => 12, 'null' => true],
            'payment_qr_data' => ['type' => 'MEDIUMTEXT', 'null' => true],
        ]);
    }

    public function down(): void
    {
        $this->forge->dropColumn('venue_requests', ['payment_qr_method', 'payment_qr_data']);
    }
}
