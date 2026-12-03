<?php

namespace App\Database\Seeds;

use App\Models\FacultyPreview;
use CodeIgniter\Database\Seeder;
use Config\CampusDepartments;
use DateTimeImmutable;
use DateTimeZone;
use RuntimeException;
use Throwable;

final class UniVentoryPaidEventDemoSeeder extends Seeder
{
    private const PROGRAMS = [
        ['Web Development Masterclass', 'activity', 'Web Applications Lab', 150, 'Build responsive pages and practice frontend and backend development with modern web tools.'],
        ['Campus Innovation Hackathon', 'event', 'Innovation Auditorium', 250, 'Work in teams to design and present software that addresses campus or community needs.'],
        ['Cybersecurity Essentials Workshop', 'activity', 'Computing Challenge Lab', 100, 'Practice digital safety, secure passwords, phishing awareness, and responsible cybersecurity.'],
        ['Student Leadership and Career Summit', 'event', 'Leadership Center', 200, 'Develop leadership, communication, teamwork, and career readiness through guided sessions.'],
        ['Mobile Application Development Bootcamp', 'activity', 'Mobile Computing Lab', 180, 'Design an Android application, develop its interface, and test a working prototype.'],
    ];

    public function run(): void
    {
        if (ENVIRONMENT !== 'development' || $this->db->getDatabase() !== 'univentory_db') {
            throw new RuntimeException('Run this seeder only against the local UniVentory development database.');
        }
        $faculty = $this->db->table('users u')->select('u.id, u.role, f.department')
            ->join('faculty_profiles f', 'f.user_id = u.id')
            ->where(['u.email' => 'organizer' . UniVentoryDemoSeeder::DOMAIN, 'u.role' => 'faculty', 'u.account_status' => 'approved'])
            ->get()->getRowArray();
        if ($faculty === null || CampusDepartments::selected($faculty['department']) === '') {
            throw new RuntimeException('The approved demo organizer needs a configured department.');
        }
        $lock = $this->db->query("SELECT GET_LOCK(CONCAT(DATABASE(), ':paid-demos'), 5) AS acquired")->getRowArray();
        if ((int) $lock['acquired'] !== 1) {
            throw new RuntimeException('Another paid demo seeder is running.');
        }

        $session = session();
        $previous = $session->get('campus_account');
        $this->db->transException(true)->transBegin();
        try {
            $session->set('campus_account', $faculty);
            $workflow = new FacultyPreview($session);
            $now = new DateTimeImmutable('today', new DateTimeZone(config('App')->appTimezone));
            foreach (self::PROGRAMS as $index => [$name, $type, $venue, $amount, $description]) {
                $title = UniVentoryDemoSeeder::PREFIX . $name;
                $identity = ['requester_id' => $faculty['id'], 'title' => $title];
                $row = $this->db->table('venue_requests')->where($identity)->get()->getRowArray();
                if ($row === null) {
                    $date = $now->modify('+' . (7 + $index * 2) . ' days');
                    for ($attempt = 0; $attempt < 60; $attempt++, $date = $date->modify('+1 day')) {
                        $day = $date->format('Y-m-d');
                        $busy = $this->db->table('venue_requests')->where('venue', $venue)->whereIn('status', ['approved', 'pending'])
                            ->where('starts_at <', "$day 12:00:00")->where('ends_at >', "$day 09:00:00")->countAllResults();
                        if ($busy === 0) {
                            break;
                        }
                    }
                    if ($attempt === 60) {
                        throw new RuntimeException('No suitable demo slot was found for ' . $venue);
                    }
                    $workflow->apply('request', [
                        'request_type' => [$type], 'title' => $title, 'venue' => $venue, 'department' => $faculty['department'],
                        'purpose' => 'Practice skills through structured university learning activities.', 'headcount' => '35',
                        'description' => $description . "\n\nDemonstration payment only. Do not transfer money. After registering, upload a synthetic test receipt clearly marked DEMO.",
                        'payment' => 'paid', 'amount' => (string) $amount, 'date' => $day, 'start' => '09:00', 'end' => '12:00',
                        'deadline' => $date->modify('-1 day')->format('Y-m-d'),
                        'uploaded_poster' => ScannerWorkshopSeeder::poster($name, $type, $venue, $day, "PHP $amount | Demo payment only"),
                    ]);
                    $row = $this->db->table('venue_requests')->where($identity)->get()->getRowArray();
                }
                echo '#' . $row['id'] . ' | ' . $title . ' | ' . $row['status'] . ' | ' . $row['starts_at'] . PHP_EOL;
            }
            if (! $this->db->transStatus() || ! $this->db->transCommit()) {
                throw new RuntimeException('Paid demo requests could not be saved.');
            }
        } catch (Throwable $error) {
            $this->db->transRollback();
            throw $error;
        } finally {
            if ($previous === null) {
                $session->remove('campus_account');
            } else {
                $session->set('campus_account', $previous);
            }
            $this->db->query("SELECT RELEASE_LOCK(CONCAT(DATABASE(), ':paid-demos'))");
        }
    }
}
