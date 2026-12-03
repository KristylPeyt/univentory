<?php
use App\Models\FacultyPreview;

return static function (array $event = []): array {
    $fields = [['request_type', 'Request type', 'checkbox-group', 0, true, $event['request_type'] ?? '', FacultyPreview::REQUEST_TYPES]];
    foreach (FacultyPreview::REQUEST_FIELDS as $name => [$label, $max, $required]) {
        $type = match ($name) {
            'equipment', 'description' => 'textarea',
            'headcount' => 'number',
            default => 'text',
        };
        $fields[] = [$name, $label, $type, $max, $required, $event[$name] ?? ''];
        if ($name === 'purpose') {
            foreach (['date' => ['Date', 'date'], 'start' => ['Starts', 'time'], 'end' => ['Ends', 'time']] as $key => [$caption, $kind]) {
                $fields[] = [$key, $caption, $kind, 0, true, $event[$key] ?? ''];
            }
        }
    }
    $fields[] = ['payment', 'Payment', 'payment-choice', 0, true, $event['payment'] ?? (empty($event['deadline']) ? 'free' : 'paid'), [
        'amount' => $event['amount'] ?? '', 'deadline' => $event['deadline'] ?? '',
        'qr_method' => $event['payment_qr_method'] ?? '',
    ]];
    return $fields;
};
