<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

final class AddEventFeedbackAnswers extends Migration
{
    public function up()
    {
        $this->forge->addColumn('event_feedback', [
            'answers' => ['type' => 'TEXT', 'null' => true],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('event_feedback', 'answers');
    }
}
