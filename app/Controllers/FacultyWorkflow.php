<?php

namespace App\Controllers;

use App\Libraries\UploadedPhoto;
use App\Models\FacultyPreview;
use App\Models\EventWorkflow;
use App\Models\StudentPasses;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use DomainException;

final class FacultyWorkflow extends BaseController
{
    private function scannerEvents(): array
    {
        return array_filter((new EventWorkflow())->requests(session()->get('campus_account')),
            static fn ($event) => $event['status'] === 'approved' && ! empty($event['database_id']));
    }

    public function scanner(): ResponseInterface
    {
        $events = $this->scannerEvents();
        $key = $this->request->getGet('event');
        $event = is_string($key) ? ($events[$key] ?? null) : null;
        $recent = $event ? array_slice((new StudentPasses())->attendance((int) $event['database_id']), 0, 5) : [];
        return $this->response->setHeader('Cache-Control', 'private, no-store')
            ->setBody(view('campus/pages/faculty-scanner', compact('events', 'key', 'event', 'recent')));
    }

    public function scan(): RedirectResponse
    {
        $key = $this->request->getPost('id');
        $event = is_string($key) ? ($this->scannerEvents()[$key] ?? null) : null;
        $passes = new StudentPasses();
        try {
            if ($event === null) {
                throw new DomainException('Select an approved event you manage.');
            }
            if (! in_array($this->request->getPost('purpose'), [null, 'attendance'], true) || $this->request->getPost('confirmation') !== null) {
                throw new DomainException('Students register through their own accounts.');
            }
            $code = $this->request->getPost('pass');
            $code = is_string($code) ? trim($code) : '';
            $student = $passes->identifyStudent($code);
            $message = $passes->checkIn((int) $event['database_id'], (int) session()->get('campus_account')['id'], $code);
            session()->setFlashdata('scanner_result', $student['full_name'] . ' / ' . $event['title'] . ' / ' . $message);
        } catch (DomainException $error) {
            session()->setFlashdata('scanner_error', $error->getMessage());
        } catch (\CodeIgniter\Database\Exceptions\DatabaseException) {
            log_message('error', 'The faculty scanner could not complete a database operation.');
            session()->setFlashdata('scanner_error', 'The scanner could not save the result. Check your connection and try again.');
        }
        return redirect()->to(site_url('faculty/scanner') . '?' . http_build_query([

            'event' => is_string($key) ? $key : '',
        ]));
    }

    public function submit(string $action): RedirectResponse
    {
        $account = session()->get('campus_account');
        if ($account !== null && $account['role'] !== 'faculty') {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $post = $this->request->getPost();
        $tab = FacultyPreview::tab($post['tab'] ?? null);
        $preview = new FacultyPreview(session());
        try {
            if ($action === 'publish') {
                $post['uploaded_photo'] = UploadedPhoto::read($this->request->getFile('photo_file'));
            }
            if (in_array($action, ['request', 'poster'], true)) {
                $post['uploaded_poster'] = UploadedPhoto::read($this->request->getFile('poster_file'));
            }
            if ($action === 'request' && ($post['payment'] ?? null) === 'paid') {
                $post['uploaded_payment_qr'] = UploadedPhoto::read($this->request->getFile('payment_qr_file'));
            } else {
                unset($post['uploaded_payment_qr']);
            }
            $message = $preview->apply($action, $post);
            session()->setFlashdata('faculty_message', $message);
        } catch (DomainException $error) {
            session()->setFlashdata('faculty_error', $error->getMessage());
        }

        $path = 'faculty/manage?tab=' . $tab;
        if ($action === 'checkin' && is_string($post['id'] ?? null) && preg_match('/^[a-f0-9]{32}$/D', $post['id'])) {
            $path .= '&event=' . $post['id'];
        }
        return redirect()->to(site_url($path));
    }
}
