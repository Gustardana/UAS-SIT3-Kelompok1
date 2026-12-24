<?php

namespace App\Libraries;

class AuthContext
{
    private ?array $user = null;
    private ?array $token = null;
    private string $requestId = '';
    private float $startTime = 0.0;
    private ?string $logSummary = null;

    public function resetRequest(string $requestId): void
    {
        $this->user       = null;
        $this->token      = null;
        $this->requestId  = $requestId;
        $this->startTime  = microtime(true);
        $this->logSummary = null;
    }

    public function clearAuth(): void
    {
        $this->user  = null;
        $this->token = null;
    }

    public function setAuth(array $user, array $token): void
    {
        $this->user  = $user;
        $this->token = $token;
    }

    public function getUser(): ?array
    {
        return $this->user;
    }

    public function getToken(): ?array
    {
        return $this->token;
    }

    public function getRequestId(): string
    {
        if ($this->requestId === '') {
            $this->requestId = self::generateUuidV4();
        }

        return $this->requestId;
    }

    public function getStartTime(): float
    {
        return $this->startTime > 0.0 ? $this->startTime : microtime(true);
    }

    public function setLogSummary(?string $summary): void
    {
        $this->logSummary = $summary;
    }

    public function getLogSummary(): ?string
    {
        return $this->logSummary;
    }

    public static function generateUuidV4(): string
    {
        $bytes    = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
    }
}
