<?php

namespace App\Models;

use CodeIgniter\Database\Exceptions\DatabaseException;
use CodeIgniter\Model;
use DomainException;

final class AccountModel extends Model
{
    protected $table = 'users';

    protected $allowedFields = [
        'email',
        'password_hash',
        'full_name',
        'role',
        'account_status',
        'created_at'
    ];

    // ==========================================
    // CREATE USER ACCOUNT
    // ==========================================

    public function createAccount(
        mixed $name,
        mixed $email,
        mixed $password,
        string $role = 'student',
        bool $preapproved = false
    ): int {

        $name = is_string($name) ? trim($name) : '';

        $email = is_string($email)
            ? strtolower(trim($email))
            : '';

        // Validate name.
        if ($name === '' || mb_strlen($name) > 120) {
            throw new DomainException(
                'Please enter a valid full name.'
            );
        }

        // Validate email.
        if (
            strlen($email) > 254 ||
            ! filter_var($email, FILTER_VALIDATE_EMAIL)
        ) {
            throw new DomainException(
                'Please enter a valid email address.'
            );
        }

        // Validate password.
        if (
            ! is_string($password) ||
            strlen($password) < 8 ||
            strlen($password) > 72 ||
            str_contains($password, "\0")
        ) {
            throw new DomainException(
                'Choose a password between 8 and 72 bytes.'
            );
        }

        // Validate account role.
        if (! in_array(
            $role,
            ['student', 'faculty', 'admin'],
            true
        )) {
            throw new DomainException(
                'Invalid account role.'
            );
        }

        try {

            // Save account to users table.
            $id = $this->insert([
                'full_name' => $name,
                'email' => $email,
                'password_hash' => password_hash(
                    $password,
                    PASSWORD_DEFAULT
                ),
                'role' => $role,
                'account_status' => $preapproved && $role === 'faculty' ? 'approved' : 'pending',
                'created_at' => date('Y-m-d H:i:s'),
            ]);

        } catch (DatabaseException $exception) {

            if ((int) $exception->getCode() === 1062) {
                throw new DomainException(
                    'An account already uses that email.'
                );
            }

            throw $exception;
        }

        if ($id === false) {

            if ((int) ($this->db->error()['code'] ?? 0) === 1062) {
                throw new DomainException(
                    'An account already uses that email.'
                );
            }

            throw new DomainException(
                'The account could not be created.'
            );
        }

        return (int) $id;
    }

    // ==========================================
    // CREATE REGISTRATION PROFILE
    // ==========================================

    public function createStudentProfile(array $input): int
    {
        $fields = [];

        // Validate profile information.
        foreach ([
            'first_name' => 60,
            'last_name' => 60,
            'school_id' => 60,
            'department' => 120
        ] as $key => $limit) {

            $value = is_string($input[$key] ?? null)
                ? trim($input[$key])
                : '';

            if (
                $value === '' ||
                mb_strlen($value) > $limit
            ) {
                throw new DomainException(
                    'Enter valid names, a school ID, and a department.'
                );
            }

            $fields[$key] = $value;
        }

        // Validate password confirmation.
        if (
            ! isset(
                $input['password'],
                $input['confirm_password']
            ) ||
            $input['password'] !== $input['confirm_password']
        ) {
            throw new DomainException(
                'Passwords do not match.'
            );
        }

        // Construct full name.
        $fullName = $fields['first_name']
            . ' '
            . $fields['last_name'];

        // Start database transaction.
        $this->db->transException(true)->transBegin();

        try {

            // Create user account.
            $id = $this->createAccount(
                $fullName,
                $input['email'] ?? null,
                $input['password']
            );

            // Save registration profile.
            $saved = $this->db
                ->table('student_profiles')
                ->insert([
                    'user_id' => $id,
                    'first_name' => $fields['first_name'],
                    'last_name' => $fields['last_name'],
                    'email' => strtolower(trim($input['email'])),
                    'student_number' => $fields['school_id'],
                    'department' => $fields['department'],
                    'school_id_front' => $input['school_id_front'] ?? null,
                    'school_id_back' => $input['school_id_back'] ?? null,
                ]);

            // Check transaction result.
            if (
                ! $saved ||
                ! $this->db->transStatus() ||
                ! $this->db->transCommit()
            ) {
                throw new DomainException(
                    'The student profile could not be saved.'
                );
            }

        } catch (\Throwable $error) {

            // Roll back registration if saving fails.
            $this->db->transRollback();

            if (
                $error instanceof DatabaseException &&
                (int) $error->getCode() === 1062
            ) {
                throw new DomainException(
                    'An account already uses that school ID.'
                );
            }

            throw $error;
        }

        // Return account ID for pending verification.
        return $id;
    }

    // ==========================================
    // AUTHENTICATE ACCOUNT
    // ==========================================

    public function staffDetails(int $userId, string $role): ?array
    {
        $query = $this->db->table('users u')->select('u.full_name, u.email, u.account_status')
            ->where(['u.id' => $userId, 'u.role' => $role]);
        if ($role === 'faculty') {
            $query->select('f.staff_number AS staff, f.department')
                ->join('faculty_profiles f', 'f.user_id = u.id', 'left');
        }
        return $query->get()->getRowArray();
    }

    public function facultyAccounts(): array
    {
        return $this->db->table('users u')->select('u.full_name, u.email, f.department, f.staff_number')
            ->join('faculty_profiles f', 'f.user_id = u.id', 'left')
            ->where('u.role', 'faculty')->orderBy('u.full_name')->get()->getResultArray();
    }

    public function createFacultyAccount(mixed $name, mixed $email, mixed $password, mixed $staff): void
    {
        $staff = is_string($staff) ? trim($staff) : '';
        if ($staff === '' || mb_strlen($staff) > 60) {
            throw new DomainException('Enter a staff ID up to 60 characters.');
        }

        if (! $this->db->transException(true)->transBegin()) {
            throw new DomainException('The faculty account could not be saved. Try again.');
        }
        try {
            $id = $this->createAccount($name, $email, $password, 'faculty', preapproved: true);
            $this->saveFacultyProfile($id, $staff, '');
            if (! $this->db->transStatus() || ! $this->db->transCommit()) {
                throw new DomainException('The faculty account could not be saved. Try again.');
            }
        } catch (\Throwable $error) {
            $this->db->transRollback();
            throw $error;
        }
    }

    public function saveFacultyProfile(int $userId, string $staff, string $department): void
    {
        $profiles = $this->db->table('faculty_profiles');
        $fields = ['staff_number' => $staff, 'department' => $department];
        try {
            $saved = $profiles->where('user_id', $userId)->countAllResults() > 0
                ? $profiles->where('user_id', $userId)->update($fields)
                : $profiles->insert($fields + ['user_id' => $userId]);
        } catch (DatabaseException $error) {
            if ((int) $error->getCode() !== 1062) {
                throw $error;
            }
            throw new DomainException('This staff ID is already in use.');
        }
        if (! $saved) {
            throw new DomainException('The faculty profile could not be saved. Check that the staff ID is unique.');
        }
    }

    public function updateFacultyProfile(int $userId, string $name, string $staff, string $department): void
    {
        $this->db->transBegin();
        try {
            $identity = ['id' => $userId, 'role' => 'faculty'];
            $users = $this->db->table('users');
            if ($users->where($identity)->countAllResults() !== 1
                || ! $users->where($identity)->update(['full_name' => $name])) {
                throw new DomainException('The faculty name could not be saved.');
            }
            $this->saveFacultyProfile($userId, $staff, $department);
            if (! $this->db->transStatus() || ! $this->db->transCommit()) {
                throw new DomainException('The faculty profile could not be saved.');
            }
        } catch (\Throwable $error) {
            $this->db->transRollback();
            throw $error;
        }
    }

    public function authenticate(
        mixed $email,
        mixed $password
    ): ?array {

        if (
            ! is_string($email) ||
            strlen($email) > 254 ||
            ! is_string($password) ||
            strlen($password) > 72 ||
            str_contains($password, "\0")
        ) {
            return null;
        }

        $account = $this
            ->where('email', strtolower(trim($email)))
            ->first();

        $hash = $account['password_hash']
            ?? '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';

        return password_verify($password, $hash) && $account
            ? $account
            : null;
    }
}
