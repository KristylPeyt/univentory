<?php

namespace App\Filters;

use App\Models\AccountModel;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

final class CampusAuth implements FilterInterface
{
    public function before(
        RequestInterface $request,
        $arguments = null
    ) {
        $session = session();

        $account = $session->get('campus_account');
        $pending = $session->get('pending_account');

        // Check if the user is authenticated.
        if (
            ! is_array($account) ||
            ! isset($account['id'], $account['role'])
        ) {
            // Redirect users with a valid pending session.
            if (
                is_array($pending) &&
                ! empty($pending['id']) &&
                ($pending['expires_at'] ?? 0) > time()
            ) {
                return redirect()->to(
                    site_url('account/pending')
                );
            }

            $session->remove('pending_account');

            return redirect()->to(site_url('login'));
        }

        // Retrieve the latest account information.
        $model = new AccountModel();

        $user = $model->find($account['id']);

        // Account no longer exists.
        if (! $user) {

            $session->destroy();

            return redirect()->to(site_url('login'))
                ->with(
                    'account_error',
                    'Your account could not be found.'
                );
        }

        $status = $user['account_status'] ?? null;

        // Account is pending verification.
        if ($status === 'pending') {

            $session->regenerate(true);

            $session->remove([
                'campus_account',
                'faculty_preview',
                'pending_account'
            ]);

            $session->set('pending_account', [
                'id' => (int) $user['id'],
                'expires_at' => time() + 3600,
            ]);

            return redirect()->to(
                site_url('account/pending')
            );
        }

        // Block rejected or unauthorized accounts.
        if (
            $status !== 'approved' ||
            ! in_array(
                $user['role'],
                ['student', 'faculty', 'admin'],
                true
            )
        ) {
            $session->remove([
                'campus_account',
                'faculty_preview',
                'pending_account'
            ]);

            $session->regenerate(true);

            return redirect()->to(site_url('login'))
                ->with(
                    'account_error',
                    'Your account is not authorized to access the system.'
                );
        }

        // Require login again if the assigned role changes.
        if ($account['role'] !== $user['role']) {

            $session->remove([
                'campus_account',
                'faculty_preview',
                'pending_account'
            ]);

            $session->regenerate(true);

            return redirect()->to(site_url('login'))
                ->with(
                    'account_error',
                    'Your account role has changed. Please sign in again.'
                );
        }

        // Allow approved accounts.
        return null;
    }

    public function after(
        RequestInterface $request,
        ResponseInterface $response,
        $arguments = null
    ) {
    }
}
