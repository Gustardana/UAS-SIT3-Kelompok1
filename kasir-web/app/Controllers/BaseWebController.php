<?php

namespace App\Controllers;

use App\Libraries\ApiClient;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\Session\Session;
use Psr\Log\LoggerInterface;

abstract class BaseWebController extends BaseController
{
    protected ApiClient $api;
    protected Session $session;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger): void
    {
        parent::initController($request, $response, $logger);
        $this->api     = new ApiClient();
        $this->session = session();
    }

    protected function currentUser(): array
    {
        return [
            'id'               => (int) ($this->session->get('user_id') ?? 0),
            'nama'             => (string) ($this->session->get('user_nama') ?? 'Pengguna'),
            'email'            => (string) ($this->session->get('user_email') ?? ''),
            'role'             => (string) ($this->session->get('user_role') ?? ''),
            'token_expired_at' => (string) ($this->session->get('token_expired_at') ?? ''),
        ];
    }

    protected function currentRole(): string
    {
        return (string) ($this->session->get('user_role') ?? '');
    }

    /**
     * Validasi peran ganda di level Controller (selain filter rute & API server).
     *
     * @param list<string> $allowedRoles
     */
    protected function denyUnlessRole(array $allowedRoles): ?RedirectResponse
    {
        if (! in_array($this->currentRole(), $allowedRoles, true)) {
            return redirect()->to('/dashboard')->with('error', 'Akses ditolak. Peran Anda tidak memiliki izin untuk aksi ini.');
        }

        return null;
    }

    /**
     * Jika respons API menandakan 401 (token revoked/expired), langsung arahkan ke /login.
     *
     * @param array<string, mixed> $apiResult
     */
    protected function redirectIfReloginRequired(array $apiResult): ?RedirectResponse
    {
        if (! empty($apiResult['require_relogin'])) {
            return redirect()->to('/login')->with('error', 'Sesi Anda telah berakhir atau token dicabut. Silakan login kembali.');
        }

        return null;
    }

    /**
     * Menyiapkan data bersama untuk layout modular Tabler (main.php).
     *
     * @param array<string, mixed>      $extra
     * @param array<string, mixed>|null $preloadedHealth
     *
     * @return array<string, mixed>
     */
    protected function layoutData(
        string $pageTitle,
        string $activeMenu,
        array $extra = [],
        ?array $preloadedHealth = null
    ): array {
        $apiHealth = $preloadedHealth ?? $this->api->healthCheck();

        return array_merge([
            'pageTitle'   => $pageTitle,
            'activeMenu'  => $activeMenu,
            'currentUser' => $this->currentUser(),
            'apiHealth'   => $apiHealth,
            'apiBaseUrl'  => $this->api->getBaseUrl(),
        ], $extra);
    }

    /**
     * Membangun payload health offline dari hasil API yang gagal terhubung
     * agar layout tidak melakukan pemanggilan /health ulang yang sia-sia.
     *
     * @param array<string, mixed> $failedRes
     *
     * @return array{online: bool, latency_ms: int, database: string, message: string, base_url: string}
     */
    protected function offlineHealth(array $failedRes): array
    {
        return [
            'online'     => false,
            'latency_ms' => (int) ($failedRes['latency_ms'] ?? 0),
            'database'   => 'unreachable',
            'message'    => (string) ($failedRes['message'] ?? ApiClient::UNAVAILABLE_MESSAGE),
            'base_url'   => $this->api->getBaseUrl(),
        ];
    }

    /**
     * Mengubah array errors API menjadi pesan yang mudah dibaca user.
     *
     * @param array<string, mixed> $apiResult
     */
    protected function formatApiErrorMessage(array $apiResult): string
    {
        $baseMsg = (string) ($apiResult['message'] ?? 'Permintaan gagal diproses.');
        $errors  = $apiResult['errors'] ?? null;

        if (! is_array($errors) || $errors === []) {
            return $baseMsg;
        }

        $details = [];
        foreach ($errors as $key => $val) {
            if (is_string($val) && $val !== '') {
                $details[] = $val;
            }
        }

        if ($details === []) {
            return $baseMsg;
        }

        return $baseMsg . ' (' . implode(' | ', $details) . ')';
    }
}
