<?php

namespace App\Models;

use CodeIgniter\Session\SessionInterface;
use Config\CampusDepartments;
use DateTimeImmutable;
use DomainException;

final class FacultyPreview
{
    public const PAYMENT_METHODS = ['gcash' => 'GCash', 'maya' => 'Maya', 'bank' => 'Bank transfer'];

    public const TABS = [
        'requests' => 'Venue requests',
        'posts' => 'Event posts',
        'attendance' => 'Attendance',
        'analytics' => 'Analytics',
        'payments' => 'Payment Verification',
        'notifications' => 'Notifications',
        'profile' => 'Faculty profile',
    ];

    public const REQUEST_TYPES = ['activity' => 'Activity', 'event' => 'Event'];

    public const REQUEST_FIELDS = [
        'title' => ['Event name', 200, true],
        'venue' => ['Requested room', 200, true],
        'department' => ['Department', 120, true],
        'purpose' => ['Purpose or objectives', 300, true],
        'headcount' => ['Expected attendance', 6, true],
        'equipment' => ['Technology and equipment', 1000, false],
        'description' => ['Description', 3000, true],
    ];

    public function __construct(private readonly SessionInterface $session)
    {
    }

    public static function tab(mixed $tab): string
    {
        return is_string($tab) && isset(self::TABS[$tab]) ? $tab : 'requests';
    }

    public function state(): array
    {
        $state = $this->session->get('faculty_preview') ?? [
            'requests' => [], 'posts' => [], 'attendance' => [], 'profile' => [], 'days' => [],
        ];
        $account = $this->session->get('campus_account');
        if (in_array($account['role'] ?? null, ['admin', 'faculty'], true)) {
            $state['requests'] = (new EventWorkflow())->requests($account);
        }
        if (($account['role'] ?? null) === 'faculty') {
            $profile = (new AccountModel())->staffDetails($account['id'], 'faculty');
            if ($profile !== null) {
                $state['profile'] = ['name' => $profile['full_name'], 'staff' => $profile['staff'],
                    'department' => $profile['department'], 'email' => $profile['email'], 'status' => $profile['account_status']];
            }
        }
        if (($account['role'] ?? null) === 'faculty') {
            $state['days'] = (new ReminderPreferences())->days((int) $account['id']);
        }
        return $state;
    }

    public function feedbackEvents(bool $forReview): array
    {
        $state = $this->state();
        $events = [];
        foreach ($state['requests'] as $id => $request) {
            $responses = $state['feedback'][$id] ?? [];
            if ($request['status'] === 'approved' || ($forReview && $responses !== [])) {
                $events[$id] = $request;
                if ($forReview) {
                    $events[$id]['feedback'] = array_reverse($responses);
                }
            }
        }
        return $events;
    }

    public function addFeedback(array $input): void
    {
        $state = $this->state();
        $id = $this->text($input, 'event', 32, true, 'Event');
        $this->requireApproved($state, $id);
        $rating = $input['rating'] ?? null;
        if (! in_array($rating, ['1', '2', '3', '4', '5'], true)) {
            throw new DomainException('Choose a rating from 1 to 5.');
        }
        $state['feedback'][$id][] = [
            'rating' => (int) $rating,
            'message' => $this->text($input, 'message', 2000, true, 'Feedback'),
            'submitted_at' => date('Y-m-d H:i:s'),
        ];
        $this->session->set('faculty_preview', $state);
    }

    public function publishedPosts(): array
    {
        $state = $this->state();
        $posts = [];
        foreach (array_reverse($state['posts'], true) as $postId => $post) {
            $event = $state['requests'][$post['event']] ?? null;
            if ($post['status'] === 'published' && ($event['status'] ?? null) === 'approved') {
                $posts[] = $post + ['post_id' => $postId, 'event_id' => $event['database_id'] ?? null, 'venue' => $event['venue'], 'date' => $event['date']];
            }
        }
        return $posts;
    }

    public function apply(string $action, array $input): string
    {
        $id = $this->text($input, 'id', 32, false);
        $account = $this->session->get('campus_account');
        if ($action === 'reminders' && ($account['role'] ?? null) === 'faculty') {
            (new ReminderPreferences())->save((int) $account['id'], $input['days'] ?? []);
            return 'Reminder timing saved.';
        }
        if ($action === 'checkin' && ($account['role'] ?? null) === 'faculty') {
            $event = (new EventWorkflow())->requests($account)[$id] ?? null;
            if (($event['status'] ?? null) !== 'approved' || empty($event['database_id'])) {
                throw new DomainException('Select one of your approved events.');
            }
            return (new StudentPasses())->checkIn((int) $event['database_id'], $account['id'], $this->text($input, 'pass', 128));
        }
        if ($account !== null && in_array($action, ['request', 'cancel', 'review', 'admin-save', 'admin-cancel'], true)) {
            return $this->applyPersistentRequest($account, $id, $action, $input);
        }
        if ($action === 'poster' && ($account['role'] ?? null) === 'faculty') {
            $poster = $input['uploaded_poster'] ?? '';
            if ($poster === '' && ($input['remove_poster'] ?? null) !== '1') {
                throw new DomainException('Choose a new poster or select Remove current poster.');
            }
            (new EventWorkflow())->updatePoster((int) $account['id'], $id, $poster === '' ? null : $poster);
            return $poster === '' ? 'Event poster removed.' : 'Event poster saved.';
        }
        if ($account !== null && preg_match('/^db-([1-9][0-9]*)$/D', $id, $matches)) {
            $postId = (int) $matches[1];
            $posts = new EventPosts();
            return match ($account['role'] . ':' . $action) {
                'admin:moderate' => $posts->moderate($postId, $input['decision'] ?? null),
                'admin:resolve' => $posts->resolve($postId),
                'faculty:withdraw' => $posts->withdraw($postId, (int) $account['id']),
                'student:report' => $posts->report($postId, $account, $this->text($input, 'reason', 1000, true, 'Report reason')),
                default => throw new DomainException('Your account cannot perform this action.'),
            };
        }
        $state = $this->state();
        $message = match ($action) {
            'request', 'admin-save' => $this->saveRequest($state, $id, $input, $action === 'admin-save'),
            'admin-cancel' => $this->changeRequest($state, $id, 'cancel', $input),
            'moderate' => $this->moderatePost($state, $id, $input),
            'report' => $this->reportPost($state, $id, $input),
            'resolve' => $this->resolveReport($state, $id),
            'register' => $this->register($state, $id, $input),
            'cancel', 'review' => $this->changeRequest($state, $id, $action, $input),
            'publish', 'withdraw' => $this->changePost($state, $id, $action, $input),
            'checkin' => $this->checkIn($state, $id, $input),
            'profile' => $this->saveProfile($state, $input),
            'reminders' => $this->saveReminders($state, $input),
            default => throw new DomainException('Unknown action.'),
        };
        if ($account !== null) {
            $state['requests'] = [];
        }
        $this->session->set('faculty_preview', $state);
        return $message;
    }

    private function applyPersistentRequest(array $account, string $id, string $action, array $input): string
    {
        $admin = in_array($action, ['review', 'admin-save', 'admin-cancel'], true);
        if ($account['role'] !== ($admin ? 'admin' : 'faculty')) {
            throw new DomainException('Your account cannot perform this action.');
        }

        $save = in_array($action, ['request', 'admin-save'], true);
        $key = $id === '' && $save ? bin2hex(random_bytes(16)) : $id;
        return (new EventWorkflow())->update($account, $key, $action, function (array $requests) use ($id, $key, $action, $input, $save, $admin): array {
            $state = ['requests' => $requests, 'posts' => []];
            if ($save) {
                $message = $this->saveRequest($state, $id, $input, $admin, $key);
            } else {
                $message = $this->changeRequest($state, $id, $action === 'admin-cancel' ? 'cancel' : $action, $input);
            }
            return [$message, $state['requests'][$key]];
        });
    }

    private function saveRequest(array &$state, string $id, array $input, bool $admin, ?string $newKey = null): string
    {
        $previous = $state['requests'][$id]['status'] ?? null;
        $editable = $admin ? ['pending', 'declined', 'approved'] : ['pending', 'declined'];
        if ($id !== '' && ! in_array($previous, $editable, true)) {
            throw new DomainException('Only pending or declined requests can be resubmitted.');
        }

        $choices = $input['request_type'] ?? [];
        $type = is_array($choices) && count($choices) === 1 ? reset($choices) : null;
        if (! is_string($type) || ! isset(self::REQUEST_TYPES[$type])) {
            throw new DomainException('Choose Activity or Event.');
        }
        $payment = $input['payment'] ?? null;
        if (! in_array($payment, ['paid', 'free'], true)) {
            throw new DomainException('Choose whether payment is required.');
        }
        $amount = $payment === 'paid' ? $this->text($input, 'amount', 9, true, 'Payment amount') : '0.00';
        if (! preg_match('/^[0-9]{1,6}(?:\.[0-9]{1,2})?$/D', $amount) || ($payment === 'paid' && (float) $amount <= 0)) {
            throw new DomainException('Enter a payment amount greater than zero, with up to two decimal places.');
        }
        $request = [
            'request_type' => $type,
            'payment' => $payment,
            'amount' => number_format((float) $amount, 2, '.', ''),
        ];
        $poster = $input['uploaded_poster'] ?? '';
        if ($poster !== '') {
            $request['poster_data'] = $poster;
        } elseif (($input['remove_poster'] ?? null) === '1') {
            $request['poster_data'] = null;
        }
        $request += $this->paymentQr($input, $payment, $state['requests'][$id]['payment_qr_method'] ?? null);
        if ($admin && array_key_exists('audience', $input)) {
            $request += (new PublicationAudience())->validate($input, $state['requests'][$id]['audience_department'] ?? null);
        }
        if ($admin && array_key_exists('label_id', $input)) {
            $label = $input['label_id'];
            if ($label !== '' && (! is_string($label) || ! ctype_digit($label) || (int) $label < 1)) {
                throw new DomainException('Choose a valid program label.');
            }
            $request['label_id'] = $label === '' ? null : (int) $label;
        }
        foreach (self::REQUEST_FIELDS as $name => [$label, $max, $required]) {
            $request[$name] = $this->text($input, $name, $max, $required, $label);
        }
        if (! $admin) {
            $department = $request['department'];
            if ($department !== CampusDepartments::ALL && CampusDepartments::selected($department) === '') {
                throw new DomainException('Choose a department from the list or select All departments.');
            }
            $request['audience_department'] = $department === CampusDepartments::ALL ? null : $department;
        }
        foreach (['date' => 10, 'start' => 5, 'end' => 5] as $name => $max) {
            $request[$name] = $this->text($input, $name, $max);
        }
        $request['deadline'] = $payment === 'paid' ? $this->text($input, 'deadline', 10, false) : '';
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $request['date']);
        $deadline = $request['deadline'] === '' ? null : DateTimeImmutable::createFromFormat('!Y-m-d', $request['deadline']);
        if (! $date || $date->format('Y-m-d') !== $request['date']
            || ! preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/D', $request['start'])
            || ! preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/D', $request['end'])
            || $request['end'] <= $request['start']
            || ($deadline !== null && (! $deadline || $deadline->format('Y-m-d') !== $request['deadline'] || $deadline > $date))
            || ! ctype_digit($request['headcount']) || (int) $request['headcount'] < 1) {
            throw new DomainException('Enter valid dates, a positive expected attendance, and an end time after the start time.');
        }
        $status = $admin ? ($previous ?? 'approved') : 'pending';
        if ($status === 'approved' && $this->roomConflicts($state, $request, $id) !== []) {
            throw new DomainException('This room already has an approved booking during the requested time.');
        }
        $state['requests'][$id === '' ? ($newKey ?? bin2hex(random_bytes(16))) : $id] = $request + ['status' => $status, 'source' => $state['requests'][$id]['source'] ?? ($admin ? 'admin' : 'faculty')];
        if ($admin) {
            return $id === '' ? 'Event created.' : 'Request updated.';
        }
        return $id === '' ? 'Venue request submitted.' : 'Venue request resubmitted.';
    }

    private function paymentQr(array $input, string $payment, ?string $savedMethod): array
    {
        if ($payment === 'free') {
            return ['payment_qr_method' => null, 'payment_qr_data' => null];
        }
        $image = $input['uploaded_payment_qr'] ?? '';
        $method = $input['payment_qr_method'] ?? $savedMethod ?? '';
        if ($image !== '') {
            if (! is_string($method) || ! isset(self::PAYMENT_METHODS[$method])) {
                throw new DomainException('Choose GCash, Maya, or Bank transfer for the payment QR.');
            }
            return ['payment_qr_method' => $method, 'payment_qr_data' => $image];
        }
        if (($input['remove_payment_qr'] ?? null) === '1') {
            return ['payment_qr_method' => null, 'payment_qr_data' => null];
        }
        if ($method !== '' && $method !== $savedMethod) {
            throw new DomainException('Upload a payment QR image for the selected payment method.');
        }
        return [];
    }

    public const DECLINE_REASONS = [
        'unavailable' => 'Room is unavailable at the requested time',
        'capacity' => 'Room cannot accommodate the expected attendance',
        'equipment' => 'Required equipment is unavailable',
        'details' => 'Request details are incomplete',
        'eligibility' => 'Event does not meet student participation requirements',
    ];

    private function declineNote(array $input): string
    {
        $selected = $input['decline_reasons'] ?? [];
        if (! is_array($selected) || count($selected) > count(self::DECLINE_REASONS)) {
            throw new DomainException('Choose valid decline reasons.');
        }

        $reasons = [];
        foreach ($selected as $key) {
            if (! is_string($key) || ! isset(self::DECLINE_REASONS[$key])) {
                throw new DomainException('Choose valid decline reasons.');
            }
            $reasons[$key] = self::DECLINE_REASONS[$key];
        }

        $note = $this->text($input, 'decline_note', 1000, false, 'Written reason');
        if ($reasons === [] && $note === '') {
            throw new DomainException('Select a reason or enter an explanation before declining the request.');
        }

        return implode("\n", $note === '' ? $reasons : [...$reasons, $note]);
    }

    private function changeRequest(array &$state, string $id, string $action, array $input): string
    {
        $status = $state['requests'][$id]['status'] ?? '';
        if ($action === 'review' && $status === 'pending') {
            $decision = $input['decision'] ?? '';
            if (in_array($decision, ['approved', 'declined'], true)) {
                if ($decision === 'approved') {
                    if (($input['checks'] ?? null) !== ['room', 'capacity', 'students']) {
                        throw new DomainException('Confirm all three review checks before approving the request.');
                    }
                    if ($this->roomConflicts($state, $state['requests'][$id], $id) !== []) {
                        throw new DomainException('This room already has an approved booking during the requested time.');
                    }
                }
                $state['requests'][$id]['review_note'] = $decision === 'declined' ? $this->declineNote($input) : null;
                $state['requests'][$id]['status'] = $decision;
                return 'Venue request ' . $decision . '.';
            }
        }
        if ($action === 'cancel' && in_array($status, ['pending', 'approved'], true)) {
            $state['requests'][$id]['status'] = 'cancelled';
            foreach ($state['posts'] as &$post) {
                if ($post['event'] === $id) {
                    $post['status'] = 'withdrawn';
                    $post['photo'] = '';
                }
            }
            unset($post);
            return 'Venue request cancelled.';
        }
        throw new DomainException('That request cannot be changed in its current state.');
    }

    public function roomBookings(array $state, array $request, string $id): array
    {
        return array_filter($state['requests'], static fn ($event, $eventId) => $id !== $eventId
            && $event['status'] === 'approved'
            && $event['date'] === $request['date']
            && mb_strtolower(trim($event['venue'])) === mb_strtolower(trim($request['venue'])), ARRAY_FILTER_USE_BOTH);
    }

    private function roomConflicts(array $state, array $request, string $id): array
    {
        return array_filter($this->roomBookings($state, $request, $id),
            static fn ($event) => $event['start'] < $request['end'] && $event['end'] > $request['start']);
    }

    private function moderatePost(array &$state, string $id, array $input): string
    {
        $current = $state['posts'][$id]['status'] ?? null;
        $action = $input['decision'] ?? null;
        if (! in_array($current, ['published', 'hidden'], true)
            || ! in_array($action, ['published', 'hidden', 'removed'], true) || $action === $current) {
            throw new DomainException('That post cannot be changed.');
        }
        $this->requireApproved($state, $state['posts'][$id]['event']);
        $state['posts'][$id]['status'] = $action;
        if ($action === 'removed') {
            $state['posts'][$id]['photo'] = '';
        }
        return 'Post ' . $action . '.';
    }

    private function reportPost(array &$state, string $id, array $input): string
    {
        $post = $state['posts'][$id] ?? null;
        if (($post['status'] ?? null) !== 'published') {
            throw new DomainException('Select a published post.');
        }
        $this->requireApproved($state, $post['event']);
        $state['reports'][bin2hex(random_bytes(16))] = [
            'post' => $post['title'], 'message' => $this->text($input, 'reason', 1000, true, 'Report reason'),
            'status' => 'open',
        ];
        return 'Post reported.';
    }

    private function resolveReport(array &$state, string $id): string
    {
        if (($state['reports'][$id]['status'] ?? null) !== 'open') {
            throw new DomainException('That report is no longer open.');
        }
        $state['reports'][$id]['status'] = 'resolved';
        return 'Report resolved.';
    }

    private function register(array &$state, string $id, array $input): string
    {
        $this->requireApproved($state, $id);
        $student = $this->text($input, 'student', 60, true, 'Student ID');
        $key = hash('sha256', mb_strtolower($student));
        if (isset($state['registrations'][$id][$key])) {
            throw new DomainException('This student is already registered.');
        }
        $state['students'][$key] = [
            'name' => $this->text($input, 'name', 120, true, 'Full name'),
            'student' => $student,
            'department' => $this->text($input, 'department', 120, true, 'Department'),
        ];
        $paid = ($state['requests'][$id]['payment'] ?? 'free') === 'paid';
        $state['registrations'][$id][$key] = ['pass' => $student, 'payment' => $paid ? 'pending' : 'free'];
        return 'Registration saved. Use your student ID as your check-in code in this preview.';
    }

    private function changePost(array &$state, string $id, string $action, array $input): string
    {
        if ($action === 'withdraw') {
            if (($state['posts'][$id]['status'] ?? null) !== 'published') {
                throw new DomainException('Select a published post.');
            }
            $state['posts'][$id]['status'] = 'withdrawn';
            $state['posts'][$id]['photo'] = '';
            return 'Event post withdrawn.';
        }

        $this->requireApproved($state, $id);
        $photo = $this->text($input, 'photo', 2048, false);
        if ($photo !== '' && (! filter_var($photo, FILTER_VALIDATE_URL) || parse_url($photo, PHP_URL_SCHEME) !== 'https')) {
            throw new DomainException('Enter a valid HTTPS photo URL.');
        }
        $uploaded = $input['uploaded_photo'] ?? '';
        $title = $this->text($input, 'title', 200);
        $body = $this->text($input, 'body', 4000);
        $account = $this->session->get('campus_account');
        if (($account['role'] ?? null) === 'faculty' && ! empty($state['requests'][$id]['database_id'])) {
            (new EventPosts())->submit((int) $state['requests'][$id]['database_id'], (int) $account['id'], $title, $body, $photo, $uploaded);
            return 'Announcement submitted for admin review.';
        }
        if ($uploaded !== '') {
            $used = array_sum(array_map(static fn ($post) => str_starts_with($post['photo'], 'data:') ? strlen($post['photo']) : 0, $state['posts']));
            if ($used + strlen($uploaded) > 12 * 1024 * 1024) {
                throw new DomainException('The photo storage for this preview is full. Withdraw an old post or use an HTTPS photo link.');
            }
        }
        $state['posts'][bin2hex(random_bytes(16))] = [
            'event' => $id,
            'title' => $title,
            'body' => $body,
            'photo' => $uploaded !== '' ? $uploaded : $photo,
            'status' => 'published',
        ];
        return 'Event post published in this preview.';
    }

    private function checkIn(array &$state, string $id, array $input): string
    {
        $this->requireApproved($state, $id);
        $pass = $this->text($input, 'pass', 128);
        $key = hash('sha256', $pass);
        if (isset($state['attendance'][$id][$key])) {
            return 'This pass has already checked in.';
        }
        $state['attendance'][$id][$key] = ['code' => $pass, 'time' => date('Y-m-d H:i:s')];
        return 'Pass checked in.';
    }

    private function saveProfile(array &$state, array $input): string
    {
        $profile = [
            'name' => $this->text($input, 'name', 120, true, 'Full name'),
            'staff' => $this->text($input, 'staff', 60, true, 'Staff ID'),
            'department' => $this->text($input, 'department', 120),
        ];
        $account = $this->session->get('campus_account');
        if (($account['role'] ?? null) === 'faculty') {
            (new AccountModel())->updateFacultyProfile((int) $account['id'], $profile['name'], $profile['staff'], $profile['department']);
            $account['name'] = $profile['name'];
            $this->session->set('campus_account', $account);
        }
        $state['profile'] = $profile;
        return 'Faculty profile saved.';
    }

    private function saveReminders(array &$state, array $input): string
    {
        $days = $input['days'] ?? [];
        $days = is_array($days) ? array_filter($days, static fn ($day) => in_array($day, ['1', '2', '3', '4', '5', '6', '7'], true)) : [];
        $state['days'] = array_values(array_unique(array_map('intval', $days)));
        return 'Reminder timing saved.';
    }

    private function requireApproved(array $state, string $id): void
    {
        if (($state['requests'][$id]['status'] ?? null) !== 'approved') {
            throw new DomainException('Select an approved venue request.');
        }
    }

    private function text(array $input, string $name, int $max, bool $required = true, ?string $label = null): string
    {
        $value = is_string($input[$name] ?? null) ? trim($input[$name]) : '';
        if (mb_strlen($value) > $max || ($required && $value === '')) {
            throw new DomainException(($label ?? ucfirst($name)) . " must be " . ($required ? '1 to ' : 'at most ') . "$max characters.");
        }
        return $value;
    }
}
