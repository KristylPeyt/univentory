<?php

namespace App\Controllers;

use App\Models\EventAnalytics;
use CodeIgniter\HTTP\ResponseInterface;

final class Analytics extends BaseController
{
    protected $helpers = ['url'];

    public function snapshot(string $role): ResponseInterface
    {
        $report = (new EventAnalytics())->report(session()->get('campus_account'), $this->request->getGet('event'));
        $events = array_values(array_map(static fn ($event) => [
            'id' => (int) $event['id'],
            'label' => $event['title'] . ' · ' . date('M j, Y', strtotime($event['starts_at'])),
        ], $report['events']));
        return $this->response->setHeader('Cache-Control', 'private, no-store')->setJSON([
            'events' => $events,
            'html' => view('campus/components/analytics-results', compact('report', 'role'), ['saveData' => false]),
            'updated' => date('g:i:s A'),
        ]);
    }
}
