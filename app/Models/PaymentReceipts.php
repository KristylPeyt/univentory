<?php

namespace App\Models;

use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\HTTP\Files\UploadedFile;
use Config\Database;
use DomainException;
use Throwable;

final class PaymentReceipts
{
    public const LABELS = ['free' => 'Free', 'unpaid' => 'Unpaid', 'pending' => 'Pending verification', 'verified' => 'Verified', 'rejected' => 'Rejected'];
    public const STATUS = "CASE WHEN r.fee_due <= 0 THEN 'free'
        WHEN r.payment_status IN ('verified','rejected') THEN r.payment_status
        WHEN NULLIF(r.receipt_path, '') IS NOT NULL THEN 'pending' ELSE 'unpaid' END";
    private const TYPES = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'pdf' => 'application/pdf'];

    public function query(array $account): BaseBuilder
    {
        $query = Database::connect()->table('event_registrations r')
            ->join('student_profiles s', 's.id = r.student_id')->join('users u', 'u.id = s.user_id')
            ->join('events e', 'e.id = r.event_id')->join('venue_requests v', 'v.event_id = e.id', 'left')
            ->where('r.fee_due >', 0);
        if ($account['role'] === 'student') {
            return (new PublicationAudience())->filter($query->where('s.user_id', $account['id']), 'v', $account);
        }
        if ($account['role'] === 'faculty') {
            $query->where('v.requester_id', $account['id']);
        } elseif ($account['role'] !== 'admin') {
            $query->where('r.id', 0);
        }
        return $query;
    }

    public function registration(array $account, int $id, bool $byEvent = false): ?array
    {
        return $this->query($account)->select('r.*, e.title, e.status AS event_status, s.user_id')
            ->select(self::STATUS . ' AS receipt_status', false)
            ->where($byEvent ? 'r.event_id' : 'r.id', $id)->get()->getRowArray();
    }

    public function queue(array $account, string $event, string $department, string $status, string $search): array
    {
        $query = $this->query($account)->select('r.id, r.event_id, r.fee_due, r.receipt_path, r.receipt_submitted_at,
            r.payment_rejection_reason, e.title, u.full_name, s.student_number, s.department')
            ->select(self::STATUS . ' AS receipt_status', false);
        if ($event !== '') $query->where('r.event_id', $event);
        if ($department !== '') $query->where('LOWER(TRIM(s.department)) =', mb_strtolower($department));
        if ($status !== '') $query->having('receipt_status', $status);
        if ($search !== '') {
            $query->groupStart()->like('u.full_name', $search)->orLike('s.student_number', $search)->groupEnd();
        }
        return $query->orderBy('r.receipt_submitted_at', 'DESC')->orderBy('r.id', 'DESC')->get()->getResultArray();
    }

    public function events(array $account): array
    {
        return $this->query($account)->select('e.id, e.title, e.starts_at, e.venue')->distinct()
            ->orderBy('e.title')->orderBy('e.starts_at')->orderBy('e.id')->get()->getResultArray();
    }

    public function upload(array $row, ?UploadedFile $file): void
    {
        if (! in_array($row['receipt_status'], ['unpaid', 'rejected'], true) || $row['event_status'] !== 'approved') {
            throw new DomainException('A receipt cannot be submitted for this registration right now.');
        }
        if ($file === null || $file->getError() === UPLOAD_ERR_NO_FILE) {
            throw new DomainException('Choose a receipt file.');
        }
        if ($file->getSize() > 5 * 1024 * 1024 || in_array($file->getError(), [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
            throw new DomainException('The receipt must be 5 MB or smaller.');
        }
        if (! $file->isValid() || $file->getSize() <= 0) throw new DomainException('The receipt could not be uploaded.');
        $extension = strtolower($file->getClientExtension());
        $mime = self::TYPES[$extension] ?? null;
        $source = $file->getTempName();
        if ($mime === null || (new \finfo(FILEINFO_MIME_TYPE))->file($source) !== $mime ||
            ($extension !== 'pdf' && (@getimagesize($source)['mime'] ?? null) !== $mime) ||
            ($extension === 'pdf' && file_get_contents($source, false, null, 0, 5) !== '%PDF-')) {
            throw new DomainException('Upload a valid JPG, JPEG, PNG, WebP, or PDF receipt.');
        }
        $directory = WRITEPATH . 'uploads/receipts/';
        if (! is_dir($directory) && ! @mkdir($directory, 0700, true) && ! is_dir($directory)) {
            throw new DomainException('Receipt storage is unavailable.');
        }
        $name = bin2hex(random_bytes(24)) . '.' . $extension;
        $file->move($directory, $name);
        try {
            $this->update($row, ['receipt_path' => $name, 'receipt_submitted_at' => date('Y-m-d H:i:s'),
                'payment_status' => 'pending', 'payment_reviewer_id' => null, 'payment_reviewed_at' => null, 'payment_rejection_reason' => null]);
        } catch (Throwable $error) {
            @unlink($directory . $name);
            throw $error;
        }
        if (($old = $this->file($row['receipt_path'])) !== null) @unlink($old['path']);
    }

    public function review(array $row, int $reviewer, mixed $decision, mixed $reason, mixed $version): void
    {
        if ($row['receipt_status'] !== 'pending' || $this->file($row['receipt_path']) === null ||
            $version !== hash('sha256', (string) $row['receipt_path'])) {
            throw new DomainException('This receipt changed or is no longer awaiting verification.');
        }
        if (! in_array($decision, ['verified', 'rejected'], true)) throw new DomainException('Choose a valid payment decision.');
        $reason = is_string($reason) ? trim($reason) : '';
        if ($decision === 'rejected' && ($reason === '' || mb_strlen($reason) > 1000)) {
            throw new DomainException('Enter a rejection reason up to 1,000 characters.');
        }
        $this->update($row, ['payment_status' => $decision, 'payment_reviewer_id' => $reviewer,
            'payment_reviewed_at' => date('Y-m-d H:i:s'), 'payment_rejection_reason' => $decision === 'rejected' ? $reason : null]);
    }

    public function file(?string $name): ?array
    {
        if ($name === null || ! preg_match('/^[a-f0-9]{48}\.(jpg|jpeg|png|webp|pdf)$/D', $name, $match)) return null;
        $path = WRITEPATH . 'uploads/receipts/' . $name;
        return is_file($path) && ! is_link($path) ? ['path' => $path, 'mime' => self::TYPES[$match[1]], 'extension' => $match[1]] : null;
    }

    private function update(array $row, array $changes): void
    {
        $db = Database::connect();
        $saved = $db->table('event_registrations')->where(['id' => $row['id'], 'payment_status' => $row['payment_status'],
            'receipt_path' => $row['receipt_path']])->update($changes);
        if (! $saved || $db->affectedRows() !== 1) {
            throw new DomainException('The receipt changed. Refresh the page and try again.');
        }
    }
}
