# `kasir-web` (REST Client & POS Web App — Port `8081`)

Aplikasi antarmuka web POS & manajemen inventaris berbasis CodeIgniter 4 + Tabler UI (**tanpa database MySQL lokal**). Seluruh data dikonsumsi dari `gudang-api` melalui `app/Libraries/ApiClient.php`, dilengkapi pemindai barcode lokal (`html5-qrcode`) dan dukungan mode offline (`UI_USE_LOCAL_ASSETS=true`).

Untuk panduan instalasi dan operasional lengkap, lihat **[`../README.md`](../README.md)** serta **[`../docs/USER_MANUAL.md`](../docs/USER_MANUAL.md)**.
