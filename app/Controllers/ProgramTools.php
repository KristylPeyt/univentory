<?php

namespace App\Controllers;

use App\Models\AccountModel;
use App\Models\PaymentReceipts;
use App\Models\StudentPasses;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use DomainException;

final class ProgramTools extends BaseController
{
    protected $helpers = ['url'];

    public function uploadReceipt(string $event): RedirectResponse
    {
        $account = $this->account('student');
        $receipts = new PaymentReceipts();
        $row = $receipts->registration($account, (int) $event, true);
        if ($row === null) throw PageNotFoundException::forPageNotFound();
        $redirect = redirect()->to(site_url('student/events/' . $event) . '#event-payment');
        try {
            $receipts->upload($row, $this->request->getFile('receipt'));
            return $redirect->with('receipt_success', 'Receipt submitted for verification.');
        } catch (DomainException $error) {
            return $redirect->with('receipt_error', $error->getMessage());
        } catch (\Throwable $error) {
            log_message('error', 'Receipt upload failed for registration {id}.', ['id' => $row['id']]);
            return $redirect->with('receipt_error', 'The receipt could not be saved. Try again.');
        }
    }

    public function receipt(string $role, string $id): \CodeIgniter\HTTP\ResponseInterface
    {
        $receipts = new PaymentReceipts();
        $row = $receipts->registration($this->account($role), (int) $id);
        $file = $receipts->file($row['receipt_path'] ?? null);
        if ($file === null || ($contents = @file_get_contents($file['path'])) === false) {
            throw PageNotFoundException::forPageNotFound();
        }
        $disposition = $file['extension'] === 'pdf' ? 'attachment' : 'inline';
        return $this->response->setHeader('Content-Type', $file['mime'])
            ->setHeader('Content-Disposition', $disposition . '; filename="receipt.' . $file['extension'] . '"')
            ->setHeader('Cache-Control', 'private, no-store')->setHeader('X-Content-Type-Options', 'nosniff')
            ->setHeader('Cross-Origin-Resource-Policy', 'same-origin')->setBody($contents);
    }

    public function reviewReceipt(string $role, string $id): RedirectResponse
    {
        $account = $this->account($role);
        $receipts = new PaymentReceipts();
        $row = $receipts->registration($account, (int) $id);
        if ($row === null) throw PageNotFoundException::forPageNotFound();
        $redirect = redirect()->to(site_url($role . '/manage?tab=payments&event=' . (int) $row['event_id']));
        try {
            $receipts->review($row, (int) $account['id'], $this->request->getPost('decision'),
                $this->request->getPost('reason'), $this->request->getPost('version'));
            return $redirect->with('faculty_message', 'Payment decision saved.');
        } catch (DomainException $error) {
            return $redirect->with('faculty_error', $error->getMessage());
        }
    }

    public function createFaculty(): RedirectResponse
    {
        $this->account('admin');
        $redirect = redirect()->to(site_url('admin/manage?tab=faculty'));
        try {
            $password = $this->request->getPost('password');
            if ($password !== $this->request->getPost('confirm_password')) {
                throw new DomainException('Passwords do not match.');
            }
            (new AccountModel())->createFacultyAccount(
                $this->request->getPost('name'),
                $this->request->getPost('email'),
                $password,
                $this->request->getPost('staff')
            );
        } catch (DomainException $error) {
            return $redirect->with('faculty_error', $error->getMessage());
        }

        return $redirect->with('faculty_message', 'Faculty account created. They can now sign in.');
    }

    public function register(string $id): RedirectResponse
    {
        $account = $this->account('student');
        try {
            (new StudentPasses())->register($account['id'], (int) $id);
            return redirect()->to(site_url('student/events/' . $id))
                ->with('board_message', 'You are registered. Use your personal student QR at check-in.');
        } catch (DomainException $error) {
            return redirect()->to(site_url('student/events/' . $id))->with('board_error', $error->getMessage());
        }
    }

    public function studentAccount(): \CodeIgniter\HTTP\ResponseInterface
    {
        $account = $this->account('student');
        $profile = (new StudentPasses())->studentAccount($account['id']);
        return $this->response->setHeader('Cache-Control', 'private, no-store')
            ->setBody(view('campus/pages/student-account', compact('account', 'profile')));
    }

    public function pass(string $id)
    {
        $account = $this->account('student');
        $pass = (new StudentPasses())->pass($account['id'], (int) $id);
        if ($pass === null) {
            throw PageNotFoundException::forPageNotFound();
        }
        return $this->response->setHeader('Cache-Control', 'private, no-store')
            ->setBody(view('campus/pages/student-pass', ['pass' => $pass, 'eventId' => (int) $id]));
    }

    private function account(string $role): array
    {
        $account = session()->get('campus_account');
        if (($account['role'] ?? null) !== $role) {
            throw PageNotFoundException::forPageNotFound();
        }
        return $account;
    }
}
