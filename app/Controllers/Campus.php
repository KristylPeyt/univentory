<?php

namespace App\Controllers;

use App\Models\AccountModel;
use App\Models\CampusCatalog;
use App\Models\EventFeedback;
use App\Models\EventPosts;
use App\Models\FacultyPreview;
use CodeIgniter\Exceptions\PageNotFoundException;

final class Campus extends BaseController
{
    protected $helpers = ['url'];

    private const PAGES = [
        'home' => 'Events & Activities',
        'activities' => 'Activities',
        'calendar' => 'Calendar',
        'explorer' => 'Event Explorer',
        'manage' => 'Management',
        'feedback' => 'Event Feedback',
    ];

    public function entry(): \CodeIgniter\HTTP\ResponseInterface
    {
        $account = session()->get('campus_account');
        if (($account['role'] ?? null) === 'admin') {
            return redirect()->to(site_url('admin/manage'));
        }
        $events = $account === null ? [] : (new CampusCatalog())->events($account);
        $now = date('Y-m-d H:i:s');
        $upcoming = array_values(array_filter($events, static fn ($event) => ($event['ends_at'] ?? $event['starts_at']) >= $now));
        return $this->response->setHeader('Cache-Control', 'private, no-store')->setBody(view('campus/landing', [
            'account' => $account, 'upcoming' => array_slice($upcoming, 0, 4),
        ]));
    }

    public function page(string $role = 'student', string $page = 'home'): string
    {
        $this->checkRole($role);
        if ($page === 'manage' && $role === 'student') {
            throw PageNotFoundException::forPageNotFound();
        }
        if ($page === 'calendar' || ($page === 'manage' && in_array($this->request->getGet('tab'), ['analytics', 'payments'], true))) {
            $this->response->setHeader('Cache-Control', 'private, no-store');
        }

        $catalog = new CampusCatalog();
        $account = session()->get('campus_account');
        $events = $catalog->events($account);
        $eventIds = array_flip(array_column($events, 'id'));
        $posts = in_array($page, ['home', 'calendar'], true) ? array_reverse((new EventPosts())->posts(null, array_keys($eventIds))) : [];
        if ($page === 'home') $posts += (new FacultyPreview(session()))->publishedPosts();
        return $this->render($role, $page, [
            'events' => $events,
            'eventPosts' => array_filter($posts, static fn ($post) => empty($post['event_id']) || isset($eventIds[$post['event_id']])),
            'announcements' => $catalog->announcements($account),
            'today' => date('Y-m-d'),
            'now' => date('Y-m-d H:i:s'),
        ]);
    }

    public function eventsRedirect(string $role): \CodeIgniter\HTTP\RedirectResponse
    {
        $this->checkRole($role);
        return redirect()->to(site_url($role === 'faculty' ? 'faculty/home' : $role));
    }

    public function submitFeedback(string $role): \CodeIgniter\HTTP\RedirectResponse
    {
        $this->checkRole($role);
        $session = session();
        $input = $this->request->getPost();
        $event = $input['event'] ?? null;
        $report = ($input['submission_type'] ?? null) === 'report';
        $params = $report ? ['mode' => 'report'] : [];
        if (is_string($event) && ctype_digit($event)) {
            $params['event'] = $event;
        }
        $location = $role . '/feedback' . ($params === [] ? '' : '?' . http_build_query($params));
        try {
            (new EventFeedback())->submit($session->get('campus_account'), $input);
            $session->setFlashdata('event_feedback_success', $report ? 'Your report was sent to the admin team.' : 'Thank you. Your feedback has been submitted.');
        } catch (\DomainException $error) {
            $session->setFlashdata('event_feedback_error', $error->getMessage());
            return redirect()->to(site_url($location))->withInput();
        }
        return redirect()->to(site_url($location));
    }

    public function staffAccount(string $role): \CodeIgniter\HTTP\ResponseInterface
    {
        $this->checkRole($role);
        $session = session();
        $account = $session->get('campus_account');
        $details = (new AccountModel())->staffDetails($account['id'], $role);
        if ($details === null) {
            throw PageNotFoundException::forPageNotFound();
        }
        if ($role === 'faculty' && empty($details['staff'])) {
            $details = array_replace($details, array_intersect_key(
                (new FacultyPreview($session))->state()['profile'],
                array_flip(['staff', 'department'])
            ));
        }

        return $this->response->setHeader('Cache-Control', 'private, no-store')
            ->setBody($this->render($role, 'staff-account', ['title' => 'My Account', 'details' => $details]));
    }

    public function detail(string $role, string $id): string
    {
        $this->checkRole($role);
        $this->response->setHeader('Cache-Control', 'private, no-store');
        $event = (new CampusCatalog())->event((int) $id, session()->get('campus_account'));
        if ($event === null) {
            throw PageNotFoundException::forPageNotFound();
        }
        return $this->render($role, 'detail', ['event' => $event]);
    }

    public function eventPoster(string $role, string $id): \CodeIgniter\HTTP\ResponseInterface
    {
        $this->checkRole($role);
        return $this->imageResponse((new CampusCatalog())->poster((int) $id, session()->get('campus_account')));
    }

    public function requestPoster(string $role, string $key): \CodeIgniter\HTTP\ResponseInterface
    {
        $this->checkRole($role);
        return $this->imageResponse((new \App\Models\EventWorkflow())->poster(session()->get('campus_account'), $key));
    }

    public function eventPaymentQr(string $id): \CodeIgniter\HTTP\ResponseInterface
    {
        $this->checkRole('student');
        $account = session()->get('campus_account');
        if ((new \App\Models\StudentPasses())->pass((int) $account['id'], (int) $id) === null) {
            throw PageNotFoundException::forPageNotFound();
        }
        return $this->imageResponse((new CampusCatalog())->paymentQr((int) $id, $account));
    }

    public function requestPaymentQr(string $role, string $key): \CodeIgniter\HTTP\ResponseInterface
    {
        $this->checkRole($role);
        return $this->imageResponse((new \App\Models\EventWorkflow())->paymentQr(session()->get('campus_account'), $key));
    }

    private function imageResponse(?string $image): \CodeIgniter\HTTP\ResponseInterface
    {
        if ($image === null || ! preg_match('#^data:(image/(?:jpeg|png|webp));base64,#', $image, $header)) {
            throw PageNotFoundException::forPageNotFound();
        }
        $bytes = base64_decode(substr($image, strlen($header[0])), true);
        if ($bytes === false || $bytes === '') {
            throw PageNotFoundException::forPageNotFound();
        }
        return $this->response->setHeader('Content-Type', $header[1])
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setHeader('Cache-Control', 'private, no-store')
            ->setBody($bytes);
    }

    private function checkRole(string $role): void
    {
        $account = session()->get('campus_account');
        if (! in_array($role, ['student', 'faculty', 'admin'], true) || ($account !== null && $account['role'] !== $role)) {
            throw PageNotFoundException::forPageNotFound();
        }
    }

    private function render(string $role, string $page, array $data): string
    {
        return view('campus/layout', $data + [
            'role' => $role,
            'page' => $page,
            'title' => self::PAGES[$page] ?? $data['title'] ?? $data['event']['title'],
        ]);
    }
}
