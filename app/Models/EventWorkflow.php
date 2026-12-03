<?php

namespace App\Models;

use CodeIgniter\Database\BaseConnection;
use Config\Database;
use DomainException;
use RuntimeException;
use Throwable;

final class EventWorkflow
{
    private BaseConnection $db;

    public function __construct()
    {
        $this->db = Database::connect();
    }

    public function requests(array $account): array
    {
        $query = $this->db->table('venue_requests')
            ->select('id, workflow_key, event_id, title, venue, department, purpose, description, equipment, expected_attendance, request_type,
                starts_at, ends_at, payment_deadline, payment_qr_method, fee, status, review_note, audience, audience_department')
            ->select('poster_data IS NOT NULL AS has_poster', false)->where('workflow_key IS NOT NULL', null, false);
        if (ProgramLabels::available()) {
            $query->select('label_id');
        }
        if ($account['role'] === 'faculty') {
            $query->where('requester_id', $account['id']);
        }
        $requests = [];
        foreach ($query->orderBy('id')->get()->getResultArray() as $row) {
            $requests[$row['workflow_key']] = [
                'title' => $row['title'], 'venue' => $row['venue'], 'department' => $row['department'],
                'purpose' => $row['purpose'], 'description' => $row['description'], 'equipment' => $row['equipment'] ?? '',
                'headcount' => (string) $row['expected_attendance'], 'request_type' => $row['request_type'],
                'date' => substr($row['starts_at'], 0, 10), 'start' => substr($row['starts_at'], 11, 5),
                'end' => substr($row['ends_at'], 11, 5), 'deadline' => $row['payment_deadline'] ?? '',
                'payment' => (float) $row['fee'] > 0 ? 'paid' : 'free', 'amount' => $row['fee'],
                'status' => $row['status'], 'review_note' => $row['review_note'], 'database_id' => $row['event_id'], 'label_id' => $row['label_id'] ?? null,
                'audience' => $row['audience'], 'audience_department' => $row['audience_department'],
                'has_poster' => (bool) $row['has_poster'],
                'payment_qr_method' => $row['payment_qr_method'],
            ];
        }
        return $requests;
    }

    public function poster(array $account, string $key): ?string
    {
        return $this->requestImage($account, $key, 'poster_data');
    }

    public function paymentQr(array $account, string $key): ?string
    {
        return $this->requestImage($account, $key, 'payment_qr_data');
    }

    private function requestImage(array $account, string $key, string $column): ?string
    {
        $query = $this->db->table('venue_requests')->select($column)->where('workflow_key', $key);
        if ($account['role'] === 'faculty') {
            $query->where('requester_id', $account['id']);
        }
        return $query->get()->getRowArray()[$column] ?? null;
    }

    public function updatePoster(int $facultyId, string $key, ?string $poster): void
    {
        $conditions = ['requester_id' => $facultyId, 'workflow_key' => $key, 'status' => 'approved'];
        $requests = $this->db->table('venue_requests');
        $saved = $requests->where($conditions)->update(['poster_data' => $poster]);
        if (! $saved || ($this->db->affectedRows() === 0 && $requests->where($conditions)->countAllResults() === 0)) {
            throw new DomainException('You can only change the poster for one of your approved requests.');
        }
    }

    public function update(array $account, string $key, string $action, callable $change): string
    {
        $lock = $this->db->query("SELECT GET_LOCK(CONCAT(DATABASE(), ':event-workflow'), 5) AS acquired")->getRowArray();
        if ((int) ($lock['acquired'] ?? 0) !== 1) {
            throw new DomainException('Event updates are busy. Try again.');
        }
        try {
            $this->db->transException(true)->transBegin();
            $requests = $this->requests($account);
            [$message, $request] = $change($requests);
            $query = $this->db->table('venue_requests')->select('id, request_type, event_id, requester_id, review_note, audience, audience_department');
            if (ProgramLabels::available()) {
                $query->select('label_id');
            }
            $existing = $query->where('workflow_key', $key)->get()->getRowArray();
            $this->persist($account, $key, $action, $request, $existing);
            if (! $this->db->transStatus() || ! $this->db->transCommit()) {
                throw new RuntimeException('The event transaction failed.');
            }
            return $message;
        } catch (Throwable $error) {
            $this->db->transRollback();
            throw $error;
        } finally {
            $this->db->query("SELECT RELEASE_LOCK(CONCAT(DATABASE(), ':event-workflow'))");
        }
    }

    private function persist(array $account, string $key, string $action, array $request, ?array $existing): void
    {
        $start = $request['date'] . ' ' . $request['start'] . ':00';
        $end = $request['date'] . ' ' . $request['end'] . ':00';
        $eventId = $existing['event_id'] ?? null;
        $retainedLabel = ($existing['request_type'] ?? null) === $request['request_type'] ? ($existing['label_id'] ?? null) : null;
        $labelId = array_key_exists('label_id', $request) ? $request['label_id'] : $retainedLabel;
        if ($labelId !== null) {
            if (! ProgramLabels::available()) {
                throw new DomainException('Program labels are awaiting the database update.');
            }
            $label = $this->db->table('program_labels')->where('id', $labelId)->get()->getRowArray();
            if (($label['program_type'] ?? null) !== $request['request_type']) {
                throw new DomainException('Choose a label that matches the request type.');
            }
        }
        $event = [
            'title' => $request['title'], 'description' => $request['description'], 'venue' => $request['venue'],
            'starts_at' => $start, 'ends_at' => $end, 'fee' => $request['amount'], 'status' => $request['status'],
        ];
        if ($request['status'] === 'approved') {
            $overlap = $this->db->table('events')->where('status', 'approved')
                ->where('venue', trim($request['venue']))->where('starts_at <', $end)->where('ends_at >', $start);
            if ($eventId !== null) {
                $overlap->where('id !=', $eventId);
            }
            if ($overlap->countAllResults() > 0) {
                throw new DomainException('This room already has an approved booking during the requested time.');
            }
        }
        if ($eventId !== null) {
            $this->db->table('events')->where('id', $eventId)->update($event);
        } elseif ($request['status'] === 'approved') {
            $this->db->table('events')->insert($event);
            $eventId = (int) $this->db->insertID();
        }

        $record = $event + [
            'workflow_key' => $key, 'event_id' => $eventId, 'request_type' => $request['request_type'],
            'requester_id' => $existing['requester_id'] ?? $account['id'],
            'department' => $request['department'], 'purpose' => $request['purpose'], 'equipment' => $request['equipment'],
            'expected_attendance' => $request['headcount'], 'payment_deadline' => $request['deadline'] ?: null,
            'review_note' => $request['status'] === 'declined' ? ($request['review_note'] ?? $existing['review_note'] ?? null) : null,
        ];
        $record['audience'] = $request['audience'] ?? $existing['audience'] ?? 'all';
        $record['audience_department'] = array_key_exists('audience_department', $request)
            ? $request['audience_department'] : ($existing['audience_department'] ?? null);
        $record += array_intersect_key($request, array_flip(['poster_data', 'payment_qr_method', 'payment_qr_data']));
        if (ProgramLabels::available()) {
            $record['label_id'] = $labelId;
        }
        $now = date('Y-m-d H:i:s');
        if ($action === 'review' || ($existing === null && $account['role'] === 'admin')) {
            $record += ['reviewer_id' => $account['id'], 'reviewed_at' => $now];
        }
        if ($existing !== null) {
            $this->db->table('venue_requests')->where('id', $existing['id'])->update($record + ['updated_at' => $now]);
        } else {
            $this->db->table('venue_requests')->insert($record + ['created_at' => $now]);
        }
    }
}
