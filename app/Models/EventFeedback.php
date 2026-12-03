<?php

namespace App\Models;

use CodeIgniter\Database\BaseConnection;
use Config\Database;
use DomainException;

final class EventFeedback
{
    public static function eventBinding(int $event, string $type): string
    {
        $session = session();
        $key = $session->get('feedback_binding_key');
        if (! is_string($key)) {
            $key = bin2hex(random_bytes(32));
            $session->set('feedback_binding_key', $key);
        }
        return hash_hmac('sha256', \App\Libraries\FormContext::current(true) . ':' . $type . ':' . $event, $key);
    }
    public const FEEDBACK_REASONS = [
        'Overall experience', 'Event content', 'Organization and schedule', 'Venue and accessibility',
        'Registration and communication', 'Suggestion for next time', 'Other',
    ];

    public const REPORT_REASONS = [
        'Safety concern', 'Harassment or inappropriate conduct', 'Discrimination',
        'Accessibility issue', 'Registration or payment issue', 'Event information issue', 'Other',
    ];

    public const QUESTIONS = [
        'organization' => ['How well was the event organized?', ['Very well', 'Somewhat well', 'Needs improvement']],
        'usefulness' => ['How useful was the event to you?', ['Very useful', 'Somewhat useful', 'Not useful']],
        'recommendation' => ['Would you recommend this event to others?', ['Yes', 'Maybe', 'No']],
    ];

    private BaseConnection $db;

    public function __construct()
    {
        $this->db = Database::connect();
    }

    public function events(array $account, bool $review = false): array
    {
        $catalog = new CampusCatalog();
        $events = array_column($catalog->events($account), null, 'id');
        if ($account['role'] === 'faculty') {
            $ownedIds = array_filter(array_column((new EventWorkflow())->requests($account), 'database_id'));
            $owned = array_intersect_key(array_column($catalog->events(), null, 'id'), array_flip($ownedIds));
            $events = $review ? $owned : $events + $owned;
        }
        $events = array_filter($events, static fn ($event) =>
            ($event['ends_at'] ?? $event['starts_at']) < date('Y-m-d H:i:s'));
        uasort($events, static fn ($first, $second) => strcmp($second['starts_at'], $first['starts_at']));
        return $events;
    }

    public function responses(int $eventId): array
    {
        return $this->db->table('event_feedback')->where('event_id', $eventId)
            ->orderBy('submitted_at', 'DESC')->get()->getResultArray();
    }

    public function submittedEventIds(array $account, array $eventIds): array
    {
        if ($eventIds === [] || ! in_array($account['role'], ['student', 'faculty'], true)) {
            return [];
        }
        $query = $this->db->table('event_feedback f')->distinct()->select('f.event_id')
            ->whereIn('f.event_id', $eventIds);
        if ($account['role'] === 'student') {
            $query->join('student_profiles s', 's.id = f.student_id')->where('s.user_id', $account['id']);
        } else {
            if (! $this->db->fieldExists('submitted_by', 'event_feedback')) {
                return [];
            }
            $query->where('f.submitted_by', $account['id'])->where('f.author_role', 'faculty');
        }
        return array_column($query->get()->getResultArray(), 'event_id');
    }

    public function reports(int $eventId): array
    {
        return $this->db->table('event_reports')->where('event_id', $eventId)
            ->orderBy('submitted_at', 'DESC')->get()->getResultArray();
    }

    public function reportedEvents(): array
    {
        $events = $this->db->table('events e')->select('e.id, e.title, e.starts_at')->distinct()
            ->join('event_reports r', 'r.event_id = e.id')->orderBy('e.starts_at', 'DESC')->get()->getResultArray();
        return array_column($events, null, 'id');
    }

    public function submit(array $account, array $input): void
    {
        $role = $account['role'];
        if (! in_array($role, ['student', 'faculty'], true)) {
            throw new DomainException('Only students and faculty can submit feedback.');
        }
        $event = $input['event'] ?? null;
        if (! is_string($event) || ! ctype_digit($event) || ! isset($this->events($account)[(int) $event])) {
            throw new DomainException('Choose an event that has ended.');
        }
        $type = $input['submission_type'] ?? 'feedback';
        if (! in_array($type, ['feedback', 'report'], true)) {
            throw new DomainException('Choose feedback or report.');
        }
        $binding = $input['event_binding'] ?? null;
        if (! is_string($binding) || ! hash_equals(self::eventBinding((int) $event, $type), $binding)) {
            throw new DomainException('Select the event again before submitting.');
        }
        $reason = $input['reason'] ?? null;
        if (! in_array($reason, $type === 'report' ? self::REPORT_REASONS : self::FEEDBACK_REASONS, true)) {
            throw new DomainException('Choose a reason from the list.');
        }
        $message = $input['message'] ?? '';
        if (! is_string($message) || mb_strlen($message) > 2000) {
            throw new DomainException('Keep the details within 2,000 characters.');
        }
        $fields = [
            'event_id' => (int) $event,
            'submitted_by' => $account['id'],
            'author_role' => $role,
            'reason' => $reason,
            'message' => trim($message),
            'submitted_at' => date('Y-m-d H:i:s'),
        ];
        if ($type === 'report') {
            if (! $this->db->table('event_reports')->insert($fields)) {
                throw new DomainException('The report could not be saved. Try again.');
            }
            return;
        }
        $rating = $input['rating'] ?? null;
        if (! in_array($rating, ['1', '2', '3', '4', '5'], true)) {
            throw new DomainException('Choose a rating.');
        }
        $answers = [];
        foreach (self::QUESTIONS as $key => [$question, $options]) {
            $answer = $input[$key] ?? null;
            if (! in_array($answer, $options, true)) {
                throw new DomainException('Choose an answer for each question.');
            }
            $answers[$key] = $answer;
        }
        $studentId = null;
        if ($role === 'student') {
            $student = $this->db->table('student_profiles')->select('id')->where('user_id', $account['id'])->get()->getRowArray();
            if ($student === null) {
                throw new DomainException('A student profile is required to submit feedback.');
            }
            $studentId = $student['id'];
        }
        if (! $this->db->fieldExists('submitted_by', 'event_feedback')) {
            throw new DomainException('Event feedback is awaiting a database update.');
        }
        if ($this->submittedEventIds($account, [(int) $event]) !== []) {
            throw new DomainException('You have already submitted feedback for this event.');
        }
        $saved = $this->db->table('event_feedback')->insert($fields + [
            'student_id' => $studentId,
            'rating' => (int) $rating,
            'answers' => json_encode($answers, JSON_THROW_ON_ERROR),
        ]);
        if (! $saved) {
            throw new DomainException('Feedback could not be saved. Try again.');
        }
    }
}
