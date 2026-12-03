<?php

namespace App\Libraries;

use App\Models\CampusCatalog;
use App\Models\EventWorkflow;
use App\Models\PaymentReceipts;
use App\Models\StudentPasses;

final class CampusAssistant
{
    private const COMMON = [
        'password' => ['password|forgot|reset|forgotten|nakalimutan|nalimot', 'Use Forgot Password on the sign-in page. Open the reset link sent to your registered email.', 'forgot-password', 'Forgot Password'],
        'calendar' => ['calendar|kalendaryo|schedule|today|ngayon|karong|karon|week|linggo|semana|upcoming', 'Open Calendar to browse scheduled events, activities, and announcements.', '{role}/calendar', 'Campus Calendar'],
        'announcements' => ['announcements?|anunsyo|balita', 'Open Calendar and choose Announcements. The calendar shows announcements available to your account.', '{role}/calendar', 'Campus Calendar'],
    ];

    private const TOPICS = [
        'student' => [
            'qr' => ['qr|qrcode|pass\s*code|manual\s*code', 'Open My Account and find your personal check-in QR. Use the same code when an organizer registers you or records your attendance.', 'student/account', 'My Account'],
            'payments' => ['payments?|pay|paid|fees?|receipt|bayad|resibo|gibayran', 'Open the event details page and go to Event payment. Follow the payment instructions and upload your receipt. The same section shows whether it is awaiting review, verified, or rejected.', 'student', 'Events & Activities'],
            'history' => ['attendance|history|attended|dinaluhan|gitambongan|check[ -]?in', 'Open Calendar and scroll to Attendance History. It lists your recorded check-ins.', 'student/calendar', 'Attendance History'],
            'registration' => ['register|registration|sign\s*up|join|sumali|moapil|magparehistro', 'Open Events & Activities, choose the program, and select View details. Use the registration button if registration is open.', 'student', 'Events & Activities'],
            'report' => ['report|complaint|reklamo|issue', 'Open Event Feedback and Report. Choose Report an issue and select the event that has ended.', 'student/feedback?mode=report', 'Report an issue'],
            'feedback' => ['feedback|review|rating|evaluate|puna', 'Open Event Feedback and Report, choose an event that has ended, and complete the rating and questions.', 'student/feedback', 'Give feedback'],
            'pending' => ['pending|verification|approval|account', 'New accounts are reviewed by an administrator. If your account is pending, the status screen will update after review. Contact a university administrator if you need help.', 'student/account', 'My Account'],
        ],
        'faculty' => [
            'scanner' => ['qr|scanner?|scan|camera|webcam|kamera|check[ -]?in', 'Open Scan QR and select an approved event you manage. Load the event before scanning a registered student. Start Camera, scan an image, or enter a manual code. Camera access requires HTTPS or localhost and browser permission.', 'faculty/scanner', 'Student QR Scanner'],
            'registration' => ['register|registration|parehistro|enroll', 'Students register from Event Details in their own account. Faculty use Scan QR to record attendance only.', 'faculty/scanner', 'Student QR Scanner'],
            'request_status' => ['status|pending|declined|rejected', 'Check Venue Requests for the latest state of your submissions.', 'faculty/manage?tab=requests', 'Venue Requests'],
            'venue' => ['request|venue|room|create|reserve|submit', 'Open Management, choose Venue requests, then select Request a venue. Complete the program, room, schedule, and department details for review.', 'faculty/manage?tab=requests', 'Venue Requests'],
            'publish' => ['publish|publication|posting|post', 'Open Management and choose Event posts. Select an approved event, write the update, and submit it for moderation.', 'faculty/manage?tab=posts', 'Event posts'],
            'payments' => ['payments?|receipts?|fees?|bayad|resibo', 'Open Payment Verification to review receipts for events you manage. Check the receipt before approving it or entering a rejection reason.', 'faculty/manage?tab=payments', 'Payment Verification'],
            'attendance' => ['attendance|roster|present', 'Open Management and choose Attendance to view check-ins and registrations for an event you manage.', 'faculty/manage?tab=attendance', 'Attendance'],
            'analytics' => ['analytics|statistics|metrics|stats', 'Open the Analytics tab in Management and select an event you manage to see registrations, attendance, payments, and feedback.', 'faculty/manage?tab=analytics', 'Analytics'],
            'feedback' => ['feedback|reviews?|rating|report', 'Open Event Feedback and Report. Use Review responses to read feedback for events you manage.', 'faculty/feedback?mode=review', 'Review responses'],
            'reminders' => ['reminders?|notify|notifications?|pahinumdom', 'Use the notification bell for updates or open the faculty reminder settings in Management.', 'faculty/manage?tab=notifications', 'Reminder settings'],
        ],
        'admin' => [
            'verify' => ['accounts?|account\s+verification|school\s*id', 'Open Account Verification to review school ID submissions and approve or reject pending accounts.', 'admin/account-verification', 'Account Verification'],
            'faculty' => ['faculty|staff|teachers?', 'Open Management and choose Faculty Members to view and create faculty accounts.', 'admin/manage?tab=faculty', 'Faculty Members'],
            'venue' => ['venue|requests?|approv(?:e|al)|decline|reject', 'Open Event approvals in Management. Review the room, schedule, and request details before approving or declining.', 'admin/manage?tab=approvals', 'Event approvals'],
            'events' => ['events?|activities|cancel|edit', 'Open Event approvals in Management to review and manage approved events and activities.', 'admin/manage?tab=approvals', 'Event approvals'],
            'announcements' => ['announcements?|publish|moderate|anunsyo', 'Open Announcements in Management. Write the announcement and choose its audience and department before publishing. Event posts can also be moderated here.', 'admin/manage?tab=posts', 'Announcements'],
            'payments' => ['payments?|receipts?|bayad|resibo', 'Open Payment Verification to search and review paid registrations. Inspect the receipt before recording a decision.', 'admin/manage?tab=payments', 'Payment Verification'],
            'report' => ['reports?|complaints?|reklamo', 'Open Event Feedback and Report and choose Review reports to see submitted event issues.', 'admin/feedback?mode=reports', 'Review reports'],
            'analytics' => ['analytics|statistics|metrics|stats', 'Open Analytics in Management to see university-wide metrics or select a specific event.', 'admin/manage?tab=analytics', 'Analytics'],
            'notifications' => ['notifications?|alerts?|bell', 'Open the notification bell to review new updates and mark them as read.', 'admin/notifications', 'Notifications'],
        ],
    ];

    public function answer(array $account, string $question, ?string $previous): array
    {
        $role = $account['role'];
        $topics = self::TOPICS[$role] + self::COMMON;
        $normalized = mb_strtolower($question);
        $normalized = strtr($normalized, ['regster' => 'register', 'registartion' => 'registration', 'reciept' => 'receipt',
            'paymnt' => 'payment', 'analitics' => 'analytics', 'calender' => 'calendar', 'attendence' => 'attendance', 'q r' => 'qr']);
        $scores = [];
        foreach ($topics as $key => [$pattern]) {
            $scores[$key] = preg_match_all('/\b(?:' . $pattern . ')\b/u', $normalized);
        }
        $payStatus = $role === 'student' && ($scores['payments'] || $previous === 'payments')
            && preg_match('/\b(verified|status|approved|na.verify|na.aprubahan)\b/u', $normalized);
        $topic = max($scores) > 0 ? array_search(max($scores), $scores, true) : null;
        $mode = 'local';
        $candidates = array_keys($scores, max($scores), true);
        if ($topic !== null && count($candidates) > 1 && ($previous === null || ! in_array($previous, $candidates, true))) {
            $selection = (new CampusIntentProvider())->choose($candidates, $previous);
            if ($selection !== null) {
                $topic = $selection;
                $mode = 'model-assisted';
            }
        }
        if ($previous !== null && isset($topics[$previous])) {
            if ($topic === null && preg_match('/\b(it|that|this one|unsa|paano|then)\b/u', $normalized)) {
                $topic = $previous;
            } elseif ($topic !== null && in_array($previous, $candidates, true) && count($candidates) > 1) {
                $topic = $previous;
            }
        }
        if ($payStatus) $topic = 'payments';
        if (isset($scores['report']) && $scores['report'] && preg_match('/\b(reports?|reklamo|complaints?)\b/u', $normalized)) {
            $topic = 'report';
        }
        if ($role === 'faculty' && $scores['registration'] && $scores['scanner']) {
            $topic = 'registration';
        }
        if ($scores['calendar'] && preg_match('/\b(today|ngayon|karon|karong|week|linggo|semana|upcoming)\b/u', $normalized)) {
            $topic = 'calendar';
        }
        if ($topic === null) {
            return ['lines' => ['I’m not sure how to answer that. Try an event, account, payment, or attendance question. For an issue with a specific event, contact the organizer or your university administrator.'],
                'links' => [], 'topic' => $previous, 'mode' => 'local'];
        }
        [, $text, $path, $label] = $topics[$topic];
        $lines = match (true) {
            $topic === 'calendar' => $this->calendar($account, $normalized),
            $topic === 'payments' && $payStatus => $this->payments($account),
            $topic === 'registration' && $role === 'student' && preg_match('/\b(my|akong|aking)\b/u', $normalized) => $this->registrations($account),
            $topic === 'history' => $this->history($account),
            $topic === 'request_status' => $this->requests($account),
            $topic === 'announcements' && $role !== 'admin' => $this->announcements($account),
            default => [],
        };
        return ['lines' => [$text, ...$lines], 'links' => [['href' => site_url(str_replace('{role}', $role, $path)), 'label' => $label]],
            'topic' => $topic, 'mode' => $mode];
    }

    private function calendar(array $account, string $question): array
    {
        $today = date('Y-m-d');
        $week = preg_match('/\b(week|linggo|semana)\b/u', $question);
        $end = $week ? date('Y-m-d', strtotime('sunday this week')) : $today;
        $bounded = $week || preg_match('/\b(today|ngayon|karon|karong)\b/u', $question);
        $activitiesOnly = preg_match('/\b(activities|activity|aktibidad)\b/u', $question) === 1
            && preg_match('/\bevents?\b/u', $question) === 0;
        $events = array_filter((new CampusCatalog())->events($account), static function (array $event) use ($today, $end, $bounded, $activitiesOnly): bool {
            return substr($event['ends_at'] ?? $event['starts_at'], 0, 10) >= $today
                && (! $bounded || substr($event['starts_at'], 0, 10) <= $end)
                && (! $activitiesOnly || strtolower($event['request_type'] ?? $event['category'] ?? '') === 'activity');
        });
        return $events ? array_map(static fn ($event) => $event['title'] . ' · ' . date('M j, g:i A', strtotime($event['starts_at'])) . ' · ' . $event['venue'],
            array_slice($events, 0, 5)) : ['No matching events or activities are visible to your account for that period.'];
    }

    private function payments(array $account): array
    {
        $receipts = new PaymentReceipts();
        $rows = $receipts->query($account)->select('e.title')
            ->select(PaymentReceipts::STATUS . ' AS receipt_status', false)
            ->orderBy('r.registered_at', 'DESC')->limit(5)->get()->getResultArray();
        return $rows ? array_map(static fn ($row) => $row['title'] . ' · ' . PaymentReceipts::LABELS[$row['receipt_status']], $rows)
            : ['You have no visible paid registrations.'];
    }

    private function history(array $account): array
    {
        $history = (new StudentPasses())->history($account, (new CampusCatalog())->events($account));
        return $history ? array_map(static fn ($row) => $row['title'] . ' · Checked in ' . date('M j, g:i A', strtotime($row['checked_in_at'])),
            array_slice($history, 0, 5)) : ['You have no visible check-ins yet.'];
    }

    private function registrations(array $account): array
    {
        $ids = array_flip((new StudentPasses())->registeredEventIds((int) $account['id']));
        $events = array_filter((new CampusCatalog())->events($account), static fn ($event) => isset($ids[$event['id']]));
        return $events ? array_map(static fn ($row) => $row['title'] . ' · ' . date('M j, g:i A', strtotime($row['starts_at'])),
            array_slice(array_reverse($events), 0, 5)) : ['You have no visible registrations yet.'];
    }

    private function requests(array $account): array
    {
        $requests = (new EventWorkflow())->requests($account);
        return $requests ? array_map(static fn ($row) => $row['title'] . ' · ' . ucfirst($row['status']) . ' · ' . $row['date'],
            array_slice(array_reverse($requests), 0, 5)) : ['You have no venue requests yet.'];
    }

    private function announcements(array $account): array
    {
        $rows = (new CampusCatalog())->announcements($account);
        return array_map(static fn ($row) => $row['title'] . ' · ' . date('M j', strtotime($row['published_at'])), array_slice($rows, 0, 5));
    }
}
