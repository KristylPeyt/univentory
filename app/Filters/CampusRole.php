<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

final class CampusRole implements FilterInterface
{
    public function before(
        RequestInterface $request,
        $arguments = null
    ) {
        $account = session()->get('campus_account');

        // Check if the user is authenticated.
        if (
            ! is_array($account) ||
            ! isset($account['role'])
        ) {
            return redirect()->to(site_url('login'));
        }

        $role = $account['role'];

        // Identify the role required by the current URL.
        $requiredRole = $request->getUri()->getSegment(1);

        // Check valid roles.
        $validRoles = ['student', 'faculty', 'admin'];

        if (
            ! in_array($role, $validRoles, true) ||
            ! in_array($requiredRole, $validRoles, true) ||
            $role !== $requiredRole
        ) {
            return service('response')
                ->setStatusCode(403)
                ->setBody('You are not authorized to access this page.');
        }

        return null;
    }

    public function after(
        RequestInterface $request,
        ResponseInterface $response,
        $arguments = null
    ) {
    }
}
