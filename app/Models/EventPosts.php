<?php

namespace App\Models;

use CodeIgniter\Database\BaseConnection;
use Config\Database;
use DomainException;

final class EventPosts
{
    private BaseConnection $db;

    public function __construct()
    {
        $this->db = Database::connect();
    }

    public function posts(?int $authorId = null, ?array $visibleEventIds = null): array
    {
        if ($visibleEventIds === []) {
            return [];
        }
        $query = $this->db->table('event_posts p')
            ->select('p.id, p.event_id, p.title, p.body, p.status, p.photo_path, p.photo_data, e.venue, e.starts_at, e.title AS event_title, v.workflow_key')
            ->select('COALESCE(p.published_at, p.created_at) AS published_at', false)
            ->join('events e', 'e.id = p.event_id')
            ->join('venue_requests v', 'v.event_id = e.id', 'left')
            ->where('e.status', 'approved')->whereIn('p.status', ['pending', 'published', 'hidden']);
        if ($authorId !== null) {
            $query->where('p.author_id', $authorId);
        }
        if ($visibleEventIds !== null) {
            $query->where('p.status', 'published')->where('COALESCE(p.published_at, p.created_at) <=', date('Y-m-d H:i:s'))->whereIn('p.event_id', $visibleEventIds);
        }
        $posts = [];
        foreach ($query->orderBy('p.id', 'ASC')->get()->getResultArray() as $post) {
            $key = 'db-' . $post['id'];
            $posts[$key] = $post + ['post_id' => $key, 'event' => $post['workflow_key'],
                'date' => substr($post['starts_at'], 0, 10), 'photo' => $post['photo_data'] ?? $post['photo_path'] ?? ''];
            unset($posts[$key]['photo_data'], $posts[$key]['photo_path']);
        }
        return $posts;
    }

    public function submit(int $eventId, int $authorId, string $title, string $body, string $photo, string $uploaded): void
    {
        $saved = $this->db->table('event_posts')->insert([
            'event_id' => $eventId, 'author_id' => $authorId, 'title' => $title, 'body' => $body,
            'photo_path' => $photo === '' ? null : $photo, 'photo_data' => $uploaded === '' ? null : $uploaded,
            'status' => 'pending', 'created_at' => date('Y-m-d H:i:s'),
        ]);
        if (! $saved) {
            throw new DomainException('The announcement could not be submitted.');
        }
    }

    public function moderate(int $id, mixed $decision): string
    {
        $from = match ($decision) {
            'published' => ['pending', 'hidden'],
            'hidden' => ['published'],
            'removed' => ['pending', 'published', 'hidden'],
            default => throw new DomainException('Choose a valid moderation action.'),
        };
        $fields = ['status' => $decision, 'updated_at' => date('Y-m-d H:i:s')];
        if ($decision === 'published') {
            $fields['published_at'] = $fields['updated_at'];
        } elseif ($decision === 'removed') {
            $fields += ['photo_path' => null, 'photo_data' => null];
        }
        $approved = $this->db->table('events')->select('id')->where('status', 'approved');
        $this->db->table('event_posts')->where('id', $id)->whereIn('status', $from)
            ->whereIn('event_id', $approved)->update($fields);
        if ($this->db->affectedRows() !== 1) {
            throw new DomainException('That announcement cannot be changed.');
        }
        return 'Announcement ' . $decision . '.';
    }

    public function withdraw(int $id, int $authorId): string
    {
        $this->db->table('event_posts')->where(['id' => $id, 'author_id' => $authorId])
            ->whereIn('status', ['pending', 'published', 'hidden'])
            ->update(['status' => 'withdrawn', 'photo_path' => null, 'photo_data' => null, 'updated_at' => date('Y-m-d H:i:s')]);
        if ($this->db->affectedRows() !== 1) {
            throw new DomainException('That announcement cannot be withdrawn.');
        }
        return 'Announcement withdrawn.';
    }

    public function report(int $id, array $account, string $reason): string
    {
        $query = $this->db->table('event_posts p')->select('p.id')
            ->join('events e', 'e.id = p.event_id')->join('venue_requests v', 'v.event_id = e.id', 'left')
            ->where(['p.id' => $id, 'p.status' => 'published', 'e.status' => 'approved']);
        if ((new PublicationAudience())->filter($query, 'v', $account)->countAllResults() !== 1) {
            throw new DomainException('Select a published post.');
        }
        $this->db->table('post_reports')->insert(['post_id' => $id, 'reporter_id' => $account['id'],
            'reason' => $reason, 'status' => 'open', 'created_at' => date('Y-m-d H:i:s')]);
        return 'Post reported.';
    }

    public function reports(): array
    {
        $reports = [];
        foreach ($this->db->table('post_reports r')->select('r.id, p.title AS post, r.reason AS message, r.status')
            ->join('event_posts p', 'p.id = r.post_id')->orderBy('r.id')->get()->getResultArray() as $report) {
            $reports['db-' . $report['id']] = $report;
        }
        return $reports;
    }

    public function resolve(int $id): string
    {
        $this->db->table('post_reports')->where(['id' => $id, 'status' => 'open'])
            ->update(['status' => 'resolved', 'resolved_at' => date('Y-m-d H:i:s')]);
        if ($this->db->affectedRows() !== 1) {
            throw new DomainException('That report is no longer open.');
        }
        return 'Report resolved.';
    }
}
