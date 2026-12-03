<?php

namespace App\Database\Seeds;

use App\Models\EventFeedback;
use CodeIgniter\Database\Seeder;
use Config\CampusDepartments;
use DateTimeImmutable;
use RuntimeException;
use Throwable;

final class UniVentoryDemoSeeder extends Seeder
{
    public const PREFIX = '[Demo] ';
    public const DOMAIN = '@univentory-demo.invalid';
    public const ACCOUNTS = ['admin', 'organizer', 'faculty', 'student-tech', 'student-business', 'student-health'];
    public const LOGIN_FILE = 'uploads/univentory-demo-login.txt';

    public static function workflowKey(int $index): string
    {
        return substr(hash('sha256', 'UniVentoryDemo/v1/request/' . $index), 0, 32);
    }

    public static function requestTitles(): array
    {
        $titles = [];
        foreach (self::PROGRAMS as $index => $program) $titles[self::workflowKey($index)] = self::PREFIX . $program[0];
        return $titles;
    }

    public static function announcementTitles(): array
    {
        return array_map(static fn ($row) => self::PREFIX . $row[0], self::ANNOUNCEMENTS);
    }

    private const PROGRAMS = [
        ['University Foundation Week', 'University', 'Founder’s Hall', 140, 0, 'all', null, -36, 'A campus heritage exhibit, student-led performances, and a recognition ceremony for outstanding university volunteers.'],
        ['Technology Innovation Summit', 'Technology', 'Innovation Auditorium', 120, 250, 'all', 4, -16, 'Faculty and industry guests lead practical talks on accessible software and student teams present working prototypes.'],
        ['University Intramurals', 'Sports', 'Covered Sports Pavilion', 180, 0, 'student', null, -9, 'Intercollege team matches, a sportsmanship briefing, and a final recognition program for players and volunteers.'],
        ['Career and Internship Fair', 'Career', 'Career Commons', 150, 0, 'student', null, 0, 'Students meet participating employers, attend a résumé clinic, and learn about internship expectations and application timelines.'],
        ['Cybersecurity Awareness Seminar', 'Technology', 'Technology Lecture Room', 90, 0, 'all', 4, 4, 'A practical session on account protection, suspicious messages, and responsible reporting, followed by a short question period.'],
        ['Research and Innovation Congress', 'Research', 'Research Conference Hall', 160, 350, 'all', null, 12, 'Student researchers present posters and short talks followed by moderated feedback from faculty panels.'],
        ['University Christmas Celebration', 'Culture', 'University Courtyard', 200, 0, 'all', null, 18, 'College organizations perform short musical numbers and recognize the volunteers behind the campus outreach drive.'],
        ['Student Leadership Summit', 'Leadership', 'Leadership Center', 110, 100, 'student', null, 24, 'Organization officers practice meeting facilitation, plan inclusive activities, and share strategies for campus collaboration.'],
        ['Mental Health Awareness Symposium', 'Wellbeing', 'Wellness Seminar Hall', 100, 0, 'all', 0, 34, 'Guidance staff discuss campus support resources, healthy study routines, and ways to support classmates.'],
        ['Entrepreneurship and Business Expo', 'Business', 'Business Exhibit Hall', 130, 150, 'all', 2, 41, 'Student teams exhibit product prototypes, present their plans to mentors, and receive structured feedback.'],
        ['Campus Clean-Up Drive', 'Service', 'North Campus Assembly Area', 50, 0, 'all', null, -37, 'Volunteer groups collect and sort litter while facilitators demonstrate campus waste segregation.'],
        ['Web Development Workshop', 'Technology', 'Web Applications Lab', 35, 180, 'all', 4, -16, 'Participants build a responsive portfolio page and practice accessible form design in a guided computer lab.'],
        ['Mobile App Development Bootcamp', 'Technology', 'Mobile Computing Lab', 32, 300, 'student', 4, 4, 'Small teams prototype a campus utility app, run a usability check, and present a short working demonstration.'],
        ['Programming Competition', 'Technology', 'Computing Challenge Lab', 48, 0, 'student', 4, 12, 'Teams solve timed programming problems, compare approaches, and receive a walkthrough after the round.'],
        ['Tree Planting Activity', 'Environment', 'Campus Sustainability Garden', 60, 0, 'all', null, 0, 'Pairs prepare planting beds, plant native seedlings, and record maintenance responsibilities for future visits.'],
        ['Student Organization Orientation', 'Leadership', 'Student Services Hall', 80, 0, 'student', null, 5, 'New members meet campus organization advisers and learn procedures for project proposals, budgets, and meeting spaces.'],
        ['Digital Literacy Training', 'Learning', 'Faculty Learning Lab', 35, 0, 'faculty', null, 18, 'Faculty practice organizing shared class materials, simplifying document workflows, and checking the accessibility of handouts.'],
        ['Photography Workshop', 'Arts', 'Media Arts Studio', 28, 120, 'all', 1, 25, 'Participants explore framing, natural light, and responsible photo sharing, then complete a guided campus photo exercise.'],
        ['Community Outreach Program', 'Service', 'Community Extension Center', 65, 0, 'all', null, 34, 'Volunteers prepare learning kits, practice a short reading session, and plan follow-up activities with extension staff.'],
        ['Christmas Donation Drive', 'Service', 'Student Affairs Collection Desk', 65, 0, 'all', null, 18, 'Campus volunteers receive, inventory, and sort donations before handing them over to the university extension team.'],
        ['Intercollege Debate Forum', 'Leadership', 'Debate Practice Hall', 70, 0, 'all', 6, 6, 'A moderated forum lets students practice evidence-based arguments and receive feedback from adjudicators.'],
        ['Maritime Safety Skills Workshop', 'Learning', 'Maritime Training Room', 32, 0, 'all', 5, 8, 'Instructors demonstrate equipment checks and lead small-group discussions about safe training practices.'],
    ];

    private const ANNOUNCEMENTS = [
        ['Final Examination Schedule', 'student', null, 0, 'Check your course portal for room assignments and exam times. Bring your validated ID and arrive 15 minutes before the exam.'],
        ['Christmas Break Advisory', 'all', null, -1, 'Campus services will operate on a reduced schedule during the break. Confirm office hours before traveling for enrollment or document requests.'],
        ['Next Semester Enrollment', 'student', null, -2, 'Review your study plan with your adviser. Prepare your clearance and check the registrar’s enrollment portal for your assigned window.'],
        ['University Library Operating Hours', 'all', null, -3, 'The main library is open weekdays from 8:00 AM to 6:00 PM during the exam period. Reserve group study rooms at the circulation desk.'],
        ['Student ID Validation Reminder', 'student', null, -5, 'Visit Student Services with your current ID and enrollment confirmation to update your validation sticker before campus check-in.'],
        ['Scholarship Application Window', 'student', null, -9, 'Prepare your application form and current grade report. The scholarship desk can help you check which supporting documents apply.'],
        ['Campus Maintenance Advisory', 'all', null, 0, 'The north walkway will be temporarily closed during scheduled repairs. Follow signs and use the covered passage beside the library.'],
        ['Faculty Consultation Schedule', 'faculty', 4, -2, 'Update your posted consultation hours in the faculty office and tell your classes where they can request an appointment.'],
        ['University Holiday Service Hours', 'all', null, -16, 'Administrative offices will follow adjusted holiday hours. Check each office’s posted schedule before requesting in-person services.'],
        ['Student Organization Registration Deadline', 'student', 1, -7, 'Organization officers should prepare the updated officer list, adviser endorsement, and activity plan before submitting their renewal.'],
    ];

    public function run(): void
    {
        if (! extension_loaded('gd')) throw new RuntimeException('Enable PHP GD to create the local demo posters.');
        $db = $this->db;
        $today = new DateTimeImmutable('today');
        $now = date('Y-m-d H:i:s');
        $credentials = $newFiles = [];
        if (! $db->transException(true)->transBegin()) throw new RuntimeException('Could not start the seed transaction.');
        try {
            $accounts = $this->accounts($now, $credentials);
            $eventIds = [];
            foreach (self::PROGRAMS as $index => [$title, $category, $room, $capacity, $fee, $audience, $department, $offset, $description]) {
                $key = self::workflowKey($index);
                $existing = $db->table('venue_requests')->where('workflow_key', $key)->get()->getRowArray();
                if ($existing !== null) {
                    if ($existing['title'] !== self::PREFIX . $title || (int) $existing['requester_id'] !== $accounts['organizer']) {
                        throw new RuntimeException('A demo request key is already in use by another record.');
                    }
                    $eventIds[$index] = $existing['event_id'];
                    continue;
                }
                $day = $today->modify(sprintf('%+d days', $offset));
                $start = $offset === 0 ? date('Y-m-d H:i:s', strtotime('-1 hour'))
                    : $day->setTime(9 + ($index % 4), 0)->format('Y-m-d H:i:s');
                $end = (new DateTimeImmutable($start))->modify('+3 hours')->format('Y-m-d H:i:s');
                $status = $index < 20 ? 'approved' : ($index === 20 ? 'pending' : 'declined');
                $host = $department === null ? CampusDepartments::ALL : CampusDepartments::NAMES[$department];
                $venue = 'Demo ' . $room;
                $event = ['title' => self::PREFIX . $title, 'description' => $description, 'venue' => $venue,
                    'starts_at' => $start, 'ends_at' => $end, 'fee' => $fee, 'status' => $status];
                $eventId = $status === 'approved' ? $this->insert('events', $event + ['category' => $category,
                    'featured' => in_array($index, [3, 4, 5, 12, 14], true) ? 1 : 0]) : null;
                $eventIds[$index] = $eventId;
                $reviewed = min($now, $day->modify('-7 days')->setTime(10, 0)->format('Y-m-d H:i:s'));
                $this->insert('venue_requests', $event + [
                    'workflow_key' => $key, 'event_id' => $eventId, 'requester_id' => $accounts['organizer'],
                    'reviewer_id' => $status === 'pending' ? null : $accounts['admin'],
                    'request_type' => $index < 10 || $index === 20 ? 'event' : 'activity',
                    'department' => $host, 'audience' => $audience, 'audience_department' => $department === null ? null : $host,
                    'purpose' => 'Demonstrate campus scheduling and participation.',
                    'expected_attendance' => $capacity, 'created_at' => $reviewed,
                    'reviewed_at' => $status === 'pending' ? null : $reviewed,
                    'review_note' => $status === 'declined' ? 'The proposed setup needs additional equipment and a revised floor plan.' : null,
                    'payment_deadline' => $fee > 0 ? $day->modify('-1 day')->format('Y-m-d') : null,
                    'poster_data' => 'data:image/png;base64,' . base64_encode($this->poster($index, $title, $category, $start, $venue, $fee > 0 ? 'PHP ' . $fee : 'FREE')),
                ]);
            }
            foreach (self::ANNOUNCEMENTS as [$title, $audience, $department, $offset, $body]) {
                $title = self::PREFIX . $title;
                if (! $db->table('announcements')->where('title', $title)->countAllResults()) {
                    $this->insert('announcements', ['title' => $title, 'body' => "Published by the UniVentory demonstration office. " . $body,
                        'published_at' => min($now, $today->modify(sprintf('%+d days', $offset))->setTime(8, 0)->format('Y-m-d H:i:s')),
                        'audience' => $audience, 'audience_department' => $department === null ? null : CampusDepartments::NAMES[$department]]);
                }
            }
            $this->participation($eventIds, $accounts, $now, $newFiles);
            if ($credentials !== []) {
                $login = WRITEPATH . self::LOGIN_FILE;
                if (file_exists($login) || ! $this->writePrivate($login, implode(PHP_EOL, $credentials) . PHP_EOL)) {
                    throw new RuntimeException('Could not save demo login credentials without overwriting an existing file.');
                }
                $newFiles[] = $login;
            }
            if (! $db->transStatus() || ! $db->transCommit()) throw new RuntimeException('Demo data was not saved.');
        } catch (Throwable $error) {
            $db->transRollback();
            foreach ($newFiles as $path) if (is_file($path)) unlink($path);
            throw $error;
        }
    }

    private function accounts(string $now, array &$credentials): array
    {
        $ids = [];
        $departments = ['organizer' => 4, 'faculty' => 4, 'student-tech' => 4, 'student-business' => 2, 'student-health' => 0];
        foreach (self::ACCOUNTS as $label) {
            $role = str_starts_with($label, 'student-') ? 'student' : ($label === 'admin' ? 'admin' : 'faculty');
            $email = $label . self::DOMAIN;
            $name = self::PREFIX . ucwords(str_replace('-', ' ', $label));
            $user = $this->db->table('users')->where('email', $email)->get()->getRowArray();
            if ($user !== null) {
                if ($user['full_name'] !== $name || $user['role'] !== $role) throw new RuntimeException('Demo login address collision.');
                $ids[$label] = (int) $user['id'];
                continue;
            }
            $password = bin2hex(random_bytes(12));
            $id = $this->insert('users', ['email' => $email, 'full_name' => $name, 'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                'role' => $role, 'account_status' => 'approved', 'created_at' => $now]);
            $ids[$label] = $id;
            $credentials[] = "$email $password";
            if ($role === 'student') {
                $this->insert('student_profiles', ['user_id' => $id, 'first_name' => 'Demo', 'last_name' => substr($label, 8),
                    'email' => $email, 'student_number' => 'DEMO-' . strtoupper($label), 'department' => CampusDepartments::NAMES[$departments[$label]]]);
            } elseif ($role === 'faculty') {
                $this->insert('faculty_profiles', ['user_id' => $id, 'staff_number' => 'DEMO-' . strtoupper($label), 'department' => CampusDepartments::NAMES[$departments[$label]]]);
            }
        }
        return $ids;
    }

    private function participation(array $events, array $accounts, string $now, array &$newFiles): void
    {
        foreach ([
            [0, 'student-tech', 'free', true, 5], [0, 'student-business', 'free', false, null],
            [1, 'student-tech', 'verified', true, 4], [2, 'student-health', 'free', true, 4],
            [3, 'student-health', 'free', false, null], [5, 'student-business', 'pending', false, null],
            [5, 'student-health', 'pending', false, null], [11, 'student-tech', 'verified', true, 5],
        ] as [$index, $label, $payment, $attended, $rating]) {
            if (empty($events[$index])) continue;
            $event = $this->db->table('events')->where('id', $events[$index])->get()->getRowArray();
            $profile = $this->db->table('student_profiles')->where('user_id', $accounts[$label])->get()->getRowArray();
            $keys = ['event_id' => $event['id'], 'student_id' => $profile['id']];
            if (! $this->db->table('event_registrations')->where($keys)->countAllResults()) {
                $fee = (float) $event['fee'];
                $registration = $keys + ['fee_due' => $fee, 'payment_status' => $payment,
                    'registered_at' => min($now, date('Y-m-d H:i:s', strtotime($event['starts_at'] . ' -2 days')))];
                if ($fee > 0 && ($payment === 'verified' || $label === 'student-business')) {
                    $name = self::receiptName($index, $label);
                    $path = WRITEPATH . 'uploads/receipts/' . $name;
                    if (! $this->writePrivate($path, $this->poster($index, 'DEMONSTRATION RECEIPT', 'SAMPLE ONLY', $registration['registered_at'], 'No actual payment', 'PHP ' . $fee))) {
                        throw new RuntimeException('Could not create a synthetic receipt.');
                    }
                    $newFiles[] = $path;
                    $registration += ['receipt_path' => $name, 'receipt_submitted_at' => $registration['registered_at']];
                    if ($payment === 'verified') {
                        $registration += ['payment_reviewed_at' => $registration['registered_at'], 'payment_reviewer_id' => $accounts['admin']];
                    }
                }
                $this->insert('event_registrations', $registration);
            }
            if ($attended && $event['ends_at'] < $now && ! $this->db->table('event_attendance')->where($keys)->countAllResults()) {
                $this->insert('event_attendance', $keys + ['checked_in_by' => $accounts['organizer'], 'check_in_method' => 'event_pass',
                    'checked_in_at' => $event['starts_at']]);
            }
            if ($rating && $event['ends_at'] < $now) $this->feedback($event, $accounts[$label], (int) $profile['id'], $rating, $index);
        }
        foreach ([0, 1, 11] as $index) {
            if (empty($events[$index])) continue;
            $event = $this->db->table('events')->where('id', $events[$index])->get()->getRowArray();
            $keys = ['event_id' => $event['id'], 'faculty_id' => $accounts['faculty']];
            if ($event['ends_at'] < $now && ! $this->db->table('faculty_event_attendance')->where($keys)->countAllResults()) {
                $this->insert('faculty_event_attendance', $keys + ['checked_in_by' => $accounts['organizer'], 'checked_in_at' => $event['starts_at']]);
            }
            if ($event['ends_at'] < $now) $this->feedback($event, $accounts['faculty'], null, 4, $index + 1);
        }
    }

    public static function receiptName(int $index, string $label): string
    {
        return substr(hash('sha256', "UniVentoryDemo/v1/receipt/$index/$label"), 0, 48) . '.png';
    }

    private function feedback(array $event, int $author, ?int $student, int $rating, int $index): void
    {
        $keys = ['event_id' => $event['id'], 'submitted_by' => $author];
        if ($this->db->table('event_feedback')->where($keys)->countAllResults()) return;
        $comments = [
            'The program ran on time and the facilitators were prepared. A short venue map in the event reminder would help first-time attendees.',
            'The material was relevant and well explained. More time for the practical activity would make the session even better.',
            'The venue and registration were easy to find. Improve the microphone setup so questions can be heard from the back.',
        ];
        $answers = [];
        foreach (EventFeedback::QUESTIONS as $key => [, $options]) $answers[$key] = $options[$rating === 5 ? 0 : 1];
        $this->insert('event_feedback', $keys + ['student_id' => $student, 'author_role' => $student === null ? 'faculty' : 'student',
            'reason' => EventFeedback::FEEDBACK_REASONS[$index % 3], 'rating' => $rating, 'answers' => json_encode($answers, JSON_THROW_ON_ERROR),
            'message' => $comments[$index % 3], 'submitted_at' => $event['ends_at']]);
    }

    private function insert(string $table, array $data): int
    {
        if (! $this->db->table($table)->insert($data)) throw new RuntimeException("Could not insert demo data into $table.");
        return (int) $this->db->insertID();
    }

    private function writePrivate(string $path, string $contents): bool
    {
        $directory = dirname($path);
        if (! is_dir($directory) && ! mkdir($directory, 0700, true) && ! is_dir($directory)) return false;
        $file = @fopen($path, 'xb');
        if ($file === false) return false;
        $written = fwrite($file, $contents);
        fclose($file);
        if ($written === strlen($contents)) return true;
        unlink($path);
        return false;
    }

    private function poster(int $index, string $title, string $category, string $date, string $venue, string $fee): string
    {
        $image = imagecreatetruecolor(900, 620);
        $palettes = [[38,61,80], [18,89,90], [102,56,89], [35,67,115], [115,68,44], [60,81,52]];
        [$r, $g, $b] = $palettes[$index % count($palettes)];
        $background = imagecolorallocate($image, $r, $g, $b);
        $accent = imagecolorallocate($image, min(255, $r + 68), min(255, $g + 66), min(255, $b + 74));
        $light = imagecolorallocate($image, 238, 248, 255);
        imagefilledrectangle($image, 0, 0, 900, 620, $background);
        imagefilledrectangle($image, 56, 158, 152, 165, $accent);
        if ($index % 2 === 0) {
            for ($i = 0; $i < 4; $i++) imageellipse($image, 850, 69, 280 - $i * 35, 280 - $i * 35, $accent);
        } else {
            for ($i = 0; $i < 5; $i++) imageline($image, 670 + $i * 34, 0, 900, 205 - $i * 28, $accent);
        }
        $font = (getenv('WINDIR') ?: 'C:/Windows') . '/Fonts/arialbd.ttf';
        if (! is_file($font)) $font = '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf';
        $draw = static function (string $line, int $size, int $y) use ($image, $light, $font): void {
            if (is_file($font) && function_exists('imagettftext')) {
                imagettftext($image, $size, 0, 56, $y, $light, $font, $line);
            } else {
                imagestring($image, 5, 56, $y - 15, $line, $light);
            }
        };
        $draw('UNIVENTORY / DEMONSTRATION', 17, 84);
        $draw(strtoupper($category), 19, 138);
        $y = 238;
        foreach (explode("\n", wordwrap($title, 25, "\n", true)) as $line) {
            $draw($line, 38, $y);
            $y += 62;
        }
        $draw(date('M j, Y  |  g:i A', strtotime($date)), 19, 474);
        $draw($venue, 17, 510);
        $draw($fee, 18, 548);
        ob_start();
        imagepng($image, null, 6);
        return (string) ob_get_clean();
    }
}
