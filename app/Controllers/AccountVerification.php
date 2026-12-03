<?php

namespace App\Controllers;

use App\Models\AccountModel;

final class AccountVerification extends BaseController
{
    // ==========================================
    // ACCOUNT VERIFICATION PAGE
    // ==========================================

    public function index()
    {
        $db = \Config\Database::connect();

        // Retrieve registered accounts.
        $accounts = $db->table('users AS u')
            ->select(
                'u.id,
                 u.full_name,
                 u.email,
                 u.role,
                 u.account_status,
                 u.created_at,
                 sp.first_name,
                 sp.last_name,
                 sp.student_number,
                 sp.department,
                 sp.school_id_front,
                 sp.school_id_back'
            )
            ->join(
                'student_profiles AS sp',
                'sp.user_id = u.id',
                'inner'
            )
            ->whereIn('u.role', ['student', 'faculty'])
            ->orderBy('u.created_at', 'DESC')
            ->get()
            ->getResultArray();

        // Account status counters.
        $counts = [
            'pending' => 0,
            'approved' => 0,
            'rejected' => 0,
        ];

        foreach ($accounts as $account) {

            $status = $account['account_status'];

            if (isset($counts[$status])) {
                $counts[$status]++;
            }
        }

        $this->response->setHeader(
            'Cache-Control',
            'no-store'
        );

        return view('campus/layout', [
    'title' => 'Account Verification',
    'role' => 'admin',
    'page' => 'account_verification',

    'accounts' => $accounts,
    'counts' => $counts,
]);
    }

    // ==========================================
    // APPROVE ACCOUNT
    // ==========================================

    public function approve(int $id)
    {
        $role = $this->request->getPost('role');

        // Only student and faculty roles are allowed.
        if (! in_array($role, ['student', 'faculty'], true)) {

            return redirect()
                ->to(site_url('admin/account-verification'))
                ->with(
                    'verification_error',
                    'Please select a valid account role.'
                );
        }

        $model = new AccountModel();

        $account = $model->find($id);

        if (
            ! $account ||
            $account['account_status'] !== 'pending' ||
            ! in_array(
                $account['role'],
                ['student', 'faculty'],
                true
            )
        ) {
            return redirect()
                ->to(site_url('admin/account-verification'))
                ->with(
                    'verification_error',
                    'This account cannot be approved.'
                );
        }

        $db = \Config\Database::connect();

        // Update only accounts that are still pending.
        $updated = $db->table('users')
            ->where('id', $id)
            ->where('account_status', 'pending')
            ->whereIn('role', ['student', 'faculty'])
            ->update([
                'role' => $role,
                'account_status' => 'approved',
            ]);

        if (! $updated || $db->affectedRows() !== 1) {

            return redirect()
                ->to(site_url('admin/account-verification'))
                ->with(
                    'verification_error',
                    'Unable to approve the account.'
                );
        }

        return redirect()
            ->to(site_url('admin/account-verification'))
            ->with(
                'verification_success',
                'Account successfully approved.'
            );
    }

    // ==========================================
    // REJECT ACCOUNT
    // ==========================================

    public function reject(int $id)
    {
        $db = \Config\Database::connect();

        $updated = $db->table('users')
            ->where('id', $id)
            ->where('account_status', 'pending')
            ->whereIn('role', ['student', 'faculty'])
            ->update([
                'account_status' => 'rejected',
            ]);

        if (! $updated || $db->affectedRows() !== 1) {

            return redirect()
                ->to(site_url('admin/account-verification'))
                ->with(
                    'verification_error',
                    'Unable to reject the account.'
                );
        }

        return redirect()
            ->to(site_url('admin/account-verification'))
            ->with(
                'verification_success',
                'Account has been rejected.'
            );
    }

    // ==========================================
    // SECURE SCHOOL ID PREVIEW
    // ==========================================

    public function schoolId(int $id, string $side)
    {
        if (! in_array($side, ['front', 'back'], true)) {
            return $this->response->setStatusCode(404);
        }

        $db = \Config\Database::connect();

        $profile = $db->table('student_profiles')
            ->where('user_id', $id)
            ->get()
            ->getRowArray();

        if (! $profile) {
            return $this->response->setStatusCode(404);
        }

        $column = $side === 'front'
            ? 'school_id_front'
            : 'school_id_back';

        $fileName = $profile[$column] ?? '';

        if (
            $fileName === '' ||
            basename($fileName) !== $fileName ||
            str_contains($fileName, '\\')
        ) {
            return $this->response->setStatusCode(404);
        }

        $directory = realpath(
            WRITEPATH . 'uploads/school_ids'
        );

        if ($directory === false) {
            return $this->response->setStatusCode(404);
        }

        $path = realpath(
            $directory . DIRECTORY_SEPARATOR . $fileName
        );

        if (
            $path === false ||
            ! str_starts_with(
                $path,
                $directory . DIRECTORY_SEPARATOR
            ) ||
            ! is_file($path) ||
            ! is_readable($path)
        ) {
            return $this->response->setStatusCode(404);
        }

        $mime = mime_content_type($path);

        if (! in_array(
            $mime,
            ['image/jpeg', 'image/png'],
            true
        )) {
            return $this->response->setStatusCode(403);
        }

        $content = file_get_contents($path);

        if ($content === false) {
            return $this->response->setStatusCode(404);
        }

        return $this->response
            ->setHeader('Content-Type', $mime)
            ->setHeader('Cache-Control', 'private, no-store')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setHeader('Content-Disposition', 'inline')
            ->setBody($content);
    }
}
