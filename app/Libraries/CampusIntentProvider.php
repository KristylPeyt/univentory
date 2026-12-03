<?php

namespace App\Libraries;

use Throwable;

final class CampusIntentProvider
{
    public function choose(array $candidates, ?string $previous): ?string
    {
        $url = (string) env('campusHelp.intentUrl', '');
        $key = (string) env('campusHelp.intentKey', '');
        if ($key === '' || ! filter_var($url, FILTER_VALIDATE_URL) || parse_url($url, PHP_URL_SCHEME) !== 'https') {
            return null;
        }

        try {
            $response = service('curlrequest')->post($url, [
                'headers' => ['Authorization' => 'Bearer ' . $key, 'Accept' => 'application/json'],
                'json' => ['candidates' => $candidates, 'previous_intent' => $previous],
                'connect_timeout' => 2, 'timeout' => 3, 'allow_redirects' => false, 'http_errors' => false,
            ]);
            if ($response->getStatusCode() !== 200) {
                return null;
            }
            $intent = json_decode($response->getBody(), true)['intent'] ?? null;
            return is_string($intent) && in_array($intent, $candidates, true) ? $intent : null;
        } catch (Throwable) {
            return null;
        }
    }
}
