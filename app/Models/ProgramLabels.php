<?php

namespace App\Models;

use CodeIgniter\Database\Exceptions\DatabaseException;
use Config\Database;
use DomainException;

final class ProgramLabels
{
    public static function available(): bool
    {
        $db = Database::connect();
        return $db->tableExists('program_labels') && $db->fieldExists('label_id', 'venue_requests');
    }

    public function all(): array
    {
        if (! self::available()) {
            return [];
        }
        return Database::connect()->table('program_labels')->orderBy('program_type')->orderBy('name')->get()->getResultArray();
    }

    public function save(mixed $id, mixed $type, mixed $name): void
    {
        if (! self::available()) {
            throw new DomainException('Program labels are awaiting the database update.');
        }

        $name = is_string($name) ? trim($name) : '';
        if (! in_array($type, ['event', 'activity'], true) || $name === '' || mb_strlen($name) > 100) {
            throw new DomainException('Choose a type and enter a label name up to 100 characters.');
        }
        $table = Database::connect()->table('program_labels');
        try {
            if ($id === null || $id === '') {
                $table->insert(['program_type' => $type, 'name' => $name]);
                return;
            }
            $row = $table->where('id', (int) $id)->get()->getRowArray();
            if ($row === null || $row['program_type'] !== $type) {
                throw new DomainException('Select a valid label to rename.');
            }
            $table->where('id', (int) $id)->update(['name' => $name]);
        } catch (DatabaseException $error) {
            if ((int) $error->getCode() === 1062) {
                throw new DomainException('That label already exists for this type.');
            }
            throw $error;
        }
    }
}
