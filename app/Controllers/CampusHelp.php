<?php

namespace App\Controllers;

use App\Libraries\CampusAssistant;
use App\Libraries\FormContext;
use CodeIgniter\HTTP\ResponseInterface;

final class CampusHelp extends BaseController
{
    protected $helpers = ['url'];

    public function page(): ResponseInterface
    {
        $session = session();
        $account = $session->get('campus_account');
        $response = $this->response->setHeader('Cache-Control', 'private, no-store');
        $context = FormContext::current(true);
        $result = ['lines' => [], 'links' => [], 'mode' => 'local'];
        $input = $this->request->getPost('question');
        $question = is_string($input) ? mb_substr(trim($input), 0, 500) : '';
        if ($this->request->getPost('clear') === '1') {
            $session->remove('campus_help_context');
        } elseif ($question !== '') {
            $limit = 'campus-help-' . hash('sha256', (string) $account['id']);
            if (! service('throttler')->check($limit, 15, 60)) {
                $result['lines'] = ['Please wait a moment before sending another question.'];
                $response->setStatusCode(429);
            } else {
                $memory = $session->get('campus_help_context');
                $previous = ($memory['context'] ?? null) === $context ? $memory['topic'] : null;
                $result = (new CampusAssistant())->answer($account, $question, $previous);
                $session->set('campus_help_context', ['context' => $context, 'topic' => $result['topic']]);
            }
        }
        if ($this->request->isAJAX()) {
            return $response->setJSON(['answer' => $result['lines'], 'links' => $result['links'], 'mode' => $result['mode']]);
        }
        return $response->setBody(view('campus/pages/help', [
            'role' => $account['role'], 'question' => $question, 'result' => $result,
        ]));
    }
}
