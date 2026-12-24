<?php

namespace App\Controllers;

use CodeIgniter\HTTP\RedirectResponse;

class DashboardController extends BaseWebController
{
    public function index(): string|RedirectResponse
    {
        $health = $this->api->healthCheck();

        if (! $health['online']) {
            return view('dashboard/index', $this->layoutData(
                'Dashboard & Status Integrasi',
                'dashboard',
                [
                    'summary'  => null,
                    'apiError' => $health['message'],
                ],
                $health
            ));
        }

        $summaryRes = $this->api->get('/dashboard/summary');

        if ($redirect = $this->redirectIfReloginRequired($summaryRes)) {
            return $redirect;
        }

        $summary  = $summaryRes['ok'] ? (array) ($summaryRes['data'] ?? []) : null;
        $apiError = ! $summaryRes['ok'] ? $summaryRes['message'] : null;

        return view('dashboard/index', $this->layoutData(
            'Dashboard & Status Integrasi',
            'dashboard',
            [
                'summary'  => $summary,
                'apiError' => $apiError,
            ],
            ! empty($summaryRes['service_unavailable']) ? $this->offlineHealth($summaryRes) : $health
        ));
    }
}
