<?php

namespace App\Libraries;

final class FormContext
{
    public static function current(bool $create = false): ?string
    {
        $session = session();
        $account = $session->get('campus_account');
        $pending = $session->get('pending_account');
        $activePending = isset($pending['id']) && ($pending['expires_at'] ?? 0) > time();
        $subject = isset($account['id'], $account['role'])
            ? $account['role'] . ':' . $account['id']
            : ($activePending ? 'pending:' . $pending['id'] : 'guest');
        $context = $session->get('csrf_form_context');
        if (($context['subject'] ?? null) === $subject) {
            return $context['value'];
        }
        if (! $create) {
            return null;
        }
        $value = bin2hex(random_bytes(24));
        $session->set('csrf_form_context', ['subject' => $subject, 'value' => $value]);
        return $value;
    }
}
