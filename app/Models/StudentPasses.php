<?php

namespace App\Models;

use CodeIgniter\Database\Exceptions\DatabaseException;
use Config\Database;
use DomainException;

final class StudentPasses
{
    public static function configured(): bool
    {
        return strlen((string) env('univentory.passKey', '')) >= 32;
    }

    public function register(int $userId, int $eventId): void
    {
        if (! self::configured()) {
            throw new DomainException('QR registration is awaiting configuration.');
        }
        $db = Database::connect();
        $student = $db->table('student_profiles s')->select('s.id')
            ->join('users u', 'u.id = s.user_id')
            ->where(['s.user_id' => $userId, 'u.role' => 'student', 'u.account_status' => 'approved'])->get()->getRowArray();
        if ($student === null) {
            throw new DomainException('A student profile is required to register.');
        }
        $event = (new CampusCatalog())->event($eventId, ['id' => $userId, 'role' => 'student']);
        if ($event === null || ($event['ends_at'] ?? $event['starts_at']) < date('Y-m-d H:i:s')) {
            throw new DomainException('Registration is closed for this event.');
        }
        $studentId = (int) $student['id'];
        $fee = $event['fee'];
        $table = $db->table('event_registrations');
        $registration = ['event_id' => $eventId, 'student_id' => $studentId];
        if ($table->where($registration)->countAllResults() > 0) {
            return;
        }
        try {
            $saved = $table->insert($registration + [
                'fee_due' => $fee, 'payment_status' => (float) $fee > 0 ? 'pending' : 'free',
                'registered_at' => date('Y-m-d H:i:s'),
            ]);
            if (! $saved && $table->where($registration)->countAllResults() === 0) {
                throw new DomainException('Registration could not be saved. Try again.');
            }
        } catch (DatabaseException $error) {
            if ((int) $error->getCode() !== 1062 || $table->where($registration)->countAllResults() === 0) {
                throw $error;
            }
        }
    }

    public function pass(int $userId, int $eventId): ?array
    {
        if (! self::configured()) {
            return null;
        }
        $query = Database::connect()->table('event_registrations r')
            ->select('r.student_id, r.payment_status, r.fee_due, e.title, e.starts_at, e.venue')
            ->select(PaymentReceipts::STATUS . ' AS receipt_status', false)
            ->join('student_profiles s', 's.id = r.student_id')->join('events e', 'e.id = r.event_id')
            ->join('venue_requests v', 'v.event_id = e.id', 'left')
            ->where(['s.user_id' => $userId, 'r.event_id' => $eventId, 'e.status' => 'approved']);
        $row = (new PublicationAudience())->filter($query, 'v', ['id' => $userId, 'role' => 'student'])->get()->getRowArray();
        if ($row === null) {
            return null;
        }
        return $row + ['token' => $this->studentToken((int) $row['student_id'])];
    }

    public function studentAccount(int $userId): ?array
    {
        $profile = Database::connect()->table('student_profiles s')
            ->select('s.id, s.student_number, s.department, u.email')
            ->join('users u', 'u.id = s.user_id')
            ->where('s.user_id', $userId)->get()->getRowArray();

        if ($profile !== null && self::configured()) {
            $profile['token'] = $this->studentToken((int) $profile['id']);
        }
        return $profile;
    }

    private function studentToken(int $studentId): string
    {
        return 'UVS-' . $studentId . '-' . $this->signature('student:' . $studentId);
    }

    public function identifyStudent(string $pass): array
    {
        $student = Database::connect()->table('student_profiles s')->select('u.id, u.full_name')
            ->join('users u', 'u.id = s.user_id')
            ->where(['s.id' => $this->personalTokenId($pass), 'u.role' => 'student', 'u.account_status' => 'approved'])->get()->getRowArray();
        if ($student === null) {
            throw new DomainException('This student account is unavailable.');
        }
        return $student;
    }

    private function personalTokenId(string $pass): int
    {
        if (! self::configured() || ! preg_match('/^UVS-([1-9][0-9]{0,9})-[a-f0-9]{40}$/D', $pass, $matches)
            || ! hash_equals($this->studentToken((int) $matches[1]), $pass)) {
            throw new DomainException('Use a valid personal student QR code.');
        }
        return (int) $matches[1];
    }

    public function checkIn(int $eventId, int $actor, string $pass): string
    {
        $db = Database::connect();
        if ($db->table('venue_requests')->where(['event_id' => $eventId, 'requester_id' => $actor, 'status' => 'approved'])->countAllResults() !== 1) {
            throw new DomainException('Select an approved event you manage.');
        }
        $lookup = $db->table('event_registrations r')->select('r.student_id, u.id AS user_id')
            ->join('events e', 'e.id = r.event_id')
            ->join('student_profiles s', 's.id = r.student_id')
            ->join('users u', 'u.id = s.user_id')
            ->where(['r.event_id' => $eventId, 'e.status' => 'approved', 'u.role' => 'student', 'u.account_status' => 'approved']);

        if (str_starts_with($pass, 'UVS-')) {
            $lookup->where('r.student_id', $this->personalTokenId($pass));
        } elseif (preg_match('/^UV-[a-f0-9]{40}$/D', $pass)) {
            $lookup->where('r.pass_token_hash', hash('sha256', $pass));
        } else {
            throw new DomainException('Use the student’s account QR or event pass.');
        }

        $registration = $lookup->get()->getRowArray();
        if ($registration === null) {
            throw new DomainException('This student is not registered for the selected event. Students register from Event Details in their own account.');
        }
        if ((new CampusCatalog())->event($eventId, ['id' => (int) $registration['user_id'], 'role' => 'student']) === null) {
            throw new DomainException('This student is not eligible for the selected event.');
        }
        $identity = ['event_id' => $eventId, 'student_id' => $registration['student_id']];
        if ($db->table('event_attendance')->where($identity)->countAllResults() > 0) {
            return 'This student is already checked in.';
        }
        if ($db->table('event_posts')->where(['event_id' => $eventId, 'status' => 'published'])->countAllResults() === 0) {
            throw new DomainException('Attendance is unavailable until an event post is published.');
        }
        $now = date('Y-m-d H:i:s');
        if ($db->table('events')->where('id', $eventId)->where('starts_at <=', $now)
            ->where('COALESCE(ends_at, starts_at) >=', $now)->countAllResults() === 0) {
            throw new DomainException('Attendance is available during the scheduled event.');
        }
        try {
            $saved = $db->table('event_attendance')->insert($identity + [
                'checked_in_by' => $actor,
                'check_in_method' => 'event_pass', 'checked_in_at' => $now,
            ]);
            if (! $saved) {
                $error = $db->error();
                if ((int) $error['code'] === 1062) {
                    return 'This student is already checked in.';
                }
                throw new DomainException('Attendance could not be saved. Try again.');
            }
        } catch (DatabaseException $error) {
            if ((int) $error->getCode() === 1062) {
                return 'This student is already checked in.';
            }
            throw $error;
        }
        return 'Student checked in.';
    }

    public function facultyAttendance(int $eventId): array
    {
        return Database::connect()->table('faculty_event_attendance a')->select('u.full_name AS code, a.checked_in_at AS time')
            ->join('users u', 'u.id = a.faculty_id')->where('a.event_id', $eventId)->orderBy('a.checked_in_at', 'DESC')->get()->getResultArray();
    }

    public function history(array $account, array $events): array
    {
        $visible = array_column($events, null, 'id');
        if ($visible === [] || ! in_array($account['role'], ['student', 'faculty'], true)) return [];
        $db = Database::connect();
        $query = $account['role'] === 'faculty'
            ? $db->table('faculty_event_attendance a')->where('a.faculty_id', $account['id'])
            : $db->table('event_attendance a')->join('student_profiles s', 's.id = a.student_id')->where('s.user_id', $account['id']);
        return array_map(static fn ($row) => $visible[$row['event_id']] + $row, $query->select('a.event_id, a.checked_in_at')
            ->whereIn('a.event_id', array_keys($visible))->orderBy('a.checked_in_at', 'DESC')->orderBy('a.event_id', 'DESC')->get()->getResultArray());
    }

    public function attendance(int $eventId): array
    {
        return Database::connect()->table('event_attendance a')->select('u.full_name AS code, a.checked_in_at AS time')
            ->join('student_profiles s', 's.id = a.student_id')->join('users u', 'u.id = s.user_id')
            ->where('a.event_id', $eventId)->orderBy('a.checked_in_at', 'DESC')->get()->getResultArray();
    }

    public function registrations(int $eventId): array
    {
        return Database::connect()->table('event_registrations r')->select('u.full_name, r.payment_status, a.id AS attendance_id')
            ->join('student_profiles s', 's.id = r.student_id')->join('users u', 'u.id = s.user_id')
            ->join('event_attendance a', 'a.event_id = r.event_id AND a.student_id = r.student_id', 'left')
            ->where('r.event_id', $eventId)->orderBy('u.full_name')->get()->getResultArray();
    }

    public function registeredEventIds(int $userId): array
    {
        $rows = Database::connect()->table('event_registrations r')->select('r.event_id')
            ->join('student_profiles s', 's.id = r.student_id')->where('s.user_id', $userId)->get()->getResultArray();
        return array_column($rows, 'event_id');
    }

    private function signature(string $payload): string
    {
        $secret = (string) env('univentory.passKey', '');
        if (strlen($secret) < 32) {
            throw new DomainException('Event passes are awaiting configuration.');
        }
        return substr(hash_hmac('sha256', $payload, $secret), 0, 40);
    }
}
