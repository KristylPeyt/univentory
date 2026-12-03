<?php

namespace App\Controllers;

use App\Models\CampusNotifications;
use CodeIgniter\HTTP\ResponseInterface;

final class Notifications extends BaseController
{
    protected $helpers = ['url'];

    public function index(string $role): ResponseInterface
    {
        $session = session();
        $items = (new CampusNotifications())->items($session->get('campus_account'));
        return $this->response->setHeader('Cache-Control', 'private, no-store')
            ->setBody(view('campus/layout', [
                'role' => $role, 'page' => 'notifications', 'title' => 'Notifications', 'items' => $items,
                'unreadCount' => count(array_filter(array_column($items, 'unread'))),
            ]));
    }

    public function markRead(string $role): ResponseInterface
    {
        $session = session();
        $account = $session->get('campus_account');
        $notifications = new CampusNotifications();
        $items = $notifications->items($account);
        $keys = $this->request->getPost('keys');
        $notifications->markRead((int) $account['id'], $items, is_array($keys) ? $keys : []);
        return redirect()->to(site_url($role . '/notifications'));
    }
}
