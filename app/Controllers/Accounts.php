<?php

namespace App\Controllers;

use App\Filters\CampusCsrf;
use App\Libraries\FormContext;
use App\Models\AccountModel;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use DomainException;

final class Accounts extends BaseController
{
    protected $helpers = ['url'];

    public function formToken(): ResponseInterface
    {
        $response = $this->response->setHeader('Cache-Control', 'private, no-store');
        $context = FormContext::current();
        $fetchSite = $this->request->getHeaderLine('Sec-Fetch-Site');
        if (! $this->request->isAJAX() || ($fetchSite !== '' && $fetchSite !== 'same-origin')
            || $context === null || ! hash_equals($context, $this->request->getHeaderLine('X-Form-Context'))) {
            return $response->setStatusCode(403)->setJSON(['message' => CampusCsrf::MESSAGE]);
        }
        return $response->setJSON(['name' => csrf_token(), 'hash' => csrf_hash()]);
    }
    public function form(string $mode = 'login'): string
    {
        return view($mode === 'register' ? 'auth/register' : 'auth/login');
    }

    public function legacyLogin(): RedirectResponse
    {
        return redirect()->to(site_url('login'));
    }

    public function recovery(): string
    {
        return view('auth/forgot_password');
    }

    public function resetPassword(): string|RedirectResponse
    {
        $token = $this->request->getGet('token');
    
        if (! is_string($token) || ! preg_match('/^[a-f0-9]{64}$/', $token)) {
            return redirect()->to(site_url('forgot-password'))
                ->with('account_error', 'Invalid or expired password reset link.');
        }
    
        $reset = db_connect()->table('password_resets')
            ->where('token_hash', hash('sha256', $token))
            ->where('expires_at >', date('Y-m-d H:i:s'))
            ->get()
            ->getRowArray();
    
        if (! $reset) {
            return redirect()->to(site_url('forgot-password'))
                ->with('account_error', 'Invalid or expired password reset link.');
        }
    
        return view('auth/reset_password', ['token' => $token]);
    }

    public function resetSuccess(): string
    {
        return view('auth/reset_success');
    }

    
public function sendResetLink(): RedirectResponse
{
    // 1. Get and validate email.
    $emailAddress = $this->request->getPost('email');

    if (! is_string($emailAddress) || ! filter_var($emailAddress, FILTER_VALIDATE_EMAIL)) {
        return redirect()->to(site_url('forgot-password'))
            ->with('account_error', 'Please enter a valid email address.');
    }

    $emailAddress = strtolower(trim($emailAddress));

    $successMessage = 'If an account exists for that email, a password reset link will be sent.';

    // 2. Find account.
    $account = (new AccountModel())
        ->where('email', $emailAddress)
        ->first();

    if (! $account) {
        return redirect()->to(site_url('forgot-password'))
            ->with('account_message', $successMessage);
    }

    $db = db_connect();

    // 3. Delete previous reset requests.
    $db->table('password_resets')
        ->where('user_id', $account['id'])
        ->delete();

    // 4. Generate secure token.
    $token = bin2hex(random_bytes(32));

    $db->table('password_resets')->insert([
        'user_id' => $account['id'],
        'token_hash' => hash('sha256', $token),
        'expires_at' => date('Y-m-d H:i:s', time() + 1800),
        'created_at' => date('Y-m-d H:i:s'),
    ]);

    $resetUrl = site_url('reset-password') . '?token=' . urlencode($token);

    // 5. Load email HTML template.
    $message = view('emails/reset-password', [
    'fullName' => $account['full_name'],
    'resetUrl' => $resetUrl,
]);

    // 6. Configure and send email.
    $email = service('email');

    $email->setFrom(
        env('email.fromEmail'),
        env('email.fromName', 'Univentory')
    );

    $email->setTo($emailAddress);
    $email->setSubject('Reset Your Univentory Password');
    $email->setMailType('html');
    $email->setMessage($message);

    if (! $email->send()) {
        log_message(
            'error',
            'Password reset email failed: ' .
            $email->printDebugger(['headers'])
        );
    }

    // 7. Return success message.
    return redirect()->to(site_url('forgot-password'))
        ->with('account_message', $successMessage);
}


    public function updatePassword(): RedirectResponse
    {
        $token = $this->request->getPost('token');
        $password = $this->request->getPost('password');
        $confirmPassword = $this->request->getPost('confirm_password');

        if (
            ! is_string($token) ||
            ! preg_match('/^[a-f0-9]{64}$/', $token) ||
            ! is_string($password) ||
            strlen($password) < 8 ||
            strlen($password) > 72 ||
            str_contains($password, "\0") ||
            ! is_string($confirmPassword) ||
            $password !== $confirmPassword
        ) {
            return redirect()->back()
                ->with('account_error', 'Please check your password. It must be at least 8 characters and both entries must match.');
        }

        $db = db_connect();

        $reset = $db->table('password_resets')
            ->where('token_hash', hash('sha256', $token))
            ->where('expires_at >', date('Y-m-d H:i:s'))
            ->get()
            ->getRowArray();

        if (! $reset) {
            return redirect()->to(site_url('forgot-password'))
                ->with('account_error', 'Invalid or expired password reset link.');
        }

        $db->transStart();

        (new AccountModel())->update($reset['user_id'], [
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        ]);

        $db->table('password_resets')
            ->where('user_id', $reset['user_id'])
            ->delete();

        $db->transComplete();

        if (! $db->transStatus()) {
            return redirect()->back()
                ->with('account_error', 'Unable to update your password. Please try again.');
        }

        return redirect()->to(site_url('reset-success'));
    }

    public function register(): RedirectResponse
    {
        $savedFiles = [];
    
        try {
            $model = new AccountModel();
            $input = $this->request->getPost();
    
            // Validate registration details.
            if (
                array_key_exists('first_name', $input) ||
                array_key_exists('last_name', $input)
            ) {
    
                // Validate uploaded school IDs.
                $rules = [
                    'school_id_front' =>
                        'uploaded[school_id_front]'
                        . '|max_size[school_id_front,5120]'
                        . '|is_image[school_id_front]'
                        . '|mime_in[school_id_front,image/jpg,image/jpeg,image/png]'
                        . '|ext_in[school_id_front,jpg,jpeg,png]',
    
                    'school_id_back' =>
                        'uploaded[school_id_back]'
                        . '|max_size[school_id_back,5120]'
                        . '|is_image[school_id_back]'
                        . '|mime_in[school_id_back,image/jpg,image/jpeg,image/png]'
                        . '|ext_in[school_id_back,jpg,jpeg,png]',
                ];
    
                if (! $this->validate($rules)) {
                    return redirect()->to(site_url('account/register'))
                        ->with(
                            'account_error',
                            'Upload both sides of your school ID in JPG, JPEG or PNG format. Maximum size is 5 MB per image.'
                        );
                }
    
                // Private upload directory.
                $uploadPath = WRITEPATH . 'uploads/school_ids/';
    
                if (! is_dir($uploadPath)) {
                    if (! mkdir($uploadPath, 0750, true) && ! is_dir($uploadPath)) {
                        throw new \RuntimeException(
                            'Unable to create upload folder.'
                        );
                    }
                }
    
                // Upload both school ID images.
                foreach (['school_id_front', 'school_id_back'] as $field) {
    
                    $file = $this->request->getFile($field);
    
                    if (! $file || ! $file->isValid() || $file->hasMoved()) {
                        throw new DomainException(
                            'Unable to upload your school ID.'
                        );
                    }
    
                    $fileName = $file->getRandomName();
    
                    $file->move($uploadPath, $fileName);
    
                    $savedFiles[] = $uploadPath . $fileName;
    
                    $input[$field] = $fileName;
                }
    
                // Save account and school profile.
                $userId = $model->createStudentProfile($input);
    
            } else {
    
            throw new DomainException(
                'Please complete all required registration fields.'
            );
    
            }
    
        } catch (\Throwable $error) {
    
            // Remove uploaded files if registration fails.
            foreach ($savedFiles as $path) {
                if (is_file($path)) {
                    unlink($path);
                }
            }
    
            if ($error instanceof DomainException) {
    
                $message = $error->getMessage();
    
            } else {
    
                log_message(
                    'error',
                    'Registration failed: ' . $error->getMessage()
                );
    
                $message = 'Registration failed: ' . $error->getMessage();
            }
    
            return redirect()->to(site_url('account/register'))
                ->with('account_error', $message);
        }
    
        // Create a restricted pending account session.
session()->regenerate(true);

session()->remove([
    'campus_account',
    'faculty_preview',
    'pending_account'
]);

session()->set('pending_account', [
    'id' => $userId,
    'expires_at' => time() + 3600,
]);

return redirect()->to(site_url('account/pending'));
    }

    // ==========================================
// PENDING VERIFICATION PAGE
// ==========================================

public function pending()
{
    $pending = session()->get('pending_account');

    if (
        empty($pending['id']) ||
        ($pending['expires_at'] ?? 0) <= time()
    ) {
        session()->remove('pending_account');

        return redirect()->to(site_url('login'));
    }

    $this->response->setHeader(
        'Cache-Control',
        'no-store'
    );

    return view('auth/pending');
}

// ==========================================
// CHECK ACCOUNT VERIFICATION STATUS
// ==========================================

public function status()
{
    $this->response->setHeader(
        'Cache-Control',
        'no-store'
    );

    $pending = session()->get('pending_account');

    // Validate pending session.
    if (
        empty($pending['id']) ||
        ($pending['expires_at'] ?? 0) <= time()
    ) {
        return $this->response
            ->setStatusCode(401)
            ->setJSON([
                'status' => 'unauthorized'
            ]);
    }

    // Retrieve account information.
    $model = new AccountModel();

    $account = $model->find($pending['id']);

    if (! $account) {
        return $this->response
            ->setStatusCode(401)
            ->setJSON([
                'status' => 'unauthorized'
            ]);
    }

    // Return the current verification status.
    return $this->response->setJSON([
        'status' => $account['account_status']
    ]);
}


// ==========================================
// COMPLETE ACCOUNT VERIFICATION
// ==========================================

public function complete()
{
    $session = session();

    $this->response->setHeader(
        'Cache-Control',
        'no-store'
    );

    $pending = $session->get('pending_account');

    // Validate pending session.
    if (
        empty($pending['id']) ||
        ($pending['expires_at'] ?? 0) <= time()
    ) {
        $session->remove('pending_account');

        return $this->response
            ->setStatusCode(401)
            ->setJSON([
                'status' => 'unauthorized',
                'message' => 'Your session has expired.'
            ]);
    }

    $model = new AccountModel();

    $account = $model->find($pending['id']);

    // Verify account approval and assigned role.
    if (
        ! $account ||
        $account['account_status'] !== 'approved' ||
        ! in_array(
            $account['role'],
            ['student', 'faculty'],
            true
        )
    ) {
        return $this->response
            ->setStatusCode(403)
            ->setJSON([
                'status' => 'unauthorized',
                'message' => 'Your account is not approved.'
            ]);
    }

    // Create a secure authenticated session.
    $session->regenerate(true);

    $session->remove([
        'pending_account',
        'campus_account',
        'faculty_preview'
    ]);

    $session->set('campus_account', [
        'id'   => (int) $account['id'],
        'name' => $account['full_name'],
        'role' => $account['role'],
    ]);

    // Determine homepage.
    $destination = site_url($account['role'] === 'admin' ? 'admin/manage' : '/');

    return $this->response->setJSON([
        'status' => 'approved',
        'redirect' => $destination,
    ]);
}

public function login(): RedirectResponse
{
    $limit = service('throttler');

    // Prevent too many login attempts.
    if (! $limit->check(
        'univentory-login-' . hash(
            'sha256',
            $this->request->getIPAddress()
        ),
        10,
        60
    )) {
        return redirect()->to(site_url('login'))
            ->with(
                'account_error',
                'Too many attempts. Try again in a minute.'
            );
    }

    // Authenticate email and password.
    $account = (new AccountModel())->authenticate(
        $this->request->getPost('email'),
        $this->request->getPost('password')
    );

    // Invalid credentials.
    if ($account === null) {
        return redirect()->to(site_url('login'))
            ->with(
                'account_error',
                'The email or password is incorrect.'
            );
    }

    $session = session();

    // Regenerate and clear previous account sessions.
    $session->regenerate(true);

    $session->remove([
        'campus_account',
        'faculty_preview',
        'pending_account'
    ]);

    $status = $account['account_status'] ?? null;

    // ==========================================
    // PENDING ACCOUNT
    // ==========================================

    if ($status === 'pending') {

        $session->set('pending_account', [
            'id' => (int) $account['id'],
            'expires_at' => time() + 3600,
        ]);

        return redirect()->to(
            site_url('account/pending')
        );
    }

    // ==========================================
    // REJECTED ACCOUNT
    // ==========================================

    if ($status === 'rejected') {

        return redirect()->to(site_url('login'))
            ->with(
                'account_error',
                'Your account verification was unsuccessful. Please contact the administrator.'
            );
    }

    // ==========================================
    // UNAUTHORIZED ACCOUNT
    // ==========================================

    if (
        $status !== 'approved' ||
        ! in_array(
            $account['role'],
            ['student', 'faculty', 'admin'],
            true
        )
    ) {
        return redirect()->to(site_url('login'))
            ->with(
                'account_error',
                'Your account is not authorized to sign in.'
            );
    }

    // ==========================================
    // APPROVED ACCOUNT
    // ==========================================

    $session->set('campus_account', [
        'id'   => (int) $account['id'],
        'role' => $account['role'],
        'name' => $account['full_name'],
    ]);

    // Redirect according to account role.
    return redirect()->to(site_url($account['role'] === 'admin' ? 'admin/manage' : '/'));
}


    public function logout(): RedirectResponse
    {
        session()->destroy();

        return redirect()->to(site_url('login'));
    }
}
