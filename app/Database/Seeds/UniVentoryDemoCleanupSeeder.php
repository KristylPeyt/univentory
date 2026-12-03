<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;
use RuntimeException;
use Throwable;

final class UniVentoryDemoCleanupSeeder extends Seeder
{
    public function run(): void
    {
        $preview = getenv('UNIVENTORY_DEMO_PREVIEW') === '1';
        $db = $this->db;
        if (! $db->transException(true)->transBegin()) throw new RuntimeException('Could not start demo cleanup.');
        try {
            $labels = UniVentoryDemoSeeder::ACCOUNTS;
            $users = $db->table('users')->whereIn('email', array_map(static fn ($label) => $label . UniVentoryDemoSeeder::DOMAIN, $labels))
                ->get()->getResultArray();
            foreach ($users as $user) {
                $label = explode('@', $user['email'])[0];
                if ($user['full_name'] !== UniVentoryDemoSeeder::PREFIX . ucwords(str_replace('-', ' ', $label))) {
                    throw new RuntimeException('A demo login address belongs to a different account. Cleanup stopped.');
                }
            }
            $userIds = array_column($users, 'id');
            $organizer = array_column($users, 'id', 'email')['organizer' . UniVentoryDemoSeeder::DOMAIN] ?? null;
            $titles = UniVentoryDemoSeeder::requestTitles();
            $requests = $db->table('venue_requests')->whereIn('workflow_key', array_keys($titles))->get()->getResultArray();
            $eventIds = [];
            foreach ($requests as $request) {
                if ($request['title'] !== $titles[$request['workflow_key']] || $request['requester_id'] != $organizer) {
                    throw new RuntimeException('A demo request was changed. Cleanup stopped.');
                }
                if ($request['event_id'] !== null) {
                    $event = $db->table('events')->select('title')->where('id', $request['event_id'])->get()->getRowArray();
                    if (($event['title'] ?? null) !== $request['title']) throw new RuntimeException('A linked demo event was changed.');
                    $eventIds[] = $request['event_id'];
                }
            }
            $students = $userIds ? array_column($db->table('student_profiles')->whereIn('user_id', $userIds)->get()->getResultArray(), 'id') : [];
            $receipts = [];
            if ($students && $eventIds) {
                $registrations = $db->table('event_registrations')->whereIn('event_id', $eventIds)->whereIn('student_id', $students)->get()->getResultArray();
                $knownReceipts = [UniVentoryDemoSeeder::receiptName(1, 'student-tech'), UniVentoryDemoSeeder::receiptName(5, 'student-business'),
                    UniVentoryDemoSeeder::receiptName(11, 'student-tech')];
                foreach ($registrations as $registration) {
                    if ($registration['receipt_path'] === null) continue;
                    if (! in_array($registration['receipt_path'], $knownReceipts, true)) {
                        throw new RuntimeException('A demo registration has a receipt outside the seeded set. Cleanup stopped.');
                    }
                    $receipts[] = $registration['receipt_path'];
                }
                $db->table('event_registrations')->whereIn('id', array_column($registrations, 'id') ?: [0])->delete();
                $db->table('event_attendance')->whereIn('event_id', $eventIds)->whereIn('student_id', $students)->delete();
            }
            if ($userIds && $eventIds) {
                $db->table('faculty_event_attendance')->whereIn('event_id', $eventIds)->whereIn('faculty_id', $userIds)->delete();
                $db->table('event_feedback')->whereIn('event_id', $eventIds)->whereIn('submitted_by', $userIds)->delete();
            }
            $this->deleteParents('venue_requests', array_column($requests, 'id'));
            $this->deleteParents('events', $eventIds);
            $db->table('announcements')->whereIn('title', UniVentoryDemoSeeder::announcementTitles())
                ->like('body', 'Published by the UniVentory demonstration office. ', 'after')->delete();
            if ($userIds) {
                $db->table('notification_reads')->whereIn('user_id', $userIds)->delete();
                $db->table('reminder_preferences')->whereIn('user_id', $userIds)->delete();
                $profiles = array_column($db->table('faculty_profiles')->whereIn('user_id', $userIds)->get()->getResultArray(), 'id');
                $this->deleteParents('faculty_profiles', $profiles);
                $this->deleteParents('student_profiles', $students);
                $this->deleteParents('users', $userIds);
            }
            if ($preview) {
                $db->transRollback();
                echo 'Preview complete. No records or files were removed.' . PHP_EOL;
                return;
            }
            if (! $db->transStatus() || ! $db->transCommit()) throw new RuntimeException('Demo cleanup was not saved.');
        } catch (Throwable $error) {
            $db->transRollback();
            throw $error;
        }
        foreach ($receipts as $receipt) {
            $path = WRITEPATH . 'uploads/receipts/' . $receipt;
            if (is_file($path)) unlink($path);
        }
        $login = WRITEPATH . UniVentoryDemoSeeder::LOGIN_FILE;
        if ($userIds && is_file($login)) unlink($login);
    }

    private function deleteParents(string $table, array $ids): void
    {
        if (! $ids) return;
        $references = $this->db->query(
            "SELECT TABLE_NAME AS child_table, COLUMN_NAME AS child_column FROM information_schema.KEY_COLUMN_USAGE
             WHERE REFERENCED_TABLE_SCHEMA = DATABASE() AND TABLE_SCHEMA = DATABASE()
             AND REFERENCED_TABLE_NAME = ? AND REFERENCED_COLUMN_NAME = 'id'", [$table]
        )->getResultArray();
        foreach ($references as $reference) {
            if ($this->db->table($reference['child_table'])->whereIn($reference['child_column'], $ids)->countAllResults()) {
                throw new RuntimeException('Other records reference demo ' . $table . '. Cleanup stopped.');
            }
        }
        $this->db->table($table)->whereIn('id', $ids)->delete();
    }
}
