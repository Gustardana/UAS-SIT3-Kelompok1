<?php

namespace App\Controllers;

use CodeIgniter\HTTP\RedirectResponse;

class LogController extends BaseWebController
{
    public function index(): string|RedirectResponse
    {
        if ($denied = $this->denyUnlessRole(['admin_gudang', 'supervisor'])) {
            return $denied;
        }

        $direction  = strtoupper(trim((string) ($this->request->getGet('direction') ?? '')));
        $httpStatus = trim((string) ($this->request->getGet('http_status') ?? ''));

        $res = $this->api->get('/logs/integration', [
            'direction'   => in_array($direction, ['INBOUND_API', 'OUTBOUND_WEBHOOK'], true) ? $direction : '',
            'http_status' => is_numeric($httpStatus) ? $httpStatus : '',
            'limit'       => 50,
        ]);

        if ($redirect = $this->redirectIfReloginRequired($res)) {
            return $redirect;
        }

        return view('logs/index', $this->layoutData(
            'Monitor Log Integrasi',
            'logs',
            [
                'logs'     => $res['ok'] ? (array) ($res['data'] ?? []) : [],
                'meta'     => $res['ok'] ? (array) ($res['meta'] ?? []) : [],
                'filters'  => [
                    'direction'   => $direction,
                    'http_status' => $httpStatus,
                ],
                'apiError' => ! $res['ok'] ? $res['message'] : null,
            ],
            ! empty($res['service_unavailable']) ? $this->offlineHealth($res) : null
        ));
    }
}
