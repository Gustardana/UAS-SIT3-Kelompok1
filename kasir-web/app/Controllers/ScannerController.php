<?php

namespace App\Controllers;

use CodeIgniter\HTTP\ResponseInterface;

/**
 * Remote Live Barcode Scanner (HP via USB Chrome Port Forwarding -> Layar Kasir/Produk Laptop).
 * 100% tanpa database lokal: memanfaatkan CI4 File Cache (writable/cache/) sebagai kanal pairing sementara.
 */
class ScannerController extends BaseController
{
    private const CHANNEL_TTL = 7200; // 2 jam
    private const MAX_QUEUE   = 25;

    public function index(): string
    {
        $prefillPin = preg_replace('/[^0-9]/', '', (string) $this->request->getGet('pin'));

        return view('scanner/index', [
            'prefillPin' => substr($prefillPin ?? '', 0, 6),
        ]);
    }

    /**
     * Menyediakan token CSRF segar bila tab scanner HP dipulihkan dari cache browser.
     */
    public function csrf(): ResponseInterface
    {
        return $this->response->setJSON([
            'ok'         => true,
            'csrf_token' => csrf_hash(),
        ]);
    }

    /**
     * Membuat atau mengambil ulang kode pairing 6-digit untuk sesi kasir/admin di laptop.
     */
    public function pair(): ResponseInterface
    {
        $session = session();
        $cache   = cache();
        $pin     = (string) $session->get('scanner_pin');

        if ($pin !== '' && is_array($cache->get($this->cacheKey($pin)))) {
            $channel = $cache->get($this->cacheKey($pin));
            $cache->save($this->cacheKey($pin), $channel, self::CHANNEL_TTL);

            return $this->response->setJSON([
                'ok'          => true,
                'pin'         => $pin,
                'latest_seq'  => (int) ($channel['seq'] ?? 0),
                'connected'   => $this->isConnected($channel),
                'scanner_url' => site_url('scanner'),
            ]);
        }

        $pin = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $channel = [
            'pin'        => $pin,
            'seq'        => 0,
            'queue'      => [],
            'created_at' => time(),
            'last_ping'  => 0,
        ];

        $cache->save($this->cacheKey($pin), $channel, self::CHANNEL_TTL);
        $session->set('scanner_pin', $pin);

        return $this->response->setJSON([
            'ok'          => true,
            'pin'         => $pin,
            'latest_seq'  => 0,
            'connected'   => false,
            'scanner_url' => site_url('scanner'),
        ]);
    }

    /**
     * Memverifikasi kode pairing 6-digit dari HP dan menandai HP terhubung.
     */
    public function verify(): ResponseInterface
    {
        $payload = $this->readJsonPayload();
        $pin     = $this->sanitizePin((string) ($payload['pin'] ?? ''));

        if ($pin === '') {
            return $this->response->setStatusCode(422)->setJSON([
                'ok'      => false,
                'message' => 'Masukkan 6 digit kode pairing dari layar laptop.',
            ]);
        }

        $cache   = cache();
        $channel = $cache->get($this->cacheKey($pin));

        if (! is_array($channel)) {
            return $this->response->setStatusCode(404)->setJSON([
                'ok'      => false,
                'message' => 'Kode pairing tidak ditemukan atau sudah kedaluwarsa. Klik "Scanner HP (USB)" di laptop terlebih dahulu.',
            ]);
        }

        $channel['last_ping'] = time();
        $cache->save($this->cacheKey($pin), $channel, self::CHANNEL_TTL);

        return $this->response->setJSON([
            'ok'      => true,
            'pin'     => $pin,
            'message' => 'Terhubung ke layar kasir laptop.',
        ]);
    }

    /**
     * Menerima hasil scan barcode live dari HP dan memasukkannya ke antrean kanal pairing.
     */
    public function push(): ResponseInterface
    {
        $payload = $this->readJsonPayload();
        $pin     = $this->sanitizePin((string) ($payload['pin'] ?? ''));
        $code    = trim((string) ($payload['code'] ?? ''));

        if ($pin === '' || $code === '' || strlen($code) > 64) {
            return $this->response->setStatusCode(422)->setJSON([
                'ok'      => false,
                'message' => 'Kode pairing atau barcode tidak valid.',
            ]);
        }

        $cache   = cache();
        $channel = $cache->get($this->cacheKey($pin));

        if (! is_array($channel)) {
            return $this->response->setStatusCode(404)->setJSON([
                'ok'      => false,
                'message' => 'Sesi pairing sudah berakhir. Silakan hubungkan ulang dengan kode baru dari laptop.',
            ]);
        }

        $nextSeq = ((int) ($channel['seq'] ?? 0)) + 1;
        $queue   = is_array($channel['queue'] ?? null) ? $channel['queue'] : [];
        $queue[] = [
            'seq'  => $nextSeq,
            'code' => $code,
            'time' => date('H:i:s'),
        ];

        if (count($queue) > self::MAX_QUEUE) {
            $queue = array_slice($queue, -self::MAX_QUEUE);
        }

        $channel['seq']       = $nextSeq;
        $channel['queue']     = $queue;
        $channel['last_ping'] = time();

        $cache->save($this->cacheKey($pin), $channel, self::CHANNEL_TTL);

        return $this->response->setJSON([
            'ok'   => true,
            'seq'  => $nextSeq,
            'code' => $code,
        ]);
    }

    /**
     * Menjaga status koneksi HP tetap aktif saat kamera live menyala.
     */
    public function heartbeat(): ResponseInterface
    {
        $payload = $this->readJsonPayload();
        $pin     = $this->sanitizePin((string) ($payload['pin'] ?? ''));
        if ($pin === '') {
            return $this->response->setStatusCode(422)->setJSON(['ok' => false]);
        }

        $cache   = cache();
        $channel = $cache->get($this->cacheKey($pin));
        if (! is_array($channel)) {
            return $this->response->setStatusCode(404)->setJSON(['ok' => false]);
        }

        $channel['last_ping'] = time();
        $cache->save($this->cacheKey($pin), $channel, self::CHANNEL_TTL);

        return $this->response->setJSON(['ok' => true]);
    }

    /**
     * Polling ringan dari layar POS / Produk di laptop untuk mengambil barcode baru dari HP.
     */
    public function poll(): ResponseInterface
    {
        $pin   = $this->sanitizePin((string) session()->get('scanner_pin'));
        $after = max(0, (int) $this->request->getGet('after'));

        if ($pin === '') {
            return $this->response->setJSON([
                'ok'         => false,
                'connected'  => false,
                'latest_seq' => $after,
                'events'     => [],
            ]);
        }

        $channel = cache()->get($this->cacheKey($pin));
        if (! is_array($channel)) {
            return $this->response->setJSON([
                'ok'         => false,
                'connected'  => false,
                'latest_seq' => $after,
                'events'     => [],
            ]);
        }

        $queue  = is_array($channel['queue'] ?? null) ? $channel['queue'] : [];
        $events = [];
        foreach ($queue as $item) {
            if ((int) ($item['seq'] ?? 0) > $after) {
                $events[] = $item;
            }
        }

        return $this->response->setJSON([
            'ok'         => true,
            'pin'        => $pin,
            'connected'  => $this->isConnected($channel),
            'latest_seq' => (int) ($channel['seq'] ?? $after),
            'events'     => $events,
        ]);
    }

    private function cacheKey(string $pin): string
    {
        return 'scanner_channel_' . $pin;
    }

    private function sanitizePin(string $raw): string
    {
        $digits = preg_replace('/[^0-9]/', '', $raw) ?? '';

        return strlen($digits) === 6 ? $digits : '';
    }

    /**
     * @param array<string, mixed> $channel
     */
    private function isConnected(array $channel): bool
    {
        $lastPing = (int) ($channel['last_ping'] ?? 0);

        return $lastPing > 0 && (time() - $lastPing) <= 20;
    }

    /**
     * @return array<string, mixed>
     */
    private function readJsonPayload(): array
    {
        $json = $this->request->getJSON(true);
        if (is_array($json)) {
            return $json;
        }

        $post = $this->request->getPost();

        return is_array($post) ? $post : [];
    }
}
