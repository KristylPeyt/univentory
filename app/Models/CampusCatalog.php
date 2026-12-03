<?php

namespace App\Models;

use Config\Database;

final class CampusCatalog
{
    public function events(?array $account = null): array
    {
        if (! $this->enabled()) {
            return [];
        }
        return $this->publishedEvents($account)->orderBy('events.starts_at', 'ASC')->get()->getResultArray();
    }

    public function event(int $id, ?array $account = null): ?array
    {
        return $this->enabled()
            ? $this->publishedEvents($account)->where('events.id', $id)->get()->getRowArray()
            : null;
    }

    public function poster(int $id, array $account): ?string
    {
        if (! $this->enabled()) {
            return null;
        }
        return $this->publishedEvents($account)->select('venue_requests.poster_data')->where('events.id', $id)
            ->get()->getRowArray()['poster_data'] ?? null;
    }

    public function paymentQr(int $id, array $account): ?string
    {
        if (! $this->enabled()) {
            return null;
        }
        return $this->publishedEvents($account)->select('venue_requests.payment_qr_data')
            ->where('events.id', $id)->where('events.fee >', 0)->get()->getRowArray()['payment_qr_data'] ?? null;
    }

    public function announcements(?array $account = null, ?string $publishedSince = null): array
    {
        if (! $this->enabled()) {
            return [];
        }
        $query = Database::connect()->table('announcements')->where('published_at <=', date('Y-m-d H:i:s'));
        if ($publishedSince !== null) {
            $query->where('published_at >=', $publishedSince);
        }
        return (new PublicationAudience())->filter($query, 'announcements', $account)
            ->orderBy('published_at', 'DESC')->get()->getResultArray();
    }

    public function recentPrograms(array $account, string $publishedSince): array
    {
        if (! $this->enabled()) {
            return [];
        }
        return $this->publishedEvents($account)
            ->where('venue_requests.reviewed_at >=', $publishedSince)
            ->where('venue_requests.reviewed_at <=', date('Y-m-d H:i:s'))
            ->where('COALESCE(events.ends_at, events.starts_at) >=', date('Y-m-d H:i:s'))
            ->orderBy('venue_requests.reviewed_at', 'DESC')->get()->getResultArray();
    }

    public function recentEventAnnouncements(array $account, string $publishedSince, bool $withDeadline = false): array
    {
        if (! $this->enabled()) {
            return [];
        }
        $query = Database::connect()->table('event_posts p')->select('p.id, p.title, p.published_at, v.payment_deadline')
            ->join('events e', 'e.id = p.event_id')->join('venue_requests v', 'v.event_id = e.id', 'left')
            ->where(['p.status' => 'published', 'e.status' => 'approved'])
            ->where('p.published_at >=', $publishedSince)->where('p.published_at <=', date('Y-m-d H:i:s'));
        if ($withDeadline) {
            $query->where('v.payment_deadline >=', date('Y-m-d'))
                ->where('COALESCE(e.ends_at, e.starts_at) >=', date('Y-m-d H:i:s'));
        }
        return (new PublicationAudience())->filter($query, 'v', $account)
            ->orderBy('p.published_at', 'DESC')->get()->getResultArray();
    }

    private function publishedEvents(?array $account): \CodeIgniter\Database\BaseBuilder
    {
        $query = Database::connect()->table('events')->select('events.*, venue_requests.request_type, venue_requests.department, venue_requests.audience_department, venue_requests.payment_deadline, venue_requests.payment_qr_method')
            ->select('organizer.full_name AS organizer')
            ->select('venue_requests.poster_data IS NOT NULL AS has_poster', false)
            ->join('venue_requests', 'venue_requests.event_id = events.id', 'left')
            ->join('users organizer', 'organizer.id = venue_requests.requester_id', 'left')
            ->where('events.status', 'approved');
        if (ProgramLabels::available()) {
            $query->select('program_labels.name AS program_label')->join('program_labels', 'program_labels.id = venue_requests.label_id', 'left');
        }
        return (new PublicationAudience())->filter($query, 'venue_requests', $account);
    }

    private function enabled(): bool
    {
        return filter_var(env('univentory.databaseEnabled', false), FILTER_VALIDATE_BOOLEAN);
    }
}
