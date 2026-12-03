<?php

namespace App\Models;

use CodeIgniter\Database\BaseConnection;
use Config\Database;
use DateTimeImmutable;

final class CampusNotifications
{
    private BaseConnection $db;

    public function __construct()
    {
        $this->db = Database::connect();
    }

    public function items(array $account): array
    {
        $today = new DateTimeImmutable('today');
        $items = match ($account['role']) {
            'admin' => $this->adminItems(),
            'faculty' => $this->facultyItems((int) $account['id'], $today, (new ReminderPreferences())->days((int) $account['id'])),
            'student' => $this->studentItems((int) $account['id'], $today),
        };
        $items += $this->receiptItems($account, $today);
        if ($items === []) {
            return [];
        }

        $read = $this->db->table('notification_reads')->select('notification_key')
            ->where('user_id', $account['id'])->whereIn('notification_key', array_keys($items))->get()->getResultArray();
        $read = array_flip(array_column($read, 'notification_key'));
        foreach ($items as $key => &$item) {
            $item['unread'] = ! isset($read[$key]);
        }
        unset($item);
        uasort($items, static fn ($a, $b) => $b['unread'] <=> $a['unread']);
        return $items;
    }

    private function receiptItems(array $account, DateTimeImmutable $today): array
    {
        $query = (new PaymentReceipts())->query($account)->select('r.id, r.event_id, r.receipt_path, r.receipt_submitted_at,
            r.payment_reviewed_at, r.payment_rejection_reason, e.title, u.full_name')
            ->select(PaymentReceipts::STATUS . ' AS receipt_status', false)->where('r.receipt_path IS NOT NULL', null, false);
        if ($account['role'] === 'student') {
            $recent = $today->modify('-30 days')->format('Y-m-d H:i:s');
            $query->groupStart()->where('r.receipt_submitted_at >=', $recent)->orWhere('r.payment_reviewed_at >=', $recent)->groupEnd();
        } else {
            $query->having('receipt_status', 'pending');
        }
        $items = [];
        foreach ($query->orderBy('r.receipt_submitted_at', 'DESC')->get()->getResultArray() as $row) {
            $version = hash('sha256', $row['receipt_path']);
            if ($account['role'] !== 'student') {
                $this->add($items, ['receipt-review', $row['id'], $version], 'Receipt awaiting verification',
                    $row['title'] . ' · ' . $row['full_name'], $account['role'] . '/manage?tab=payments&event=' . $row['event_id']);
                continue;
            }
            $path = 'student/events/' . $row['event_id'] . '#event-payment';
            $this->add($items, ['receipt-uploaded', $row['id'], $version], 'Receipt submitted', $row['title'], $path);
            if ($row['receipt_status'] === 'verified') {
                $this->add($items, ['receipt-verified', $row['id'], $version], 'Payment verified', $row['title'], $path);
            } elseif ($row['receipt_status'] === 'rejected') {
                $this->add($items, ['receipt-rejected', $row['id'], $version], 'Receipt rejected', $row['title']
                    . ' · Submit a replacement receipt. ' . $row['payment_rejection_reason'], $path);
            }
        }
        return $items;
    }

    public function markRead(int $userId, array $items, array $selected): void
    {
        $rows = [];
        foreach (array_intersect_key($items, array_flip(array_filter($selected, 'is_string'))) as $key => $item) {
            if ($item['unread']) {
                $rows[] = ['user_id' => $userId, 'notification_key' => $key];
            }
        }
        if ($rows !== []) {
            $this->db->table('notification_reads')->ignore()->insertBatch($rows);
        }
    }

    private function adminItems(): array
    {
        $items = [];
        $accounts = $this->db->table('users u')->select('u.id, u.full_name, u.role')
            ->select("COALESCE(NULLIF(sp.department, ''), NULLIF(fp.department, ''), 'Department unavailable') AS department", false)
            ->join('student_profiles sp', 'sp.user_id = u.id', 'left')
            ->join('faculty_profiles fp', 'fp.user_id = u.id', 'left')
            ->where('u.account_status', 'pending')->whereIn('u.role', ['student', 'faculty'])
            ->orderBy('u.created_at', 'DESC')->get()->getResultArray();
        foreach ($accounts as $account) {
            $this->add($items, ['account-registration', $account['id']], 'New ' . $account['role'] . ' registration',
                $account['full_name'] . ' · ' . $account['department'], 'admin/account-verification#account-' . $account['id']);
        }

        $requests = $this->db->table('venue_requests')->select('id, workflow_key, request_type, title, department, created_at, updated_at')
            ->where('status', 'pending')->where('workflow_key IS NOT NULL', null, false)
            ->orderBy('id', 'DESC')->get()->getResultArray();
        foreach ($requests as $request) {
            $type = $request['request_type'] === 'activity' ? 'Activity' : 'Event';
            $this->add($items, ['request-pending', $request['id'], $request['updated_at'] ?? $request['created_at']],
                $type . ' awaiting approval', $request['title'] . ' · ' . $request['department'],
                'admin/manage?tab=approvals#request-' . $request['workflow_key']);
        }

        $posts = $this->db->table('event_posts p')->select('p.id, p.title, e.title AS event_title')
            ->join('events e', 'e.id = p.event_id')
            ->where(['p.status' => 'pending', 'e.status' => 'approved'])->orderBy('p.id', 'DESC')->get()->getResultArray();
        foreach ($posts as $post) {
            $this->add($items, ['announcement-pending', $post['id']], 'Announcement awaiting approval',
                $post['title'] . ' · ' . $post['event_title'], 'admin/manage?tab=posts#announcement-db-' . $post['id']);
        }

        return $items;
    }

    private function studentItems(int $userId, DateTimeImmutable $today): array
    {
        $account = ['id' => $userId, 'role' => 'student'];
        $recent = $today->modify('-30 days')->format('Y-m-d H:i:s');
        $now = date('Y-m-d H:i:s');
        $query = $this->db->table('event_registrations r')
            ->select('e.id, e.title, e.starts_at, e.ends_at, e.venue, r.id AS registration_id, r.registered_at, r.fee_due, r.payment_status, v.payment_deadline')
            ->join('student_profiles s', 's.id = r.student_id')
            ->join('events e', 'e.id = r.event_id')
            ->join('venue_requests v', 'v.event_id = e.id', 'left')
            ->where(['s.user_id' => $userId, 'e.status' => 'approved'])
            ->groupStart()->where('COALESCE(e.ends_at, e.starts_at) >=', $now)->orWhere('r.registered_at >=', $recent)->groupEnd();
        $events = (new PublicationAudience())->filter($query, 'v', $account)
            ->orderBy('e.starts_at')->get()->getResultArray();
        $items = [];
        $horizon = $today->modify('+7 days')->format('Y-m-d');
        foreach ($events as $event) {
            $path = 'student/events/' . $event['id'];
            $deadline = $event['payment_deadline'];
            if ((float) $event['fee_due'] > 0 && $event['registered_at'] >= $recent) {
                $message = $event['title'] . ' · Registration saved';
                if ($event['payment_status'] === 'pending') {
                    $message .= ' · Payment pending (₱' . number_format((float) $event['fee_due'], 2) . ')';
                    if ($deadline !== null) {
                        $message .= ' · Due ' . date('M j, Y', strtotime($deadline));
                    }
                }
                $this->add($items, ['paid-registration', $event['registration_id']], 'Registration received', $message, $path);
            }
            if (($event['ends_at'] ?? $event['starts_at']) < $now) {
                continue;
            }
            if (substr($event['starts_at'], 0, 10) <= $horizon) {
                $this->add($items, ['student-event', $event['id'], $event['starts_at']], 'Upcoming event',
                    $event['title'] . ' · ' . date('M j, g:i A', strtotime($event['starts_at'])) . ' · ' . $event['venue'], $path);
            }
            if ($event['payment_status'] === 'pending' && $deadline !== null && $deadline >= $today->format('Y-m-d') && $deadline <= $horizon) {
                $this->add($items, ['student-payment', $event['id'], $deadline], 'Payment deadline',
                    $event['title'] . ' · ' . date('M j, Y', strtotime($deadline)), $path);
            }
        }
        $catalog = new CampusCatalog();
        foreach ($catalog->recentPrograms($account, $recent) as $event) {
            $title = $event['request_type'] === 'activity' ? 'New activity' : 'New event';
            $message = $event['title'] . ' · ' . date('M j, g:i A', strtotime($event['starts_at']));
            if (! empty($event['payment_deadline'])) {
                $message .= ' · Payment due ' . date('M j, Y', strtotime($event['payment_deadline']));
            }
            $this->add($items, ['student-new-program', $event['id']], $title, $message, 'student/events/' . $event['id']);
        }
        foreach ($catalog->recentEventAnnouncements($account, $recent, true) as $post) {
            $this->add($items, ['student-deadline-post', $post['id']], 'Event post with a payment deadline',
                $post['title'] . ' · Payment due ' . date('M j, Y', strtotime($post['payment_deadline'])),
                'student#event-announcement-db-' . $post['id']);
        }
        return $items;
    }

    private function facultyItems(int $userId, DateTimeImmutable $today, array $reminderDays): array
    {
        $requests = $this->db->table('venue_requests')
            ->select('id, event_id, workflow_key, request_type, title, status, starts_at, ends_at, payment_deadline, reviewed_at, review_note')
            ->where('requester_id', $userId)->whereIn('status', ['approved', 'declined'])
            ->orderBy('reviewed_at', 'DESC')->get()->getResultArray();
        $items = [];
        $recent = $today->modify('-30 days')->format('Y-m-d H:i:s');
        $days = array_merge([0], $reminderDays);
        foreach ($requests as $request) {
            $path = 'faculty/manage?tab=requests' . ($request['workflow_key'] ? '#venue-request-' . $request['workflow_key'] : '');
            if ($request['reviewed_at'] !== null && $request['reviewed_at'] >= $recent) {
                $message = $request['title'];
                if ($request['status'] === 'declined' && $request['review_note']) {
                    $message .= ' · ' . $request['review_note'];
                }
                $type = $request['request_type'] === 'activity' ? 'Activity' : 'Event';
                $decision = $request['status'] === 'approved' ? 'confirmed' : 'rejected';
                $this->add($items, ['decision', $request['id'], $request['status'], $request['reviewed_at']],
                    $type . ' ' . $decision, $message, $path);
            }
            if ($request['status'] !== 'approved' || $request['ends_at'] < date('Y-m-d H:i:s')) {
                continue;
            }
            foreach (['starts_at' => 'Event reminder', 'payment_deadline' => 'Payment deadline'] as $field => $title) {
                $date = $request[$field];
                if ($date === null) {
                    continue;
                }
                $offset = (int) $today->diff(new DateTimeImmutable(substr($date, 0, 10)))->format('%r%a');
                if (in_array($offset, $days, true)) {
                    $target = $request['event_id'] ? 'faculty/events/' . $request['event_id'] : $path;
                    $this->add($items, [$field, $request['id'], $date, $today->format('Y-m-d')], $title,
                        $request['title'] . ' · ' . date($field === 'starts_at' ? 'M j, g:i A' : 'M j, Y', strtotime($date)), $target);
                }
            }
        }
        $catalog = new CampusCatalog();
        $account = ['id' => $userId, 'role' => 'faculty'];
        foreach ($catalog->announcements($account, $recent) as $announcement) {
            $this->add($items, ['campus-announcement', $announcement['id']], 'New announcement', $announcement['title'],
                'faculty/home#campus-announcement-' . $announcement['id']);
        }
        foreach ($catalog->recentEventAnnouncements($account, $recent) as $announcement) {
            $this->add($items, ['event-announcement', $announcement['id']], 'New event announcement', $announcement['title'],
                'faculty/home#event-announcement-db-' . $announcement['id']);
        }
        return $items;
    }

    private function add(array &$items, array $identity, string $title, string $message, string $path): void
    {
        $items[hash('sha256', implode(':', $identity))] = compact('title', 'message', 'path');
    }
}
