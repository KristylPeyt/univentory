<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\Security\Exceptions\SecurityException;

final class CampusCsrf implements FilterInterface
{
    public const MESSAGE = 'This form has expired or was already submitted. Reload the page and try again.';

    public function before(RequestInterface $request, $arguments = null)
    {
        if (! $request instanceof IncomingRequest) {
            return null;
        }
        try {
            service('security')->verify($request);
        } catch (SecurityException) {
            log_message('notice', 'Rejected a CSRF token on {method} {path}.', [
                'method' => $request->getMethod(), 'path' => $request->getUri()->getPath(),
            ]);
            $response = service('response')->setStatusCode(403)->setHeader('Cache-Control', 'private, no-store');
            if ($request->isAJAX()) {
                return $response->setJSON(['message' => self::MESSAGE]);
            }
            helper('url');
            $base = parse_url(site_url('/'));
            $previous = parse_url((string) $request->getHeaderLine('Referer'));
            $sameOrigin = isset($base['scheme'], $base['host'], $previous['scheme'], $previous['host'])
                && $previous['scheme'] === $base['scheme']
                && strcasecmp($previous['host'], $base['host']) === 0 && ($previous['port'] ?? null) === ($base['port'] ?? null);
            $returnTo = $sameOrigin ? $request->getHeaderLine('Referer') : site_url('/');
            return $response->setBody(view('errors/html/expired_form', ['message' => self::MESSAGE, 'returnTo' => $returnTo]));
        }
        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        $response->setHeader('Cache-Control', 'private, no-store');
        if ($request instanceof IncomingRequest && $request->isAJAX() && $response->getStatusCode() < 300) {
            $response->setHeader('X-CSRF-Token', csrf_hash());
        }
        if (config('Security')->csrfProtection === 'cookie' && $response instanceof RedirectResponse) {
            $cookieName = service('security')->getCookieName();
            foreach (service('response')->getCookies() as $cookie) {
                if ($cookie->getName() === $cookieName) {
                    $response->setCookie($cookie);
                    break;
                }
            }
        }
        return $response;
    }
}
