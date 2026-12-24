<?php

namespace App\Controllers;

use CodeIgniter\HTTP\RedirectResponse;

class TransaksiController extends BaseWebController
{
    public function index(): string|RedirectResponse
    {
        $dateFrom = trim((string) ($this->request->getGet('date_from') ?? ''));
        $dateTo   = trim((string) ($this->request->getGet('date_to') ?? ''));
        $status   = strtoupper(trim((string) ($this->request->getGet('status') ?? '')));
        $search   = trim((string) ($this->request->getGet('search') ?? ''));
        $page     = max(1, (int) ($this->request->getGet('page') ?? 1));

        $res = $this->api->get('/transaksi', [
            'date_from' => $dateFrom,
            'date_to'   => $dateTo,
            'status'    => in_array($status, ['PAID', 'VOID'], true) ? $status : '',
            'search'    => $search,
            'page'      => $page,
            'per_page'  => 10,
        ]);

        if ($redirect = $this->redirectIfReloginRequired($res)) {
            return $redirect;
        }

        return view('transaksi/index', $this->layoutData(
            'Riwayat Transaksi',
            'transaksi',
            [
                'transactions' => $res['ok'] ? (array) ($res['data'] ?? []) : [],
                'meta'         => $res['ok'] ? (array) ($res['meta'] ?? []) : [],
                'filters'      => [
                    'date_from' => $dateFrom,
                    'date_to'   => $dateTo,
                    'status'    => $status,
                    'search'    => $search,
                ],
                'apiError'     => ! $res['ok'] ? $res['message'] : null,
            ],
            ! empty($res['service_unavailable']) ? $this->offlineHealth($res) : null
        ));
    }

    public function struk($id = null): string|RedirectResponse
    {
        $trxId = (int) $id;
        $res   = $this->api->get("/transaksi/{$trxId}");

        if ($redirect = $this->redirectIfReloginRequired($res)) {
            return $redirect;
        }

        if (! $res['ok'] && empty($res['service_unavailable'])) {
            return redirect()->to('/transaksi')->with('error', $this->formatApiErrorMessage($res));
        }

        return view('transaksi/struk', $this->layoutData(
            'Struk Transaksi',
            'transaksi',
            [
                'transaksi' => $res['ok'] ? (array) ($res['data'] ?? []) : [],
                'apiError'  => ! $res['ok'] ? $res['message'] : null,
            ]
        ));
    }

    public function void($id = null): RedirectResponse
    {
        if ($denied = $this->denyUnlessRole(['supervisor'])) {
            return $denied;
        }

        $trxId  = (int) $id;
        $alasan = trim((string) ($this->request->getPost('alasan') ?? ''));

        $payload = [];
        if ($alasan !== '') {
            $payload['alasan'] = $alasan;
        }

        $res = $this->api->post("/transaksi/{$trxId}/void", $payload);

        if ($redirect = $this->redirectIfReloginRequired($res)) {
            return $redirect;
        }

        if (! $res['ok']) {
            return redirect()->to('/transaksi')->with('error', $this->formatApiErrorMessage($res));
        }

        return redirect()->to('/transaksi')->with('success', $res['message']);
    }
}
