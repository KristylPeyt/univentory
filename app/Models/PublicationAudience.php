<?php

namespace App\Models;

use CodeIgniter\Database\BaseBuilder;
use Config\CampusDepartments;
use Config\Database;
use DomainException;

final class PublicationAudience
{
    public const ROLES = ['all' => 'Students and faculty', 'student' => 'Students only', 'faculty' => 'Faculty only'];

    public function validate(array $input, ?string $existingDepartment = null): array
    {
        $audience = $input['audience'] ?? 'all';
        $department = $input['audience_department'] ?? '';
        if (! is_string($audience) || ! isset(self::ROLES[$audience])) {
            throw new DomainException('Choose a valid audience.');
        }
        if (! is_string($department)
            || ($department !== '' && $department !== $existingDepartment && ! in_array($department, CampusDepartments::NAMES, true))) {
            throw new DomainException('Choose an audience department from the list.');
        }
        return ['audience' => $audience, 'audience_department' => $department === '' ? null : $department];
    }

    public function filter(BaseBuilder $query, string $table, ?array $account): BaseBuilder
    {
        $role = $account['role'] ?? null;
        if ($role === null || $role === 'admin') {
            return $query;
        }

        $db = Database::connect();
        $id = (int) $account['id'];
        $profile = $role === 'faculty'
            ? $db->table('faculty_profiles')->select('department')->where('user_id', $id)->get()->getRowArray()
            : null;
        $profile ??= $db->table('student_profiles')->select('department')->where('user_id', $id)->get()->getRowArray();
        $department = trim($profile['department'] ?? '');
        if ($department === '' && $role === 'faculty' && (int) (session()->get('campus_account')['id'] ?? 0) === $id) {
            $department = trim(session()->get('faculty_preview')['profile']['department'] ?? '');
        }

        $query->groupStart()->whereIn($table . '.audience', ['all', $role])->orWhere($table . '.audience', null)->groupEnd()
            ->groupStart()->where($table . '.audience_department', null);
        if ($department !== '') {
            $query->orWhere('LOWER(TRIM(' . $table . '.audience_department)) =', mb_strtolower($department));
        }
        return $query->groupEnd();
    }
}
