<?php

namespace App\Models;

use Config\Database;
use Throwable;

final class EventAnalytics
{
    public function report(array $account, mixed $selected): array
    {
        $db = Database::connect();
        $db->transException(true)->transBegin();
        try {
            $query = $db->table('events e')->select('e.id, e.title, e.starts_at, v.request_type')
                ->join('venue_requests v', 'v.event_id = e.id', 'left')->where('e.status', 'approved');
            if ($account['role'] === 'faculty') {
                $query->where('v.requester_id', $account['id']);
            }
            $events = array_column($query->orderBy('e.starts_at', 'DESC')->get()->getResultArray(), null, 'id');
            $selected = is_string($selected) ? $selected : '';
            $unavailable = $selected !== '' && ! isset($events[$selected]);
            $visible = $unavailable ? [] : ($selected === '' ? $events : [$selected => $events[$selected]]);
            $stats = ['registered' => 0, 'checked_in' => 0, 'registered_present' => 0, 'pending' => 0,
                'unpaid' => 0, 'paid' => 0, 'verified' => 0, 'rejected' => 0, 'verified_amount' => 0,
                'pending_amount' => 0, 'feedback_count' => 0, 'rating_total' => 0];
            $total = $stats;
            $roster = $departments = [];

            if ($visible !== []) {
                $ids = array_keys($visible);
                $status = PaymentReceipts::STATUS;
                $registrationStats = $db->table('event_registrations r')
                    ->select("r.event_id, COUNT(*) AS registered, COUNT(a.id) AS registered_present,
                        SUM(r.fee_due > 0) AS paid,
                        SUM(($status) = 'pending') AS pending,
                        SUM(($status) = 'unpaid') AS unpaid,
                        SUM(($status) = 'rejected') AS rejected,
                        SUM(($status) = 'verified') AS verified,
                        SUM(CASE WHEN ($status) = 'verified' THEN r.fee_due ELSE 0 END) AS verified_amount,
                        SUM(CASE WHEN r.fee_due > 0 AND ($status) <> 'verified' THEN r.fee_due ELSE 0 END) AS pending_amount", false)
                    ->join('event_attendance a', 'a.event_id = r.event_id AND a.student_id = r.student_id', 'left')
                    ->whereIn('r.event_id', $ids)->groupBy('r.event_id')->get()->getResultArray();
                $registrationsByEvent = array_column($registrationStats, null, 'event_id');
                $attendanceByEvent = array_column($db->table('event_attendance')
                    ->select('event_id, COUNT(*) AS checked_in', false)
                    ->whereIn('event_id', $ids)->groupBy('event_id')->get()->getResultArray(), null, 'event_id');
                $feedbackByEvent = array_column($db->table('event_feedback')
                    ->select('event_id, COUNT(*) AS feedback_count, SUM(rating) AS rating_total', false)
                    ->whereIn('event_id', $ids)->groupBy('event_id')->get()->getResultArray(), null, 'event_id');

                foreach ($visible as $id => &$event) {
                    $event['stats'] = array_intersect_key(($registrationsByEvent[$id] ?? [])
                        + ($attendanceByEvent[$id] ?? []) + ($feedbackByEvent[$id] ?? []) + $stats, $stats);
                    foreach ($event['stats'] as $metric => $value) {
                        $total[$metric] += $value;
                    }
                }
                unset($event);

                if ($selected !== '') {
                    $roster = $db->table('event_registrations r')
                        ->select('u.full_name, s.department, a.checked_in_at')->select($status . ' AS payment_status', false)
                        ->join('student_profiles s', 's.id = r.student_id')->join('users u', 'u.id = s.user_id')
                        ->join('event_attendance a', 'a.event_id = r.event_id AND a.student_id = r.student_id', 'left')
                        ->where('r.event_id', $selected)->orderBy('u.full_name')->get()->getResultArray();
                    foreach ($roster as $row) {
                        $department = trim($row['department'] ?? '') ?: 'No department listed';
                        $departments[$department] ??= ['registered' => 0, 'present' => 0];
                        $departments[$department]['registered']++;
                        $departments[$department]['present'] += (int) ($row['checked_in_at'] !== null);
                    }
                    ksort($departments, SORT_NATURAL | SORT_FLAG_CASE);
                }
            }
            $db->transCommit();
        } catch (Throwable $error) {
            $db->transRollback();
            throw $error;
        }
        return compact('events', 'visible', 'selected', 'unavailable', 'total', 'roster', 'departments');
    }
}
