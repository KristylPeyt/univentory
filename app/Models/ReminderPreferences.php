<?php

namespace App\Models;

use Config\Database;
use DomainException;
use Throwable;

final class ReminderPreferences
{
    public function days(int $userId): array
    {
        $rows = Database::connect()->table('reminder_preferences')->select('days_before')
            ->where('user_id', $userId)->orderBy('days_before')->get()->getResultArray();
        return array_map('intval', array_column($rows, 'days_before'));
    }

    public function save(int $userId, mixed $input): void
    {
        $input ??= [];
        if (! is_array($input) || array_filter($input, static fn ($day) => ! in_array($day, ['1', '2', '3', '4', '5', '6', '7'], true))) {
            throw new DomainException('Choose valid reminder days.');
        }
        $db = Database::connect();
        $db->transBegin();
        try {
            // Serialize replacements even when there are no preference rows.
            $owner = $db->query("SELECT id FROM users WHERE id = ? AND role = 'faculty' FOR UPDATE", [$userId])->getRowArray();
            if ($owner === null) {
                throw new DomainException('Only faculty can save reminder preferences.');
            }
            $table = $db->table('reminder_preferences');
            $table->where('user_id', $userId)->delete();
            $rows = array_map(static fn ($day) => ['user_id' => $userId, 'days_before' => (int) $day], array_unique($input));
            if ($rows !== []) {
                $table->insertBatch(array_values($rows));
            }
            if (! $db->transStatus() || ! $db->transCommit()) {
                throw new DomainException('Reminder preferences could not be saved. Try again.');
            }
        } catch (Throwable $error) {
            $db->transRollback();
            throw $error;
        }
    }
}
