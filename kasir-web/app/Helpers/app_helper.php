<?php

if (! function_exists('format_rupiah')) {
    /**
     * Format angka menjadi format mata uang Rupiah (contoh: Rp 15.000).
     */
    function format_rupiah(int|float|string|null $angka): string
    {
        $nilai = is_numeric($angka) ? (float) $angka : 0.0;
        $neg   = $nilai < 0;
        $abs   = abs($nilai);

        return ($neg ? '-Rp ' : 'Rp ') . number_format($abs, 0, ',', '.');
    }
}

if (! function_exists('ui_asset_url')) {
    /**
     * Mengembalikan URL aset Tabler / Bootstrap Icons / SweetAlert2
     * sesuai flag .env UI_USE_LOCAL_ASSETS (mode online CDN vs offline demo).
     */
    function ui_asset_url(string $key): string
    {
        $useLocal = filter_var(env('UI_USE_LOCAL_ASSETS', false), FILTER_VALIDATE_BOOLEAN);

        $localMap = [
            'tabler_css'    => base_url('assets/vendor/tabler/tabler.min.css'),
            'tabler_js'     => base_url('assets/vendor/tabler/tabler.min.js'),
            'icons_css'      => base_url('assets/vendor/bootstrap-icons/bootstrap-icons.min.css'),
            'sweetalert_js'  => base_url('assets/vendor/sweetalert2/sweetalert2.all.min.js'),
            'html5_qrcode_js'=> base_url('assets/vendor/html5-qrcode/html5-qrcode.min.js'),
        ];

        $cdnMap = [
            'tabler_css'     => 'https://cdn.jsdelivr.net/npm/@tabler/core@1.0.0-beta20/dist/css/tabler.min.css',
            'tabler_js'      => 'https://cdn.jsdelivr.net/npm/@tabler/core@1.0.0-beta20/dist/js/tabler.min.js',
            'icons_css'      => 'https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css',
            'sweetalert_js'  => 'https://cdn.jsdelivr.net/npm/sweetalert2@11',
            'html5_qrcode_js'=> 'https://cdn.jsdelivr.net/npm/html5-qrcode@2.3.8/html5-qrcode.min.js',
        ];

        if ($useLocal && isset($localMap[$key])) {
            return $localMap[$key];
        }

        return $cdnMap[$key] ?? '';
    }
}

if (! function_exists('format_tanggal_id')) {
    function format_tanggal_id(?string $datetime): string
    {
        if ($datetime === null || trim($datetime) === '') {
            return '-';
        }

        $ts = strtotime($datetime);
        if ($ts === false) {
            return $datetime;
        }

        return date('d/m/Y H:i', $ts);
    }
}

if (! function_exists('role_label')) {
    function role_label(?string $role): string
    {
        return match ($role) {
            'supervisor'   => 'Supervisor',
            'admin_gudang' => 'Admin Gudang',
            'kasir'        => 'Kasir',
            default        => ucfirst((string) $role),
        };
    }
}

if (! function_exists('role_badge_class')) {
    function role_badge_class(?string $role): string
    {
        return match ($role) {
            'supervisor'   => 'bg-green-lt text-green',
            'admin_gudang' => 'bg-blue-lt text-blue',
            'kasir'        => 'bg-teal-lt text-teal',
            default        => 'bg-secondary-lt text-secondary',
        };
    }
}

if (! function_exists('generate_uuid_v4')) {
    function generate_uuid_v4(): string
    {
        $bytes    = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
    }
}
