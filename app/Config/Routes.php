<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

// =====================================================
// PUBLIC PAGES
// =====================================================

$routes->get('/', 'Campus::entry');
$routes->get('security/form-token', 'Accounts::formToken');


// =====================================================
// AUTHENTICATION - LOGIN & REGISTRATION
// =====================================================

// Login Pages
$routes->get('account/login', 'Accounts::legacyLogin');
$routes->get('login', 'Accounts::form/login');

// Registration Pages
$routes->get('account/register', 'Accounts::form/register');
$routes->get('register', 'Accounts::form/register');

// Login Actions
$routes->post('account/login', 'Accounts::login', [
    'filter' => 'csrf'
]);

$routes->post('login', 'Accounts::login', [
    'filter' => 'csrf'
]);

// Registration Action
$routes->post('account/register', 'Accounts::register', [
    'filter' => 'csrf'
]);

// Account Verification
$routes->get('account/pending', 'Accounts::pending');
$routes->get('account/status', 'Accounts::status');
$routes->post('account/complete', 'Accounts::complete', [
    'filter' => 'csrf'
]);

// Logout
$routes->post('account/logout', 'Accounts::logout', [
    'filter' => ['campus-auth', 'csrf']
]);


// =====================================================
// PASSWORD RECOVERY
// =====================================================

// Forgot Password
$routes->get('forgot-password', 'Accounts::recovery');

$routes->post('forgot-password', 'Accounts::sendResetLink', [
    'filter' => 'csrf'
]);

// Reset Password
$routes->get('reset-password', 'Accounts::resetPassword');

$routes->post('reset-password', 'Accounts::updatePassword', [
    'filter' => 'csrf'
]);

// Password Reset Success
$routes->get('reset-success', 'Accounts::resetSuccess');


// =====================================================
// STUDENT ROUTES
// =====================================================

// Student and Faculty Feedback
$routes->post('(student|faculty)/feedback', 'Campus::submitFeedback/$1', [
    'filter' => ['campus-auth', 'campus-role', 'csrf']
]);

// Student Workflow
$routes->post(
    'student/workflow/(report|register)',
    'AdminWorkflow::student/$1',
    [
        'filter' => ['campus-auth', 'campus-role', 'csrf']
    ]
);


// =====================================================
// FACULTY ROUTES
// =====================================================

// Faculty Pages
$routes->get('faculty', 'Campus::page/faculty/manage', [
    'filter' => ['campus-auth', 'campus-role']
]);

$routes->get('faculty/home', 'Campus::page/faculty/home', [
    'filter' => ['campus-auth', 'campus-role']
]);

// Faculty Workflow
$routes->get('faculty/scanner', 'FacultyWorkflow::scanner', ['filter' => ['campus-auth', 'campus-role']]);
$routes->post('faculty/scanner', 'FacultyWorkflow::scan', ['filter' => ['campus-auth', 'campus-role', 'csrf']]);
$routes->post(
    'faculty/workflow/(request|cancel|publish|withdraw|checkin|profile|reminders|poster)',
    'FacultyWorkflow::submit/$1',
    [
        'filter' => ['campus-auth', 'campus-role', 'csrf']
    ]
);


// =====================================================
// ADMIN ROUTES
// =====================================================

// Admin Workflow
$routes->post(
    'admin/workflow/(review|admin-save|admin-cancel|moderate|resolve)',
    'AdminWorkflow::submit/$1',
    [
        'filter' => ['campus-auth', 'campus-role', 'csrf']
    ]
);

// Account Verification Page
$routes->get(
    'admin/account-verification',
    'AccountVerification::index',
    ['filter' => ['campus-auth', 'campus-role']]
);

// Approve Account
$routes->post(
    'admin/account-verification/approve/(:num)',
    'AccountVerification::approve/$1',
    ['filter' => ['campus-auth', 'campus-role', 'csrf']]
);

// Reject Account
$routes->post(
    'admin/account-verification/reject/(:num)',
    'AccountVerification::reject/$1',
    ['filter' => ['campus-auth', 'campus-role', 'csrf']]
);

// Secure School ID Preview
$routes->get(
    'admin/account-verification/id/(:num)/(front|back)',
    'AccountVerification::schoolId/$1/$2',
    ['filter' => ['campus-auth', 'campus-role']]
);

// =====================================================
// STUDENT, FACULTY & ADMIN SHARED ROUTES
// =====================================================

$routes->group(
    '(student|faculty|admin)',
    [
        'filter' => ['campus-auth', 'campus-role']
    ],
    static function (RouteCollection $routes): void {

        // Dashboard Pages
        $routes->get('', 'Campus::page/$1');

        // General Pages
        $routes->get(
            '(calendar|feedback|manage)',
            'Campus::page/$1/$2'
        );
        $routes->get('activities', 'Campus::eventsRedirect/$1');
        $routes->get('explorer', 'Campus::eventsRedirect/$1');

        // Event Details
        $routes->get(
            'events/(:num)',
            'Campus::detail/$1/$2'
        );
    }
);

$routes->get('campus-help', 'CampusHelp::page', ['filter' => 'campus-auth']);
$routes->post('campus-help', 'CampusHelp::page', ['filter' => ['campus-auth', 'csrf']]);
$routes->get('(student|faculty|admin)/notifications', 'Notifications::index/$1', ['filter' => ['campus-auth', 'campus-role']]);
$routes->post('(student|faculty|admin)/notifications/read', 'Notifications::markRead/$1', ['filter' => ['campus-auth', 'campus-role', 'csrf']]);

$routes->post('student/events/(:num)/register', 'ProgramTools::register/$1', ['filter' => ['campus-auth', 'campus-role', 'csrf']]);
$routes->get('student/pass/(:num)', 'ProgramTools::pass/$1', ['filter' => ['campus-auth', 'campus-role']]);
$routes->get('student/account', 'ProgramTools::studentAccount', ['filter' => ['campus-auth', 'campus-role']]);
$routes->get('(faculty|admin)/account', 'Campus::staffAccount/$1', ['filter' => ['campus-auth', 'campus-role']]);
$routes->post('admin/faculty-accounts', 'ProgramTools::createFaculty', ['filter' => ['campus-auth', 'campus-role', 'csrf']]);
$routes->post('admin/announcements', 'AdminWorkflow::publishAnnouncement', ['filter' => ['campus-auth', 'campus-role', 'csrf']]);
$routes->get('(faculty|admin)/analytics/snapshot', 'Analytics::snapshot/$1', ['filter' => ['campus-auth', 'campus-role']]);
$routes->get('(student|faculty|admin)/events/(:num)/poster', 'Campus::eventPoster/$1/$2', ['filter' => ['campus-auth', 'campus-role']]);
$routes->get('(faculty|admin)/requests/([a-f0-9]{32})/poster', 'Campus::requestPoster/$1/$2', ['filter' => ['campus-auth', 'campus-role']]);
$routes->get('student/events/(:num)/payment-qr', 'Campus::eventPaymentQr/$1', ['filter' => ['campus-auth', 'campus-role']]);
$routes->get('(faculty|admin)/requests/([a-f0-9]{32})/payment-qr', 'Campus::requestPaymentQr/$1/$2', ['filter' => ['campus-auth', 'campus-role']]);
$routes->post('student/events/(:num)/receipt', 'ProgramTools::uploadReceipt/$1', ['filter' => ['campus-auth', 'campus-role', 'csrf']]);
$routes->get('(student|faculty|admin)/payments/(:num)/receipt', 'ProgramTools::receipt/$1/$2', ['filter' => ['campus-auth', 'campus-role']]);
$routes->post('(faculty|admin)/payments/(:num)/review', 'ProgramTools::reviewReceipt/$1/$2', ['filter' => ['campus-auth', 'campus-role', 'csrf']]);
