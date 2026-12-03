<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

final class AddReceiptReviewDetails extends Migration
{
    public function up(): void
    {
        $this->forge->addColumn('event_registrations', [
            'receipt_submitted_at' => ['type' => 'DATETIME', 'null' => true],
            'payment_rejection_reason' => ['type' => 'VARCHAR', 'constraint' => 1000, 'null' => true],
        ]);
    }

    public function down(): void
    {
        $this->forge->dropColumn('event_registrations', ['receipt_submitted_at', 'payment_rejection_reason']);
    }
}
