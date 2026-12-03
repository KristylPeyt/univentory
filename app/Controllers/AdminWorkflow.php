<?php

namespace App\Controllers;

use App\Libraries\UploadedPhoto;
use App\Models\FacultyPreview;
use App\Models\PublicationAudience;
use CodeIgniter\HTTP\RedirectResponse;
use Config\Database;
use DomainException;

final class AdminWorkflow extends BaseController
{
    public function submit(string $action): RedirectResponse
    {
        $account = session()->get('campus_account');
        if ($account !== null && $account['role'] !== 'admin') {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $session = session();
        $tab = match ($action) {
            'moderate' => 'posts',
            'resolve' => 'reports',
            default => 'approvals',
        };
        try {
            $input = $this->request->getPost();
            if ($action === 'admin-save') {
                $input['uploaded_poster'] = UploadedPhoto::read($this->request->getFile('poster_file'));
                $input['uploaded_payment_qr'] = ($input['payment'] ?? null) === 'paid'
                    ? UploadedPhoto::read($this->request->getFile('payment_qr_file')) : '';
            }
            $message = (new FacultyPreview($session))->apply($action, $input);
            $session->setFlashdata('faculty_message', $message);
        } catch (DomainException $error) {
            $session->setFlashdata('faculty_error', $error->getMessage());
        }
        return redirect()->to(site_url('admin/manage?tab=' . $tab));
    }

    public function publishAnnouncement(): RedirectResponse
    {
        $input = $this->request->getPost();
        try {
            $fields = [];
            foreach (['title' => 200, 'body' => 4000] as $field => $max) {
                $value = is_string($input[$field] ?? null) ? trim($input[$field]) : '';
                if ($value === '' || mb_strlen($value) > $max) {
                    throw new DomainException('Enter a title up to 200 characters and a message up to 4,000 characters.');
                }
                $fields[$field] = $value;
            }
            $audience = (new PublicationAudience())->validate($input);
            if (! Database::connect()->table('announcements')->insert($fields + $audience + ['published_at' => date('Y-m-d H:i:s')])) {
                throw new DomainException('The announcement could not be published. Try again.');
            }
            return redirect()->to(site_url('admin/manage?tab=posts'))->with('faculty_message', 'Announcement published.');
        } catch (DomainException $error) {
            return redirect()->to(site_url('admin/manage?tab=posts'))->with('faculty_error', $error->getMessage())->withInput();
        }
    }

    public function student(string $action): RedirectResponse
    {
        $account = session()->get('campus_account');
        if ($account !== null && $account['role'] !== 'student') {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $session = session();
        try {
            if ($action === 'register') {
                $id = $this->request->getPost('id');
                $event = is_string($id) && $account !== null
                    ? Database::connect()->table('venue_requests')->select('event_id')
                        ->where(['workflow_key' => $id, 'status' => 'approved'])->get()->getRowArray()
                    : null;
                if (empty($event['event_id'])) {
                    throw new DomainException('Select an approved event from Events & Activities.');
                }
                $eventId = (int) $event['event_id'];
                (new \App\Models\StudentPasses())->register((int) $account['id'], $eventId);
                return redirect()->to(site_url('student/pass/' . $eventId));
            }
            $message = (new FacultyPreview($session))->apply($action, $this->request->getPost());
            $session->setFlashdata('board_message', $message);
        } catch (DomainException $error) {
            $session->setFlashdata('board_error', $error->getMessage());
        }
        return redirect()->to(site_url('student'));
    }
}
