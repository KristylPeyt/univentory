<?php

namespace App\Database\Seeds;

use App\Models\EventPosts;
use App\Models\EventWorkflow;
use App\Models\FacultyPreview;
use CodeIgniter\Database\Seeder;
use Config\CampusDepartments;
use RuntimeException;
use Throwable;

final class ScannerWorkshopSeeder extends Seeder
{
    public const PROGRAMS = [
        ['Technology and Innovation Workshop', 'activity', 'Technology Lecture Room', 2, false],
        ['Student Leadership and Development Seminar', 'event', 'Leadership Center', 3, false],
        ['Campus Digital Skills Workshop', 'activity', 'Web Applications Lab', 1, true],
    ];

    public function run(): void
    {
        $organizer = $this->account('organizer', 'faculty');
        $admin = $this->account('admin', 'admin');
        $lock = $this->db->query("SELECT GET_LOCK(CONCAT(DATABASE(), ':scanner-demo'), 5) AS acquired")->getRowArray();
        if ((int) $lock['acquired'] !== 1) {
            throw new RuntimeException('The workshop seeder is already running.');
        }

        $session = session();
        $previous = $session->get('campus_account');
        $this->db->transException(true)->transBegin();
        try {
            foreach (self::PROGRAMS as [$name, $type, $venue, $days, $publish]) {
                $this->createProgram($organizer, $admin, $name, $type, $venue, $days, $publish);
            }
            if (! $this->db->transStatus() || ! $this->db->transCommit()) {
                throw new RuntimeException('The demo programs were not saved.');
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
            $this->db->query("SELECT RELEASE_LOCK(CONCAT(DATABASE(), ':scanner-demo'))");
        }
    }

    private function createProgram(array $organizer, array $admin, string $name, string $type, string $venue, int $days, bool $publish): void
    {
        $title = UniVentoryDemoSeeder::PREFIX . $name;
        $identity = ['requester_id' => $organizer['id'], 'title' => $title];
        $request = $this->db->table('venue_requests')->where($identity)->get()->getRowArray();
        if ($request !== null) {
            echo $title . ' already exists (' . $request['status'] . ').' . PHP_EOL;
            return;
        }

        $session = session();
        $session->set('campus_account', $organizer);
        $workflow = new FacultyPreview($session);
        $now = new \DateTimeImmutable('now', new \DateTimeZone(config('App')->appTimezone));
        $date = $now->modify("+$days days")->format('Y-m-d');
        $description = match ($name) {
            'Technology and Innovation Workshop' => 'Build small web and mobile prototypes and discuss emerging campus technologies.',
            'Student Leadership and Development Seminar' => 'Practice team communication, planning, and decision-making through guided campus scenarios.',
            default => 'Learn practical digital skills through guided exercises in online collaboration, file management, and accessible presentations.',
        };
        $department = CampusDepartments::NAMES[4];
        $workflow->apply('request', [
            'request_type' => [$type], 'title' => $title, 'venue' => $venue, 'department' => $department,
            'purpose' => 'Develop practical skills through small-group exercises.', 'description' => $description,
            'headcount' => '30', 'payment' => 'free', 'date' => $date, 'start' => '09:00', 'end' => '11:30',
            'uploaded_poster' => self::poster($name, $type, $venue, $date, 'Free registration'),
        ]);
        if ($publish) {
            $request = $this->db->table('venue_requests')->where($identity)->get()->getRowArray();
            $key = $request['workflow_key'];
            $session->set('campus_account', $admin);
            $workflow->apply('review', ['id' => $key, 'decision' => 'approved', 'checks' => ['room', 'capacity', 'students']]);
            $event = (new EventWorkflow())->requests($admin)[$key];
            $workflow->apply('admin-save', [
                'id' => $key, 'request_type' => [$type], 'payment' => 'free', 'audience' => 'student',
                'audience_department' => $department,
                ...array_intersect_key($event, array_flip([...array_keys(FacultyPreview::REQUEST_FIELDS), 'date', 'start', 'end'])),
            ]);
            $session->set('campus_account', $organizer);
            $workflow->apply('publish', ['id' => $key, 'title' => $title, 'body' => $description]);
            $post = $this->db->table('event_posts')->where([
                'event_id' => $event['database_id'], 'author_id' => $organizer['id'], 'title' => $title,
            ])->get()->getRowArray();
            (new EventPosts())->moderate((int) $post['id'], 'published');
        }
        echo $title . ' | ' . ($publish ? 'approved and published' : 'pending approval') . ' | ' . $date . ' | ' . $venue . PHP_EOL;
    }
    private function account(string $label, string $role): array
    {
        $account = $this->db->table('users')->select('id, role')->where([
            'email' => $label . UniVentoryDemoSeeder::DOMAIN, 'role' => $role, 'account_status' => 'approved',
        ])->get()->getRowArray();
        if ($account === null) {
            throw new RuntimeException('Approved demo accounts are required. Run UniVentoryDemoSeeder first.');
        }
        return $account;
    }

    public static function poster(string $title, string $type, string $venue, string $date, string $feeLabel): string
    {
        $image = imagecreatetruecolor(840, 540);
        $navy = imagecolorallocate($image, 38, 61, 80);
        $blue = imagecolorallocate($image, 74, 119, 150);
        $white = imagecolorallocate($image, 249, 251, 252);
        imagefill($image, 0, 0, $navy);
        imagefilledrectangle($image, 52, 110, 146, 116, $blue);
        imageellipse($image, 760, 65, 300, 300, $blue);
        imageellipse($image, 760, 65, 245, 245, $blue);
        $font = (getenv('WINDIR') ?: 'C:/Windows') . '/Fonts/arialbd.ttf';
        if (! is_file($font)) {
            $font = '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf';
        }
        $lines = [['UNIVENTORY | DEMONSTRATION', 16, 83], [strtoupper($type), 16, 160]];
        foreach (explode("\n", wordwrap($title, 24, "\n")) as $index => $line) {
            $lines[] = [$line, 36, 235 + 60 * $index];
        }
        $lines[] = [$venue . ' | ' . $date, 17, 450];
        $lines[] = [$feeLabel, 17, 490];
        foreach ($lines as [$line, $size, $y]) {
            if (is_file($font) && function_exists('imagettftext')) {
                imagettftext($image, $size, 0, 52, $y, $white, $font, $line);
            } else {
                imagestring($image, 5, 52, $y, $line, $white);
            }
        }
        ob_start();
        imagepng($image);
        $bytes = ob_get_clean();
        return 'data:image/png;base64,' . base64_encode($bytes);
    }
}
