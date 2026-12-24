<?php

namespace App\Services;

use App\Models\IntegrationLogModel;
use Config\Services;
use Throwable;

class WebhookService
{
    /**
     * Memeriksa produk terdampak dan mengirim peringatan Low-Stock Alert
     * ke Telegram Bot API (atau mencatat simulasi payload ke integration_logs
     * bila token/chat_id belum diisi atau jaringan offline).
     * Kegagalan webhook TIDAK PERNAH memblokir/menggagalkan transaksi utama.
     *
     * @param list<array{id: int, kode_produk: string, nama_produk: string, stok: int, min_stok: int}> $affectedProducts
     *
     * @return list<array{produk_id: int, nama_produk: string, stok_tersisa: int, min_stok: int}>
     */
    public function notifyLowStockIfNeeded(array $affectedProducts, string $referensiKode = ''): array
    {
        $lowStockItems = [];

        foreach ($affectedProducts as $produk) {
            $stok    = (int) ($produk['stok'] ?? 0);
            $minStok = (int) ($produk['min_stok'] ?? 0);

            if ($stok <= $minStok) {
                $lowStockItems[] = [
                    'produk_id'    => (int) $produk['id'],
                    'kode_produk'  => (string) ($produk['kode_produk'] ?? ''),
                    'nama_produk'  => (string) ($produk['nama_produk'] ?? ''),
                    'stok_tersisa' => $stok,
                    'min_stok'     => $minStok,
                ];
            }
        }

        if ($lowStockItems === []) {
            return [];
        }

        $lines = ['[LOW STOCK ALERT - GUDANG API]'];
        if ($referensiKode !== '') {
            $lines[] = "Ref: {$referensiKode}";
        }

        $summaryParts = [];
        foreach ($lowStockItems as $item) {
            $lines[]        = "- {$item['kode_produk']} | {$item['nama_produk']} (Stok: {$item['stok_tersisa']} / Min: {$item['min_stok']})";
            $summaryParts[] = "{$item['nama_produk']} ({$item['kode_produk']}) stok={$item['stok_tersisa']} <= min_stok={$item['min_stok']}";
        }
        $lines[] = 'Segera lakukan restock pada sistem gudang.';

        $messageText      = implode("\n", $lines);
        $summaryDetail    = implode('; ', $summaryParts) . ($referensiKode !== '' ? " | ref={$referensiKode}" : '');
        $sanitizedUrl     = 'https://api.telegram.org/bot<redacted>/sendMessage';
        $botToken         = trim((string) env('TELEGRAM_BOT_TOKEN', ''));
        $chatId           = trim((string) env('TELEGRAM_CHAT_ID', ''));
        $timeout          = max(1, (int) env('WEBHOOK_TIMEOUT', 5));
        $requestId        = Services::authContext()->getRequestId();
        $startedAt        = microtime(true);

        $httpStatus = 200;
        $logSummary = '';

        try {
            if ($botToken !== '' && $chatId !== '') {
                $client = Services::curlrequest([
                    'timeout'         => $timeout,
                    'connect_timeout' => min(3, $timeout),
                    'http_errors'     => false,
                ]);

                $response   = $client->post("https://api.telegram.org/bot{$botToken}/sendMessage", [
                    'json' => [
                        'chat_id' => $chatId,
                        'text'    => $messageText,
                    ],
                ]);
                $httpStatus = $response->getStatusCode();
                $modeLabel  = ($httpStatus >= 200 && $httpStatus < 300) ? '[LIVE_SENT]' : '[LIVE_ERROR]';
                $logSummary = "{$modeLabel} Low-Stock Alert: {$summaryDetail}";
            } else {
                $httpStatus = 200;
                $logSummary = "[SIMULASI_OFFLINE] Low-Stock Alert: {$summaryDetail}";
            }
        } catch (Throwable $e) {
            $httpStatus = 0;
            $logSummary = "[LIVE_FAILED_OFFLINE] Low-Stock Alert: {$summaryDetail} | error=" . substr($e->getMessage(), 0, 150);
            log_message('warning', 'WebhookService gagal mengirim Telegram alert: ' . $e->getMessage());
        }

        $durationMs = (int) round((microtime(true) - $startedAt) * 1000);

        try {
            $logModel = new IntegrationLogModel();
            $logModel->insert([
                'request_id'  => $requestId,
                'direction'   => 'OUTBOUND_WEBHOOK',
                'endpoint'    => $sanitizedUrl,
                'method'      => 'POST',
                'http_status' => $httpStatus,
                'duration_ms' => max(0, $durationMs),
                'summary'     => $logSummary,
                'created_at'  => date('Y-m-d H:i:s'),
            ]);
        } catch (Throwable $e) {
            log_message('error', 'WebhookService gagal mencatat integration_logs: ' . $e->getMessage());
        }

        return array_map(static fn (array $item): array => [
            'produk_id'    => $item['produk_id'],
            'nama_produk'  => $item['nama_produk'],
            'stok_tersisa' => $item['stok_tersisa'],
            'min_stok'     => $item['min_stok'],
        ], $lowStockItems);
    }
}
