# Arsitektur Sistem Informasi Terintegrasi: `gudang-api` & `kasir-web`

Dokumen ini merupakan cetak biru resmi **Tahap 1 (Requirement Planning, Arsitektur Sistem & Workspace Setup)** dan **Tahap 2 (Desain Database 8 Tabel & Wireframe 5 Layar Inti)** untuk proyek Sistem Informasi Terintegrasi berbasis arsitektur **Dual-App CodeIgniter 4**. Kontrak endpoint `/api/v1/*` secara rinci terdokumentasi di `docs/API_SPEC.md`.

---

## 1. Ringkasan Eksekutif & Ruang Lingkup RAD (Prinsip 80:20)

Sistem dirancang untuk memisahkan secara tegas antara **layanan pusat pengelolaan inventaris & data** (`gudang-api`) dan **aplikasi operasional kasir / front-office** (`kasir-web`). Pendekatan Rapid Application Development (RAD) dengan prinsip 80:20 diterapkan untuk memfokuskan pengerjaan pada alur inti bernilai tinggi (autentikasi token, RBAC 3 peran, manajemen stok, transaksi POS atomik multi-item dengan `Idempotency-Key`, pembatalan/void transaksi, audit trail, dan notifikasi stok minimum) agar seluruh integrasi dapat diselesaikan dan diuji menyeluruh sebelum tenggat **4 Januari 2027**.

### Komponen Utama Ekosistem

| Komponen | Direktori | Port Lokal | Peran Arsitektural | Ketergantungan Database |
| :--- | :--- | :---: | :--- | :--- |
| **Server Gudang (REST Server)** | `gudang-api/` | `8080` | Pemilik tunggal logika bisnis inventaris, autentikasi Bearer Token, RBAC, transaksi atomik (`FOR UPDATE`), buku besar mutasi stok, log integrasi, dan pemicu Webhook Telegram. | **Ya** (`db_gudang`, MySQL/MariaDB InnoDB, `utf8mb4`) |
| **Web Kasir (REST Client & POS)** | `kasir-web/` | `8081` | Aplikasi web POS dan back-office klien yang berkomunikasi 100% melalui HTTP/JSON (`CURLRequest`) ke `gudang-api`. | **Tidak (ZERO local business database)** |
| **Layanan Eksternal (Notifikasi)** | Telegram Bot API | HTTPS `443` | Penerima peringatan otomatis (*Low-Stock Alert*) saat `stok <= min_stok` pasca-transaksi atau penyesuaian stok. | Tidak ada (eksternal, mode simulasi log bila offline/tanpa kredensial) |

### Aturan Arsitektur Wajib (Non-Negotiable Guardrails)

1. **Murni CodeIgniter 4 (PHP 8.1+):** Menggunakan komponen native CI4 (`Model`, `Migration`, `Seeder`, `FilterInterface`, `CURLRequest`, `Services`, `View`). Tidak mencampur sintaks framework lain.
2. **Pemisahan Data Ketat (Zero Local DB di Client):** `kasir-web` tidak memiliki koneksi database lokal untuk data bisnis maupun konfigurasi database aktif di `.env`. Seluruh operasi baca/tulis wajib melalui endpoint `/api/v1/*` milik `gudang-api`.
3. **Standar Kode Status HTTP Nyata:** `gudang-api` wajib mengembalikan kode status HTTP yang akurat (`200`, `201`, `400`, `401`, `403`, `404`, `409`, `422`, `500`) dan tidak boleh membungkus error dengan HTTP `200`.
4. **Format JSON Envelope Seragam:** Seluruh respons API mengikuti struktur baku:
   ```json
   {
     "code": 200,
     "status": true,
     "message": "Pesan ringkas yang jelas",
     "data": {},
     "errors": null,
     "meta": null
   }
   ```
5. **Tanpa Hard-Code Konfigurasi:** URL API, timeout, token, kredensial database, dan kredensial Telegram wajib dimuat melalui berkas `.env`.

---

## 2. Struktur Direktori Workspace

```text
UAS-SIT3-Kelompok1/
├── gudang-api/                     # CodeIgniter 4 REST Server & Inventory Engine (Port 8080)
│   ├── app/
│   │   ├── Config/                 # Routes (/api/v1/*), Filters, App, Session, Database
│   │   ├── Controllers/Api/        # BaseApiController & resource controllers (Tahap 3)
│   │   ├── Database/               # 8 Migrations & DemoSeeder (Tahap 3)
│   │   ├── Filters/                # CorsFilter, AuthTokenFilter, RoleFilter, ApiLoggerFilter
│   │   ├── Models/                 # Model CI4 untuk 8 tabel db_gudang
│   │   └── Services/               # TransaksiService, WebhookService
│   ├── tests/feature/              # PHPUnit automated integration tests (Tahap 4)
│   └── .env                        # Konfigurasi MySQL db_gudang, CORS, Telegram Webhook
│
├── kasir-web/                      # CodeIgniter 4 REST Client & POS Web App (Port 8081)
│   ├── app/
│   │   ├── Config/                 # App, Session terisolasi, Filters, Routes web
│   │   ├── Controllers/            # Auth, Dashboard, Pos, Produk, Stok, Transaksi, Log
│   │   ├── Filters/                # WebAuthFilter & validasi akses berbasis role
│   │   ├── Helpers/                # format_rupiah() & helper tampilan
│   │   ├── Libraries/              # ApiClient (wrapper CURLRequest + retry & error map)
│   │   └── Views/                  # Layout Tabler modular (layouts/, pos/, transaksi/, dll.)
│   ├── public/assets/              # custom.css & vendor/ (aset offline demo Tahap 7)
│   └── .env                        # API_BASE_URL, API_TIMEOUT, UI_USE_LOCAL_ASSETS (tanpa DB)
│
└── docs/
    ├── ARCHITECTURE.md             # Dokumen arsitektur, RBAC Matrix, Mermaid & stack UI (Tahap 1)
    ├── API_SPEC.md                 # Kontrak Endpoint v1 lengkap (Tahap 2)
    ├── TEST_REPORT.md              # Laporan pengujian integrasi, black-box & fault injection (Tahap 6)
    ├── USER_MANUAL.md              # Panduan operasional & skenario demo UAS (Tahap 7)
    └── postman/                    # Postman Collection v2.1 & Environment JSON (Tahap 4)
```

---

## 3. Arsitektur Tingkat Tinggi & Diagram Alur Integrasi (Mermaid)

### 3.1 Arsitektur Komunikasi Dual-App & Pipeline Server

```mermaid
flowchart LR
    User["Pengguna Browser (Admin Gudang / Kasir / Supervisor)"]

    subgraph ClientApp["kasir-web (CI4 REST Client - Port 8081, Zero Local DB)"]
        UI["Tabler UI Views (Bootstrap 5 + Vanilla JS)"]
        WebFilter["WebAuthFilter & Role Check"]
        WebCtrl["Web Controllers (Dashboard, POS, Produk, Stok, Transaksi, Log)"]
        SessionStore["CI4 File Session (Token & Profil User)"]
        ApiClient["ApiClient Library (CURLRequest + Retry + Error Mapping)"]
    end

    subgraph ServerApp["gudang-api (CI4 REST Server - Port 8080)"]
        Cors["CorsFilter"]
        Logger["ApiLoggerFilter (INBOUND_API)"]
        Auth["AuthTokenFilter (Bearer Token)"]
        Role["RoleFilter (RBAC 3 Role)"]
        ApiCtrl["API v1 Controllers (/api/v1/*)"]
        TrxSvc["TransaksiService (Idempotency + DB Transaction + FOR UPDATE)"]
        HookSvc["WebhookService (Async/Safe Low-Stock Alert)"]
        Models["CI4 Models (8 Tabel)"]
    end

    DB[("MySQL db_gudang (InnoDB utf8mb4)")]
    Telegram["Telegram Bot API / Outbound Webhook"]

    User <-->|"HTTP HTML / Form + CSRF"| UI
    UI --> WebFilter
    WebFilter --> WebCtrl
    WebCtrl <--> SessionStore
    WebCtrl --> ApiClient

    ApiClient -->|"REST JSON over HTTP (Bearer Token, Idempotency-Key, X-Request-Id)"| Cors
    Cors --> Logger
    Logger --> Auth
    Auth --> Role
    Role --> ApiCtrl
    ApiCtrl --> TrxSvc
    ApiCtrl --> Models
    TrxSvc --> Models
    Models <--> DB
    TrxSvc -.->|"Post-Commit try-catch jika stok <= min_stok"| HookSvc
    HookSvc -.->|"HTTPS POST (atau log simulasi jika offline)"| Telegram
    HookSvc -.->|"Catat OUTBOUND_WEBHOOK"| DB
    Logger -.->|"Catat INBOUND_API + duration_ms"| DB
```

### 3.2 Sequence Diagram: Checkout POS Multi-Item, Idempotency-Key & Low-Stock Webhook

Alur berikut menjamin integritas stok terhadap *double-submit*, *race condition*, kegagalan parsial keranjang multi-item, serta kegagalan jaringan eksternal ke Telegram Bot API.

```mermaid
sequenceDiagram
    autonumber
    actor Kasir as Kasir / Supervisor
    participant Web as kasir-web (:8081) PosController & ApiClient
    participant Filter as gudang-api (:8080) Filter Pipeline
    participant Svc as gudang-api TransaksiService
    participant DB as MySQL db_gudang
    participant Hook as gudang-api WebhookService
    participant TG as Telegram Bot API

    Kasir->>Web: Klik "Proses Checkout" (keranjang multi-item, metode_bayar, bayar)
    Web->>Web: Generate / ambil UUID Idempotency-Key sesi checkout
    Web->>Filter: POST /api/v1/transaksi (Bearer Token, Idempotency-Key, X-Request-Id)

    Filter->>Filter: CorsFilter & mulai timer ApiLoggerFilter
    Filter->>DB: AuthTokenFilter validasi token (revoked_at IS NULL, expired_at > NOW)
    alt Token tidak valid / kedaluwarsa
        Filter-->>Web: 401 Unauthorized (JSON Envelope)
        Web->>Web: Hapus session lokal & redirect ke /login
    else Role bukan kasir/supervisor
        Filter-->>Web: 403 Forbidden (JSON Envelope)
    else Autentikasi & Role valid
        Filter->>Svc: checkout(user, payload, idempotencyKey)
        Svc->>DB: Cek transaksi_header WHERE idempotency_key = ?
        alt Idempotency-Key sudah pernah diproses (Replay / Double Submit)
            DB-->>Svc: Data transaksi sebelumnya ditemukan
            Svc-->>Filter: 200 OK ("Idempotent replay", data transaksi lama tanpa potong stok ulang)
            Filter->>DB: Simpan integration_logs (INBOUND_API, 200)
            Filter-->>Web: 200 OK + data transaksi lama
            Web-->>Kasir: Arahkan ke Struk /transaksi/struk/{id}
        else Transaksi baru
            Svc->>Svc: Validasi items tidak kosong, qty > 0, gabung produk_id duplikat, urutkan produk_id ASC
            Svc->>DB: BEGIN TRANSACTION (transBegin)
            loop Setiap item terurut (cegah deadlock)
                Svc->>DB: SELECT * FROM produk WHERE id = ? AND deleted_at IS NULL FOR UPDATE
                DB-->>Svc: Data produk terkunci (stok & harga_jual server)
            end

            alt Produk tidak ditemukan atau stok < qty atau bayar < total_harga (TUNAI)
                Svc->>DB: ROLLBACK (transRollback)
                Svc-->>Filter: 409 Conflict / 422 Unprocessable Entity (detail produk & sisa stok)
                Filter->>DB: Simpan integration_logs (INBOUND_API, 409/422)
                Filter-->>Web: 409 / 422 JSON Envelope
                Web-->>Kasir: Tampilkan pesan error validasi/stok pada halaman POS
            else Semua stok mencukupi & pembayaran valid
                Svc->>Svc: Hitung total_harga & kembalian di sisi server
                Svc->>DB: INSERT transaksi_header & transaksi_detail
                Svc->>DB: UPDATE produk SET stok = stok - qty
                Svc->>DB: INSERT stok_mutasi (tipe = OUT)
                Svc->>DB: COMMIT (transCommit)

                opt Ada produk terdampak dengan stok <= min_stok
                    Svc->>Hook: notifyLowStockIfNeeded(affectedProducts) [dalam try-catch]
                    alt TELEGRAM_BOT_TOKEN & CHAT_ID terisi dan online
                        Hook->>TG: POST /bot{token}/sendMessage (pesan peringatan stok minimum)
                        TG-->>Hook: HTTP 200 / status respons Telegram
                    else Kredensial kosong atau jaringan offline/timeout
                        Hook->>Hook: Bangun payload simulasi alert (tanpa melempar error ke checkout)
                    end
                    Hook->>DB: INSERT integration_logs (direction = OUTBOUND_WEBHOOK)
                end

                Svc-->>Filter: 201 Created + data header & detail transaksi
                Filter->>DB: INSERT integration_logs (INBOUND_API, 201, duration_ms)
                Filter-->>Web: 201 Created JSON Envelope
                Web->>Web: Kosongkan keranjang & reset Idempotency-Key
                Web-->>Kasir: Redirect ke halaman Struk 80mm (/transaksi/struk/{id})
            end
        end
    end
```

### 3.3 Sequence Diagram: Void Transaksi (Khusus Supervisor)

```mermaid
sequenceDiagram
    autonumber
    actor Sup as Supervisor
    participant Web as kasir-web (:8081) TransaksiController & ApiClient
    participant API as gudang-api (:8080) RoleFilter & TransaksiService
    participant DB as MySQL db_gudang

    Sup->>Web: Klik "Void Transaksi" pada transaksi berstatus PAID
    Web->>API: POST /api/v1/transaksi/{id}/void (Bearer Token)
    API->>API: Verifikasi token (401 jika tidak valid) & role == supervisor (403 jika bukan)
    API->>DB: BEGIN TRANSACTION
    API->>DB: SELECT transaksi_header FOR UPDATE & transaksi_detail
    alt Transaksi tidak ditemukan atau sudah VOID
        API->>DB: ROLLBACK
        API-->>Web: 404 Not Found / 409 Conflict
    else Status masih PAID
        API->>DB: Lock produk terkait (urut produk_id ASC, FOR UPDATE)
        API->>DB: UPDATE transaksi_header SET status = VOID
        API->>DB: UPDATE produk SET stok = stok + qty (setiap item)
        API->>DB: INSERT stok_mutasi (tipe = VOID_RETURN)
        API->>DB: COMMIT
        API->>DB: INSERT integration_logs (INBOUND_API, 200)
        API-->>Web: 200 OK (Transaksi berhasil dibatalkan & stok dikembalikan)
        Web-->>Sup: Perbarui status VOID & tampilkan notifikasi sukses
    end
```

---

## 4. Matriks Hak Akses (RBAC Matrix - 3 Peran)

Kontrol akses diterapkan secara berlapis (*defense-in-depth*):
1. **Otorisasi Utama (Server-Side di `gudang-api`):** `AuthTokenFilter` memvalidasi token aktif di `user_tokens`, kemudian `RoleFilter` memeriksa kecocokan `users.role` terhadap daftar peran yang diizinkan pada setiap rute `/api/v1/*`. Kegagalan otorisasi wajib mengembalikan `403 Forbidden`.
2. **Kontrol Navigasi & Halaman (Client-Side di `kasir-web`):** `WebAuthFilter` memeriksa sesi login aktif, sidebar menyembunyikan menu yang tidak sesuai dengan `user_role`, dan setiap Controller memverifikasi peran sebelum memanggil endpoint terbatas.

### 4.1 Ringkasan Tanggung Jawab Peran

| Peran (`users.role`) | Akun Demo (Tahap 3) | Fokus Operasional |
| :--- | :--- | :--- |
| **`admin_gudang`** | `admin@gudang.com` | Pengelolaan master Kategori, master Produk (CRUD + Soft Delete), Restock (`IN`) & Adjustment stok, pemantauan Dashboard, serta pemantauan Log Integrasi. |
| **`kasir`** | `kasir@gudang.com` | Melihat katalog Produk/Kategori, memproses transaksi Checkout POS multi-item, melihat Riwayat Transaksi, dan mencetak Struk 80mm. |
| **`supervisor`** | `supervisor@gudang.com` | Hak akses penuh gabungan `admin_gudang` + `kasir`, ditambah wewenang eksklusif **Void Transaksi** (`PAID` ke `VOID`) dan akses penuh Laporan Penjualan / Dashboard. |

### 4.2 Matriks Akses Endpoint API & Modul Fitur

Keterangan: **Ya** = Diizinkan, **Tidak** = Ditolak (`403 Forbidden` di API; menu disembunyikan & akses diblokir di UI).

| Modul / Fitur | Endpoint API (`/api/v1/...`) | Method | Public (Tanpa Token) | `kasir` | `admin_gudang` | `supervisor` |
| :--- | :--- | :---: | :---: | :---: | :---: | :---: |
| Health Check Server & DB | `/health` | `GET` | Ya | Ya | Ya | Ya |
| Registrasi Akun (default `kasir`) | `/auth/register` | `POST` | Ya | Ya | Ya | Ya |
| Login & Terbitkan Bearer Token | `/auth/login` | `POST` | Ya | Ya | Ya | Ya |
| Profil Pengguna Aktif | `/auth/me` | `GET` | Tidak (`401`) | Ya | Ya | Ya |
| Logout & Revoke Token | `/auth/logout` | `POST` | Tidak (`401`) | Ya | Ya | Ya |
| Dashboard Ringkasan & Low-Stock | `/dashboard/summary` | `GET` | Tidak (`401`) | Ya | Ya | Ya |
| Lihat Daftar Kategori | `/kategori` | `GET` | Tidak (`401`) | Ya | Ya | Ya |
| Tambah / Ubah / Hapus Kategori | `/kategori`, `/kategori/{id}` | `POST`, `PUT`, `DELETE` | Tidak (`401`) | Tidak (`403`) | Ya | Ya |
| Lihat Daftar & Detail Produk | `/produk`, `/produk/{id}` | `GET` | Tidak (`401`) | Ya | Ya | Ya |
| Tambah / Ubah / Soft-Delete Produk | `/produk`, `/produk/{id}` | `POST`, `PUT`, `DELETE` | Tidak (`401`) | Tidak (`403`) | Ya | Ya |
| Lihat Kartu Stok (Mutasi) | `/stok/mutasi` | `GET` | Tidak (`401`) | Tidak (`403`) | Ya | Ya |
| Restock (`IN`) & Adjustment Stok | `/stok/mutasi` | `POST` | Tidak (`401`) | Tidak (`403`) | Ya | Ya |
| Lihat Riwayat & Detail Struk Transaksi | `/transaksi`, `/transaksi/{id}` | `GET` | Tidak (`401`) | Ya | Ya | Ya |
| Checkout POS Multi-Item | `/transaksi` | `POST` | Tidak (`401`) | Ya | Tidak (`403`) | Ya |
| **Void Transaksi (`PAID` ke `VOID`)** | `/transaksi/{id}/void` | `POST` | Tidak (`401`) | Tidak (`403`) | Tidak (`403`) | **Ya** |
| Monitor Log Integrasi (API & Webhook) | `/logs/integration` | `GET` | Tidak (`401`) | Tidak (`403`) | Ya | Ya |

> **Catatan Implementasi UI `kasir-web`:**
> - Menu **POS Kasir** ditampilkan untuk `kasir` dan `supervisor`.
> - Menu **Master Kategori**, **Master Produk**, **Restock / Kartu Stok**, dan **Monitor Log Integrasi** ditampilkan untuk `admin_gudang` dan `supervisor`.
> - Tombol **Void Transaksi** pada halaman Riwayat/Detail Transaksi hanya dirender untuk `supervisor` dan tetap dilindungi oleh `RoleFilter` di `gudang-api`.

---

## 5. Konfirmasi Stack UI & Frontend (`kasir-web` - Tabler UI)

Seluruh antarmuka pengguna pada `kasir-web` dikunci menggunakan **Tabler UI** (berbasis **Bootstrap 5**) dengan **Vanilla JavaScript** murni: **tanpa jQuery** dan **tanpa pipeline build Node.js/Vite**, sehingga proyek siap dijalankan langsung oleh PHP/CodeIgniter 4 dengan overhead deployment minimal.

### 5.1 Paket Library & Versi Terkunci

| Komponen UI | Sumber CDN Default (`UI_USE_LOCAL_ASSETS=false`) | Fallback Offline Demo (`UI_USE_LOCAL_ASSETS=true`, Tahap 7) |
| :--- | :--- | :--- |
| **Tabler Core CSS** | `https://cdn.jsdelivr.net/npm/@tabler/core@1.0.0-beta20/dist/css/tabler.min.css` | `public/assets/vendor/tabler/tabler.min.css` |
| **Tabler Core JS** | `https://cdn.jsdelivr.net/npm/@tabler/core@1.0.0-beta20/dist/js/tabler.min.js` | `public/assets/vendor/tabler/tabler.min.js` |
| **Bootstrap Icons** | `https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css` | `public/assets/vendor/bootstrap-icons/bootstrap-icons.min.css` |
| **SweetAlert2** | `https://cdn.jsdelivr.net/npm/sweetalert2@11` | `public/assets/vendor/sweetalert2/sweetalert2.all.min.js` |
| **Override Tema Lokal** | `public/assets/css/custom.css` | `public/assets/css/custom.css` |

### 5.2 Struktur Layout Modular CI4 (`kasir-web/app/Views/layouts/`)

1. **`main.php`** (Layout Aplikasi Terautentikasi):
   - Struktur baku Tabler: `<div class="page">` -> `<aside class="navbar navbar-vertical navbar-expand-lg d-print-none">` (`sidebar.php`) -> `<div class="page-wrapper">` -> `topbar.php` (`d-print-none`) -> `<div class="page-body"><div class="container-xl"><?= $this->renderSection('content') ?></div></div>`.
2. **`auth.php`** (Layout Login):
   - Struktur terpusat Tabler: `page page-center` dengan `container container-tight py-4`.
3. **`sidebar.php`** & **`topbar.php`**:
   - Navigasi dinamis berdasarkan `user_role` dari sesi.
   - Indikator status koneksi `gudang-api` secara langsung di `topbar.php`: `status-dot status-dot-animated bg-green` saat Online (disertai latency ms di Dashboard) dan `bg-red` saat Offline.

### 5.3 Identitas Visual & Aturan Halaman Khusus

- **Palet Warna (`public/assets/css/custom.css`):**
  - Aksen Utama (Forest Green): `--tblr-primary: #1b5e20`
  - Peringatan Stok Menipis (*Low-Stock*): Amber/Mustard `#d97706`
  - Error / Status Void: Red `#d63939`
  - Latar Bersih Aplikasi: `#f6f8fb`
- **Format Mata Uang:** Seluruh nominal harga, subtotal, bayar, kembalian, dan omzet wajib diformat melalui helper `format_rupiah($angka)` (contoh keluaran: `Rp 15.000`).
- **Halaman POS (`app/Views/pos/index.php`):** Tata letak 2 kolom (`col-lg-7` untuk katalog produk + filter kategori + pencarian + badge stok; `col-lg-5` untuk keranjang belanja *sticky*, kontrol qty `+/-`, pilihan metode bayar `TUNAI`/`QRIS`/`TRANSFER`, kalkulasi kembalian otomatis via Vanilla JS, dan tombol Checkout).
- **Halaman Struk (`app/Views/transaksi/struk.php`):** Kontainer selebar `80mm` khusus printer termal/cetak browser dengan kelas `d-print-none` pada navigasi dan tombol aksi agar langsung rapi saat `window.print()`.
- **Keamanan Output & Form:** Seluruh data yang berasal dari API wajib di-escape memakai `esc($var)` (anti-XSS) dan seluruh form mutasi wajib menyertakan `csrf_field()`.

---

## 6. Keamanan, Ketangguhan (Resilience) & Isolasi Lingkungan

### 6.1 Kontrol Keamanan

| Aspek | Implementasi di `gudang-api` | Implementasi di `kasir-web` |
| :--- | :--- | :--- |
| **Password** | `password_hash(..., PASSWORD_DEFAULT)` & `password_verify()` | Dikirim melalui JSON body ke `/api/v1/auth/login` tanpa pernah disimpan lokal |
| **Token Sesi API** | `bin2hex(random_bytes(50))` (100 karakter hex), masa berlaku +24 jam (`expired_at`), mendukung pencabutan eksplisit (`revoked_at`) | Disimpan di CI4 server-side Session (`writable/session`), disisipkan otomatis di header `Authorization: Bearer` oleh `ApiClient` |
| **Integritas Transaksi** | Database Transaction + Row-Level Locking (`SELECT ... FOR UPDATE`) dengan pengurutan `produk_id ASC` + validasi unik `Idempotency-Key` | Generate UUID `Idempotency-Key` per sesi checkout; retry otomatis di `ApiClient` hanya diizinkan untuk metode `GET` atau request yang membawa `Idempotency-Key` |
| **Proteksi Web & CORS** | `CorsFilter` membatasi origin sesuai `.env` (`http://localhost:8081`) dan mengizinkan header `Authorization`, `Content-Type`, `Idempotency-Key`, `X-Request-Id` | `csrf_field()` di seluruh form HTML, `esc()` pada seluruh output view, serta redirect otomatis ke `/login` saat menerima HTTP `401` |

### 6.2 Strategi Isolasi Port & Sesi Dual-App (Localhost)

Karena kedua aplikasi berjalan pada host yang sama (`localhost`) dengan port berbeda (`8080` dan `8081`), browser berbagi namespace cookie antar-port pada domain `localhost`. Untuk mencegah konflik cookie sesi atau CSRF antar-aplikasi, masing-masing proyek diisolasi sebagai berikut:

| Parameter Konfigurasi | `gudang-api` (`:8080`) | `kasir-web` (`:8081`) |
| :--- | :--- | :--- |
| `app.baseURL` | `http://localhost:8080/` | `http://localhost:8081/` |
| `session.cookieName` | `gudang_api_session` | `kasir_web_session` |
| `security.cookieName` (CSRF) | `gudang_csrf_cookie` | `kasir_csrf_cookie` |
| Penyimpanan Sesi | `gudang-api/writable/session` (stateless untuk `/api/v1/*`) | `kasir-web/writable/session` (menyimpan token Bearer & profil user) |
| Koneksi Database | Aktif: MySQLi `db_gudang` (`127.0.0.1:3306`) | **Nonaktif** (tidak ada konfigurasi DB di `.env`) |

### 6.3 Matriks Variabel `.env` Wajib

**`gudang-api/.env`:**
- `CI_ENVIRONMENT = development`
- `app.baseURL = 'http://localhost:8080/'`
- `database.default.hostname = 127.0.0.1`, `database.default.database = db_gudang`, `database.default.username = root`, `database.default.password = ''`, `database.default.DBDriver = MySQLi`, `database.default.port = 3306`
- `API_TOKEN_TTL_HOURS = 24`
- `CORS_ALLOWED_ORIGINS = 'http://localhost:8081,http://127.0.0.1:8081'`
- `TELEGRAM_BOT_TOKEN = ''` & `TELEGRAM_CHAT_ID = ''` (opsional; jika kosong, `WebhookService` tetap mencatat payload simulasi ke `integration_logs`)
- `WEBHOOK_TIMEOUT = 5`

**`kasir-web/.env`:**
- `CI_ENVIRONMENT = development`
- `app.baseURL = 'http://localhost:8081/'`
- `API_BASE_URL = 'http://localhost:8080/api/v1'`
- `API_TIMEOUT = 10`
- `API_CONNECT_TIMEOUT = 3`
- `API_MAX_RETRIES = 2`
- `UI_USE_LOCAL_ASSETS = false`
- *Tidak ada blok `database.default.*` yang diaktifkan.*

---

## 7. Desain Database Ternormalisasi (`db_gudang` - 8 Tabel)

Seluruh data bisnis dimiliki secara eksklusif oleh `gudang-api` di dalam database MySQL/MariaDB bernama **`db_gudang`** dengan konfigurasi wajib:
- **Storage Engine:** `InnoDB` (mendukung transaksi ACID, *Foreign Key Constraints*, dan *Row-Level Locking* `SELECT ... FOR UPDATE`).
- **Charset & Collation:** `utf8mb4` / `utf8mb4_general_ci`.
- **Konvensi Primary Key & Foreign Key:** Seluruh kunci utama (`id`) dan kunci asing (`*_id`) bertipe `INT UNSIGNED` agar tipe data konsisten dan bebas galat *errno 150* saat migrasi.
- **Konvensi Timestamp:** Waktu tersimpan dalam zona waktu aplikasi `Asia/Jakarta` (`DATETIME`).

### 7.1 Diagram ERD (Mermaid)

```mermaid
erDiagram
    users ||--o{ user_tokens : "memiliki (ON DELETE CASCADE)"
    users ||--o{ transaksi_header : "memproses (ON DELETE RESTRICT)"
    users ||--o{ stok_mutasi : "mencatat (ON DELETE RESTRICT)"
    kategori ||--o{ produk : "mengelompokkan (ON DELETE RESTRICT)"
    transaksi_header ||--|{ transaksi_detail : "memuat (ON DELETE CASCADE)"
    produk ||--o{ transaksi_detail : "terjual pada (ON DELETE RESTRICT)"
    produk ||--o{ stok_mutasi : "memiliki histori (ON DELETE RESTRICT)"

    users {
        int id PK "INT UNSIGNED AUTO_INCREMENT"
        varchar nama "VARCHAR(150) NOT NULL"
        varchar email UK "VARCHAR(150) NOT NULL UNIQUE"
        varchar password "VARCHAR(255) NOT NULL (PASSWORD_DEFAULT)"
        enum role "ENUM('admin_gudang','kasir','supervisor') DEFAULT 'kasir'"
        tinyint is_active "TINYINT(1) NOT NULL DEFAULT 1"
        datetime created_at "DATETIME NULL"
        datetime updated_at "DATETIME NULL"
    }

    user_tokens {
        int id PK "INT UNSIGNED AUTO_INCREMENT"
        int user_id FK "INT UNSIGNED NOT NULL -> users.id (CASCADE)"
        varchar auth_key UK "VARCHAR(128) NOT NULL UNIQUE (100 hex)"
        varchar device_info "VARCHAR(255) NULL"
        datetime expired_at "DATETIME NOT NULL"
        datetime revoked_at "DATETIME NULL"
        datetime created_at "DATETIME NULL"
    }

    kategori {
        int id PK "INT UNSIGNED AUTO_INCREMENT"
        varchar kode_kategori UK "VARCHAR(30) NOT NULL UNIQUE"
        varchar nama_kategori "VARCHAR(100) NOT NULL"
        datetime created_at "DATETIME NULL"
        datetime updated_at "DATETIME NULL"
    }

    produk {
        int id PK "INT UNSIGNED AUTO_INCREMENT"
        int kategori_id FK "INT UNSIGNED NOT NULL -> kategori.id (RESTRICT)"
        varchar kode_produk UK "VARCHAR(50) NOT NULL UNIQUE"
        varchar nama_produk "VARCHAR(200) NOT NULL"
        int harga_beli "INT UNSIGNED NOT NULL DEFAULT 0"
        int harga_jual "INT UNSIGNED NOT NULL DEFAULT 0"
        int stok "INT NOT NULL DEFAULT 0"
        int min_stok "INT NOT NULL DEFAULT 5"
        tinyint is_active "TINYINT(1) NOT NULL DEFAULT 1"
        datetime created_at "DATETIME NULL"
        datetime updated_at "DATETIME NULL"
        datetime deleted_at "DATETIME NULL (SoftDeletes)"
    }

    transaksi_header {
        int id PK "INT UNSIGNED AUTO_INCREMENT"
        varchar kode_transaksi UK "VARCHAR(50) NOT NULL UNIQUE (TRX-YYYYMMDD-XXXX)"
        int user_id FK "INT UNSIGNED NOT NULL -> users.id (RESTRICT)"
        varchar idempotency_key UK "VARCHAR(64) NOT NULL UNIQUE"
        int total_item "INT NOT NULL"
        bigint total_harga "BIGINT UNSIGNED NOT NULL"
        bigint bayar "BIGINT UNSIGNED NOT NULL"
        bigint kembalian "BIGINT UNSIGNED NOT NULL DEFAULT 0"
        enum metode_bayar "ENUM('TUNAI','QRIS','TRANSFER') DEFAULT 'TUNAI'"
        enum status "ENUM('PAID','VOID') NOT NULL DEFAULT 'PAID'"
        datetime tanggal "DATETIME NOT NULL"
        datetime created_at "DATETIME NULL"
        datetime updated_at "DATETIME NULL"
    }

    transaksi_detail {
        int id PK "INT UNSIGNED AUTO_INCREMENT"
        int transaksi_id FK "INT UNSIGNED NOT NULL -> transaksi_header.id (CASCADE)"
        int produk_id FK "INT UNSIGNED NOT NULL -> produk.id (RESTRICT)"
        varchar nama_produk_snapshot "VARCHAR(200) NOT NULL"
        int harga_satuan "INT UNSIGNED NOT NULL"
        int qty "INT UNSIGNED NOT NULL"
        bigint subtotal "BIGINT UNSIGNED NOT NULL"
    }

    stok_mutasi {
        int id PK "INT UNSIGNED AUTO_INCREMENT"
        int produk_id FK "INT UNSIGNED NOT NULL -> produk.id (RESTRICT)"
        int user_id FK "INT UNSIGNED NOT NULL -> users.id (RESTRICT)"
        enum tipe "ENUM('IN','OUT','ADJUSTMENT','VOID_RETURN') NOT NULL"
        int qty_perubahan "INT NOT NULL (+/-)"
        int stok_sebelum "INT NOT NULL"
        int stok_sesudah "INT NOT NULL"
        varchar referensi_kode "VARCHAR(64) NULL"
        varchar keterangan "VARCHAR(255) NULL"
        datetime created_at "DATETIME NULL"
    }

    integration_logs {
        int id PK "INT UNSIGNED AUTO_INCREMENT"
        varchar request_id "VARCHAR(64) NOT NULL"
        enum direction "ENUM('INBOUND_API','OUTBOUND_WEBHOOK') NOT NULL"
        varchar endpoint "VARCHAR(255) NOT NULL"
        varchar method "VARCHAR(10) NOT NULL"
        int http_status "INT NOT NULL"
        int duration_ms "INT NOT NULL DEFAULT 0"
        text summary "TEXT NULL"
        datetime created_at "DATETIME NULL"
    }
```

> Catatan: `integration_logs` bersifat tabel audit independen (*append-only* tanpa FK ke `users` atau `transaksi_header`) agar pencatatan log tetap berhasil bahkan untuk request anonim (`/health`, `/auth/login`, request gagal `401`) maupun pengiriman *outbound webhook* eksternal.

### 7.2 Kamus Data, Indeks & Aturan Integritas Referensial (`ON DELETE`)

Urutan migrasi wajib pada Tahap 3 mengikuti ketergantungan FK berikut: `001_users` -> `002_user_tokens` -> `003_kategori` -> `004_produk` -> `005_transaksi_header` -> `006_transaksi_detail` -> `007_stok_mutasi` -> `008_integration_logs`.

#### 1. Tabel `users`
| Kolom | Tipe Data SQL | Null | Default | Constraint / Keterangan |
| :--- | :--- | :---: | :--- | :--- |
| `id` | `INT UNSIGNED` | NO | `AUTO_INCREMENT` | `PRIMARY KEY` |
| `nama` | `VARCHAR(150)` | NO | - | Nama lengkap pengguna |
| `email` | `VARCHAR(150)` | NO | - | `UNIQUE (uq_users_email)` |
| `password` | `VARCHAR(255)` | NO | - | Hash `password_hash(..., PASSWORD_DEFAULT)` |
| `role` | `ENUM('admin_gudang','kasir','supervisor')` | NO | `'kasir'` | Peran RBAC |
| `is_active` | `TINYINT(1)` | NO | `1` | `1` aktif, `0` nonaktif |
| `created_at` | `DATETIME` | YES | `NULL` | Timestamp pembuatan |
| `updated_at` | `DATETIME` | YES | `NULL` | Timestamp pembaruan |

- **Indeks:** `PRIMARY (id)`, `UNIQUE uq_users_email (email)`, `INDEX idx_users_role (role)`, `INDEX idx_users_active (is_active)`.
- **Relasi FK:** Tidak ada FK keluar (tabel induk).

#### 2. Tabel `user_tokens`
| Kolom | Tipe Data SQL | Null | Default | Constraint / Keterangan |
| :--- | :--- | :---: | :--- | :--- |
| `id` | `INT UNSIGNED` | NO | `AUTO_INCREMENT` | `PRIMARY KEY` |
| `user_id` | `INT UNSIGNED` | NO | - | `FK -> users(id)` |
| `auth_key` | `VARCHAR(128)` | NO | - | `UNIQUE (uq_user_tokens_auth_key)`, isi 100 char hex |
| `device_info` | `VARCHAR(255)` | YES | `NULL` | User-Agent / keterangan klien |
| `expired_at` | `DATETIME` | NO | - | Waktu kedaluwarsa (`+24 jam` dari login) |
| `revoked_at` | `DATETIME` | YES | `NULL` | Terisi saat logout / pencabutan token |
| `created_at` | `DATETIME` | YES | `NULL` | Timestamp penerbitan |

- **Indeks:** `PRIMARY (id)`, `UNIQUE uq_user_tokens_auth_key (auth_key)`, `INDEX idx_user_tokens_user_id (user_id)`, `INDEX idx_user_tokens_lookup (auth_key, revoked_at, expired_at)`.
- **Aturan FK:** `fk_user_tokens_user` (`user_id` -> `users.id`) **`ON DELETE CASCADE ON UPDATE CASCADE`**.

#### 3. Tabel `kategori`
| Kolom | Tipe Data SQL | Null | Default | Constraint / Keterangan |
| :--- | :--- | :---: | :--- | :--- |
| `id` | `INT UNSIGNED` | NO | `AUTO_INCREMENT` | `PRIMARY KEY` |
| `kode_kategori` | `VARCHAR(30)` | NO | - | `UNIQUE (uq_kategori_kode)`, contoh `KAT-MKN` |
| `nama_kategori` | `VARCHAR(100)` | NO | - | Nama kategori produk |
| `created_at` | `DATETIME` | YES | `NULL` | Timestamp pembuatan |
| `updated_at` | `DATETIME` | YES | `NULL` | Timestamp pembaruan |

- **Indeks:** `PRIMARY (id)`, `UNIQUE uq_kategori_kode (kode_kategori)`, `INDEX idx_kategori_nama (nama_kategori)`.
- **Relasi FK:** Tidak ada FK keluar (direferensikan oleh `produk.kategori_id`).

#### 4. Tabel `produk`
| Kolom | Tipe Data SQL | Null | Default | Constraint / Keterangan |
| :--- | :--- | :---: | :--- | :--- |
| `id` | `INT UNSIGNED` | NO | `AUTO_INCREMENT` | `PRIMARY KEY` |
| `kategori_id` | `INT UNSIGNED` | NO | - | `FK -> kategori(id)` |
| `kode_produk` | `VARCHAR(50)` | NO | - | `UNIQUE (uq_produk_kode)`, contoh `PRD-001` |
| `nama_produk` | `VARCHAR(200)` | NO | - | Nama barang |
| `harga_beli` | `INT UNSIGNED` | NO | `0` | Harga modal (Rupiah, integer) |
| `harga_jual` | `INT UNSIGNED` | NO | `0` | Harga jual POS (Rupiah, integer) |
| `stok` | `INT` | NO | `0` | Stok aktual (diubah atomik lewat transaksi/mutasi) |
| `min_stok` | `INT` | NO | `5` | Ambang batas *Low-Stock Alert* (`stok <= min_stok`) |
| `is_active` | `TINYINT(1)` | NO | `1` | `1` dijual di POS, `0` nonaktif |
| `created_at` | `DATETIME` | YES | `NULL` | Timestamp pembuatan |
| `updated_at` | `DATETIME` | YES | `NULL` | Timestamp pembaruan |
| `deleted_at` | `DATETIME` | YES | `NULL` | Penanda CI4 `SoftDeletes` |

- **Indeks:** `PRIMARY (id)`, `UNIQUE uq_produk_kode (kode_produk)`, `INDEX idx_produk_kategori_id (kategori_id)`, `INDEX idx_produk_nama (nama_produk)`, `INDEX idx_produk_low_stock (stok, min_stok)`, `INDEX idx_produk_deleted_at (deleted_at)`.
- **Aturan FK:** `fk_produk_kategori` (`kategori_id` -> `kategori.id`) **`ON DELETE RESTRICT ON UPDATE CASCADE`** (kategori yang masih memiliki produk tidak dapat dihapus, menghasilkan HTTP `409 Conflict`).

#### 5. Tabel `transaksi_header`
| Kolom | Tipe Data SQL | Null | Default | Constraint / Keterangan |
| :--- | :--- | :---: | :--- | :--- |
| `id` | `INT UNSIGNED` | NO | `AUTO_INCREMENT` | `PRIMARY KEY` |
| `kode_transaksi` | `VARCHAR(50)` | NO | - | `UNIQUE (uq_transaksi_kode)`, format `TRX-YYYYMMDD-XXXX` |
| `user_id` | `INT UNSIGNED` | NO | - | `FK -> users(id)` (kasir/supervisor pemroses) |
| `idempotency_key` | `VARCHAR(64)` | NO | - | `UNIQUE (uq_transaksi_idempotency_key)` (anti double-submit) |
| `total_item` | `INT` | NO | - | Akumulasi seluruh `qty` item pada transaksi |
| `total_harga` | `BIGINT UNSIGNED` | NO | - | Total belanja hasil kalkulasi server |
| `bayar` | `BIGINT UNSIGNED` | NO | - | Nominal pembayaran dari pelanggan |
| `kembalian` | `BIGINT UNSIGNED` | NO | `0` | Selisih `bayar - total_harga` |
| `metode_bayar` | `ENUM('TUNAI','QRIS','TRANSFER')` | NO | `'TUNAI'` | Metode pembayaran |
| `status` | `ENUM('PAID','VOID')` | NO | `'PAID'` | Status transaksi aktif atau dibatalkan |
| `tanggal` | `DATETIME` | NO | - | Waktu terjadinya transaksi |
| `created_at` | `DATETIME` | YES | `NULL` | Timestamp pembuatan |
| `updated_at` | `DATETIME` | YES | `NULL` | Timestamp pembaruan (termasuk saat Void) |

- **Indeks:** `PRIMARY (id)`, `UNIQUE uq_transaksi_kode (kode_transaksi)`, `UNIQUE uq_transaksi_idempotency_key (idempotency_key)`, `INDEX idx_transaksi_user_id (user_id)`, `INDEX idx_transaksi_tanggal_status (tanggal, status)`.
- **Aturan FK:** `fk_transaksi_header_user` (`user_id` -> `users.id`) **`ON DELETE RESTRICT ON UPDATE CASCADE`** (mencegah penghapusan user yang sudah memiliki riwayat transaksi keuangan).

#### 6. Tabel `transaksi_detail`
| Kolom | Tipe Data SQL | Null | Default | Constraint / Keterangan |
| :--- | :--- | :---: | :--- | :--- |
| `id` | `INT UNSIGNED` | NO | `AUTO_INCREMENT` | `PRIMARY KEY` |
| `transaksi_id` | `INT UNSIGNED` | NO | - | `FK -> transaksi_header(id)` |
| `produk_id` | `INT UNSIGNED` | NO | - | `FK -> produk(id)` |
| `nama_produk_snapshot` | `VARCHAR(200)` | NO | - | Salinan nama produk saat transaksi terjadi |
| `harga_satuan` | `INT UNSIGNED` | NO | - | Salinan `harga_jual` server saat transaksi terjadi |
| `qty` | `INT UNSIGNED` | NO | - | Jumlah unit dibeli (`>= 1`) |
| `subtotal` | `BIGINT UNSIGNED` | NO | - | Hasil `harga_satuan * qty` |

- **Indeks:** `PRIMARY (id)`, `INDEX idx_trx_detail_transaksi_id (transaksi_id)`, `INDEX idx_trx_detail_produk_id (produk_id)`.
- **Aturan FK:**
  - `fk_trx_detail_header` (`transaksi_id` -> `transaksi_header.id`) **`ON DELETE CASCADE ON UPDATE CASCADE`**.
  - `fk_trx_detail_produk` (`produk_id` -> `produk.id`) **`ON DELETE RESTRICT ON UPDATE CASCADE`** (menjaga integritas struk historis; penghapusan produk memakai SoftDelete).

#### 7. Tabel `stok_mutasi`
| Kolom | Tipe Data SQL | Null | Default | Constraint / Keterangan |
| :--- | :--- | :---: | :--- | :--- |
| `id` | `INT UNSIGNED` | NO | `AUTO_INCREMENT` | `PRIMARY KEY` |
| `produk_id` | `INT UNSIGNED` | NO | - | `FK -> produk(id)` |
| `user_id` | `INT UNSIGNED` | NO | - | `FK -> users(id)` (pelaku mutasi) |
| `tipe` | `ENUM('IN','OUT','ADJUSTMENT','VOID_RETURN')` | NO | - | Jenis mutasi buku besar stok |
| `qty_perubahan` | `INT` | NO | - | Nilai bertanda (`+` untuk `IN`/`VOID_RETURN`, `-` untuk `OUT`, `+/-` untuk `ADJUSTMENT`) |
| `stok_sebelum` | `INT` | NO | - | Saldo stok sebelum mutasi |
| `stok_sesudah` | `INT` | NO | - | Saldo stok sesudah mutasi (`stok_sebelum + qty_perubahan`) |
| `referensi_kode` | `VARCHAR(64)` | YES | `NULL` | Kode dokumen sumber (`TRX-...`, `RESTOCK-...`, `ADJ-...`, `INIT-...`) |
| `keterangan` | `VARCHAR(255)` | YES | `NULL` | Catatan operasional mutasi |
| `created_at` | `DATETIME` | YES | `NULL` | Timestamp mutasi |

- **Indeks:** `PRIMARY (id)`, `INDEX idx_stok_mutasi_produk_created (produk_id, created_at)`, `INDEX idx_stok_mutasi_user_id (user_id)`, `INDEX idx_stok_mutasi_tipe (tipe)`, `INDEX idx_stok_mutasi_ref (referensi_kode)`.
- **Aturan FK:**
  - `fk_stok_mutasi_produk` (`produk_id` -> `produk.id`) **`ON DELETE RESTRICT ON UPDATE CASCADE`**.
  - `fk_stok_mutasi_user` (`user_id` -> `users.id`) **`ON DELETE RESTRICT ON UPDATE CASCADE`**.

#### 8. Tabel `integration_logs`
| Kolom | Tipe Data SQL | Null | Default | Constraint / Keterangan |
| :--- | :--- | :---: | :--- | :--- |
| `id` | `INT UNSIGNED` | NO | `AUTO_INCREMENT` | `PRIMARY KEY` |
| `request_id` | `VARCHAR(64)` | NO | - | ID korelasi dari header `X-Request-Id` atau UUID server |
| `direction` | `ENUM('INBOUND_API','OUTBOUND_WEBHOOK')` | NO | - | Arah komunikasi integrasi |
| `endpoint` | `VARCHAR(255)` | NO | - | Path endpoint API atau URL target Webhook (tanpa token rahasia) |
| `method` | `VARCHAR(10)` | NO | - | Metode HTTP (`GET`, `POST`, `PUT`, `DELETE`) |
| `http_status` | `INT` | NO | - | Kode status HTTP hasil eksekusi (atau `0` jika gagal koneksi outbound) |
| `duration_ms` | `INT` | NO | `0` | Lama eksekusi dalam milidetik |
| `summary` | `TEXT` | YES | `NULL` | Ringkasan pesan / payload simulasi webhook (aman tanpa password/token) |
| `created_at` | `DATETIME` | YES | `NULL` | Timestamp pencatatan log |

- **Indeks:** `PRIMARY (id)`, `INDEX idx_integration_logs_dir_created (direction, created_at)`, `INDEX idx_integration_logs_request_id (request_id)`, `INDEX idx_integration_logs_status (http_status)`.
- **Relasi FK:** Tidak ada FK (tabel log independen).

---

## 8. Spesifikasi Wireframe & Display-Action-Response (5 Layar Inti `kasir-web` - Tabler UI)

Seluruh layar pada `kasir-web` menerapkan aturan global berikut:
- **Layout & Komponen:** Tabler UI (`@tabler/core@1.0.0-beta20`), Bootstrap Icons (`1.11.3`), SweetAlert2 (`v11`), Vanilla JS murni (tanpa jQuery, tanpa Node/Vite), aksen Forest Green (`--tblr-primary: #1b5e20`), latar `#f6f8fb`.
- **Keamanan Global:** Setiap output dari API wajib memakai `esc($var)`, setiap form POST/PUT/DELETE wajib menyertakan `csrf_field()`.
- **Penanganan State Global (`ApiClient`):**
  - Respons `401 Unauthorized` dari layar terautentikasi mana pun -> sesi lokal dihapus otomatis, redirect ke `/login` dengan flash alert *"Sesi Anda telah berakhir. Silakan login kembali."*
  - Gangguan koneksi / timeout (`service_unavailable = true`) -> tampilkan banner `alert alert-danger` ramah (*"Koneksi ke Server Gudang sedang terganggu. Silakan coba beberapa saat lagi."*) tanpa menampilkan *stack trace* PHP, dan indikator `topbar.php` berubah menjadi `status-dot bg-red` (**API Offline**).

### 8.1 Layar 1: Halaman Login (`/login`)

**Layout:** `app/Views/layouts/auth.php` (`page page-center` -> `container container-tight py-4`)

```text
+-------------------------------------------------------+
|              [Ikon Toko]  GUDANG-KASIR POS            |
|        Sistem Informasi Terintegrasi CI4 (REST)       |
|                                                       |
|  +-------------------------------------------------+  |
|  | Masuk ke Aplikasi Kasir                         |  |
|  |                                                 |  |
|  | [Alert Error / Flash Message - bila ada]        |  |
|  |                                                 |  |
|  | Email                                           |  |
|  | [ kasir@gudang.com                            ] |  |
|  |                                                 |  |
|  | Password                                        |  |
|  | [ ••••••••••••                         (eye)  ] |  |
|  |                                                 |  |
|  | [            Masuk ke Sistem (btn-primary)    ] |  |
|  +-------------------------------------------------+  |
|        Status Gudang API: (●) Online / Offline        |
+-------------------------------------------------------+
```

| Fase | Spesifikasi Display - Action - Response |
| :--- | :--- |
| **Display** | Kartu login Tabler (`card card-md`) berisi input `email`, input `password` (dengan toggle visibilitas Vanilla JS), `csrf_field()`, tombol submit `btn-primary` (Forest Green), dan indikator status ping `GET /api/v1/health`. Jika pengguna sudah memiliki sesi token valid, langsung redirect ke `/dashboard`. |
| **Action** | Pengguna mengisi email & password lalu menekan `Enter` atau klik tombol **Masuk ke Sistem** (`POST /login` -> `AuthController::attempt()` -> `POST /api/v1/auth/login`). |
| **Response** | - **`200 OK`:** Simpan `token`, `user_id`, `user_nama`, `user_email`, `user_role`, `token_expired_at` ke CI4 Session (`kasir_web_session`) -> redirect ke `/dashboard`.<br>- **`401 Unauthorized`:** Tampilkan `alert alert-danger` *"Email atau password salah."* tanpa menghapus nilai email.<br>- **`422 Unprocessable Entity`:** Tampilkan kelas `is-invalid` & `invalid-feedback` di bawah field terkait.<br>- **`500 / Timeout`:** Tampilkan `alert alert-warning` *"Server Gudang tidak dapat dihubungi."* |

### 8.2 Layar 2: Dashboard & Status Integrasi (`/dashboard`)

**Layout:** `app/Views/layouts/main.php` (`sidebar.php` + `topbar.php` + `container-xl`)

```text
+------------------+---------------------------------------------------------------+
| SIDEBAR (Tabler) | TOPBAR: [Judul Halaman]  [(●) Gudang API: Online 12ms] [User] |
| - Dashboard      +---------------------------------------------------------------+
| - POS Kasir*     | KPI ROW (row-deck row-cards, 4 kolom col-sm-6 col-lg-3):      |
| - Produk*        | [Omzet Hari Ini] [Transaksi PAID] [Produk Aktif] [Low Stock]  |
| - Kategori*      | [Rp 450.000    ] [12 Transaksi  ] [15 Item     ] [3 Item (!)] |
| - Kartu Stok*    |                                                               |
| - Transaksi      | ROW 2:                                                        |
| - Log Integrasi* | +-----------------------------+ +---------------------------+ |
|                  | | Tabel Peringatan Low-Stock  | | Status Koneksi Integrasi  | |
| (*sesuai role)   | | SKU | Produk | Stok | Aksi  | | Endpoint: :8080/api/v1    | |
|                  | | ... | ...    | 2/5  | [+IN] | | Status DB: Connected      | |
|                  | | (badge bg-warning #d97706)  | | Latency: 12 ms [Refresh]  | |
|                  | +-----------------------------+ +---------------------------+ |
+------------------+---------------------------------------------------------------+
```

| Fase | Spesifikasi Display - Action - Response |
| :--- | :--- |
| **Display** | Menarik `GET /api/v1/health` (mengukur waktu respons di sisi client dalam ms) dan `GET /api/v1/dashboard/summary`. Menampilkan 4 kartu KPI (`card-sm`), format omzet via `format_rupiah()`, tabel produk *Low-Stock* (`stok <= min_stok`) dengan badge Amber (`#d97706`), serta panel status koneksi API. |
| **Action** | - Klik tombol **Refresh Status** untuk menguji ulang konektivitas `/health` & memuat ulang KPI.<br>- Klik tombol **Restock** pada baris produk *Low-Stock* (hanya tampil untuk `admin_gudang` & `supervisor`) menuju halaman `/stok` dengan produk terpilih. |
| **Response** | - **`200 OK`:** Semua KPI dan daftar *Low-Stock* dirender dengan `esc()`. Jika tidak ada produk *low-stock*, tampilkan *empty state* positif (*"Semua stok produk berada di atas batas minimum."*).<br>- **API Offline / Timeout:** Topbar dot berubah `bg-red` (**Offline**), kartu status menampilkan pesan ramah tanpa error PHP, dan data KPI menampilkan tanda `-` (*error state* terkendali). |

### 8.3 Layar 3: POS Kasir Split-Screen (`/pos`) & Struk 80mm (`/transaksi/struk/{id}`)

**Layout POS:** `main.php` (akses `kasir` & `supervisor`) | **Layout Struk:** `main.php` dengan kontainer cetak `80mm` & kelas `d-print-none` pada navigasi.

```text
=== LAYAR 3A: POS KASIR (/pos) ===
+----------------------------------------+--------------------------------------+
| KATALOG PRODUK (col-lg-7)              | KERANJANG BELANJA (col-lg-5, sticky) |
| [Cari nama/kode... ] [Filter Kategori] | Idempotency: [auto-UUID tersembunyi] |
| +------------------------------------+ | +----------------------------------+ |
| | PRD-001 | Kopi Arabika | Rp 25.000 | | | Kopi Arabika      [-] 2 [+]  [x] | |
| | Stok: 12 (hijau)         [+ Tambah]| | | @Rp 25.000            Rp 50.000  | |
| +------------------------------------+ | +----------------------------------+ |
| | PRD-004 | Gula Aren    | Rp 18.000 | | Total Item : 2                       |
| | Stok: 3  (amber)         [+ Tambah]| | Total Harga: Rp 50.000               |
| +------------------------------------+ | Metode     : (o) TUNAI ( ) QRIS ( )TF|
| | PRD-009 | Susu Oat     | Rp 32.000 | | Nominal Bayar: [ 100000            ] |
| | Stok: 0  (merah/disable) [Habis   ]| | Kembalian    : Rp 50.000             |
| +------------------------------------+ | [   Proses Checkout (btn-primary)  ] |
+----------------------------------------+--------------------------------------+

=== LAYAR 3B: STRUK SIAP CETAK 80mm (/transaksi/struk/{id}) ===
       [Tombol: Cetak Struk (d-print-none)] [Kembali ke POS (d-print-none)]
       +----------------------------------+  <-- lebar 80mm (margin: auto)
       |        TOKO TERINTEGRASI         |
       |    TRX-20261219-0001  [PAID]     |
       | 19/12/2026 14:05 | Kasir: Budi   |
       |----------------------------------|
       | Kopi Arabika                     |
       |   2 x Rp 25.000       Rp 50.000  |
       |----------------------------------|
       | TOTAL                 Rp 50.000  |
       | BAYAR (TUNAI)        Rp 100.000  |
       | KEMBALIAN             Rp 50.000  |
       |----------------------------------|
       |    Terima Kasih Atas Kunjungan   |
       +----------------------------------+
```

| Fase | Spesifikasi Display - Action - Response |
| :--- | :--- |
| **Display** | Kolom kiri (`col-lg-7`): daftar produk dari `GET /api/v1/produk?per_page=100` dengan filter kategori, pencarian cepat Vanilla JS/query, badge stok (`bg-success` normal, `bg-warning` jika `<= min_stok`, `bg-danger` jika `0` dengan tombol tambah dinonaktifkan). Kolom kanan (`col-lg-5`): keranjang *sticky* dengan subtotal otomatis (`format_rupiah`), pilihan `TUNAI`/`QRIS`/`TRANSFER`, input nominal bayar, kalkulasi kembalian *real-time*, dan `Idempotency-Key` (UUID v4) di sesi checkout. |
| **Action** | 1. Klik **+ Tambah**, ubah `+/-`, atau hapus item di keranjang (state keranjang dikelola Vanilla JS & dikirim sebagai JSON/form terstruktur bersama `csrf_field()`).<br>2. Untuk `QRIS`/`TRANSFER`, nominal bayar otomatis diisi sama dengan `total_harga`.<br>3. Klik **Proses Checkout** -> tombol masuk state *loading/disabled* (cegah double-click) -> `PosController::checkout()` mengirim `POST /api/v1/transaksi` dengan header `Idempotency-Key`.<br>4. Di halaman Struk (`/transaksi/struk/{id}`), klik **Cetak Struk** memanggil `window.print()`. |
| **Response** | - **`201 Created` / `200 OK` (Idempotent Replay):** Kosongkan keranjang, regenerasi `Idempotency-Key` baru untuk transaksi berikutnya, tampilkan toast SweetAlert2 sukses, dan redirect ke `/transaksi/struk/{id}`.<br>- **`409 Conflict` (Stok Kurang / Bayar Kurang):** Tampilkan modal/alert SweetAlert2 berisi detail produk dan sisa stok aktual dari server; keranjang tetap dipertahankan agar kasir bisa menyesuaikan qty.<br>- **`422 Unprocessable Entity`:** Tampilkan pesan validasi field (`items`, `metode_bayar`, `bayar`).<br>- **`500 / Timeout`:** Tampilkan alert ramah; `Idempotency-Key` dipertahankan agar percobaan ulang (*retry*) aman dari pemotongan stok ganda. |

### 8.4 Layar 4: Manajemen Produk, Kategori & Restock (`/produk`, `/kategori`, `/stok`)

**Layout:** `main.php` (akses penuh `admin_gudang` & `supervisor`; `kasir` ditolak `403` / menu disembunyikan)

```text
+-------------------------------------------------------------------------------+
| HEADER: Manajemen Produk & Stok   [+ Kategori] [+ Produk Baru] [Restock / Adj]|
+-------------------------------------------------------------------------------+
| FILTER BAR: [Cari SKU / Nama...] [Semua Kategori v] [x] Stok Menipis [Filter] |
+-------------------------------------------------------------------------------+
| SKU     | Nama Produk    | Kategori | Hrg Beli  | Hrg Jual  | Stok   | Aksi   |
| PRD-001 | Kopi Arabika   | Minuman  | Rp 15.000 | Rp 25.000 | 12/5   |[E][S][X]|
| PRD-004 | Gula Aren      | Bahan    | Rp 10.000 | Rp 18.000 | 3/5 (!) |[E][S][X]|
+-------------------------------------------------------------------------------+
| Pagination Tabler: Showing 1 to 10 of 15 entries        [< 1 2 >]             |
+-------------------------------------------------------------------------------+
| MODAL RESTOCK / ADJUSTMENT:                                                   |
| Produk: [PRD-004 - Gula Aren (Stok: 3)] | Tipe: (o) IN (Restock) ( ) ADJUST   |
| Qty Perubahan: [ 20 ] | Keterangan: [ Restock supplier PT Nusantara         ] |
|                                                [Batal] [Simpan Mutasi Stok]   |
+-------------------------------------------------------------------------------+
| TAB KARTU STOK (/stok):                                                       |
| Tanggal | Produk | Tipe (IN/OUT/ADJ/VOID) | Perubahan | Sblm -> Ssdh | Ref    |
+-------------------------------------------------------------------------------+
```

| Fase | Spesifikasi Display - Action - Response |
| :--- | :--- |
| **Display** | Halaman Produk memuat `GET /api/v1/produk` dengan pagination (`meta.page`, `meta.total_pages`), filter `?search=`, `?kategori_id=`, `?low_stock=1`, serta daftar kategori dari `GET /api/v1/kategori`. Halaman/Tab Kartu Stok memuat `GET /api/v1/stok/mutasi` (riwayat `IN`, `OUT`, `ADJUSTMENT`, `VOID_RETURN`). Semua nominal memakai `format_rupiah()` dan seluruh teks di-escape memakai `esc()`. |
| **Action** | - **Tambah/Ubah Kategori:** Submit form modal/halaman (`POST /api/v1/kategori`, `PUT /api/v1/kategori/{id}`).<br>- **Hapus Kategori:** Konfirmasi SweetAlert2 -> `DELETE /api/v1/kategori/{id}`.<br>- **Tambah/Ubah Produk:** Submit form dinamis (`POST /api/v1/produk`, `PUT /api/v1/produk/{id}`).<br>- **Soft-Delete Produk:** Konfirmasi SweetAlert2 -> `DELETE /api/v1/produk/{id}`.<br>- **Restock / Adjustment:** Submit modal mutasi stok (`POST /api/v1/stok/mutasi`). |
| **Response** | - **`200` / `201`:** Tutup modal, muat ulang tabel, tampilkan notifikasi sukses.<br>- **`409 Conflict`:** Untuk hapus kategori yang masih memiliki produk atau adjustment yang menyebabkan stok negatif -> tampilkan pesan alasan spesifik dari server.<br>- **`422 Unprocessable Entity`:** Tampilkan error validasi per field (misal `kode_produk` duplikat, `harga_jual < 0`).<br>- **Empty State (`0 data`):** Tampilkan blok *Tabler Empty State* (*"Belum ada data produk sesuai filter"* + tombol Reset Filter / Tambah Produk). |

### 8.5 Layar 5: Riwayat Transaksi (`/transaksi`) & Monitor Log Integrasi (`/logs`)

**Layout:** `main.php` (Riwayat Transaksi: semua role; Tombol Void: khusus `supervisor`; Monitor Log Integrasi: khusus `admin_gudang` & `supervisor`)

```text
=== TAB / HALAMAN 5A: RIWAYAT TRANSAKSI (/transaksi) ===
+-------------------------------------------------------------------------------+
| FILTER: Dari [2026-12-01] s/d [2026-12-19] | Status [Semua/PAID/VOID] [Cari] |
+-------------------------------------------------------------------------------+
| Kode Transaksi    | Tanggal    | Kasir | Item | Total     | Status | Aksi     |
| TRX-20261219-0001 | 19/12 14:05| Budi  | 2    | Rp 50.000 | [PAID] |[Struk][V]|
| TRX-20261219-0002 | 19/12 14:20| Budi  | 1    | Rp 18.000 | [VOID] |[Struk]   |
+-------------------------------------------------------------------------------+
| *Tombol [V] (Void, warna merah #d63939) HANYA dirender untuk role supervisor  |

=== TAB / HALAMAN 5B: MONITOR LOG INTEGRASI (/logs) ===
+-------------------------------------------------------------------------------+
| FILTER: Arah [Semua / INBOUND_API / OUTBOUND_WEBHOOK] | [Refresh 50 Terbaru]  |
+-------------------------------------------------------------------------------+
| Waktu       | Direction        | Method | Endpoint              | HTTP | ms   |
| 19/12 14:05 | OUTBOUND_WEBHOOK | POST   | telegram/sendMessage  | 200  | 142  |
|             | Summary: [SIMULASI/LIVE] Low-Stock Alert: Gula Aren (stok: 2/5) |
| 19/12 14:05 | INBOUND_API      | POST   | /api/v1/transaksi     | 201  | 34   |
|             | Summary: Checkout TRX-20261219-0001 oleh kasir@gudang.com       |
+-------------------------------------------------------------------------------+
```

| Fase | Spesifikasi Display - Action - Response |
| :--- | :--- |
| **Display** | **Riwayat Transaksi:** Memuat `GET /api/v1/transaksi` dengan filter tanggal, status (`PAID` badge hijau, `VOID` badge merah `#d63939`), dan pagination. Tombol **Struk** menuju `/transaksi/struk/{id}` (`GET /api/v1/transaksi/{id}`). Tombol **Void** hanya muncul bila `user_role === 'supervisor'` dan `status === 'PAID'`.<br>**Monitor Log Integrasi:** Memuat `GET /api/v1/logs/integration` (50 log terbaru), membedakan badge `INBOUND_API` (biru) dan `OUTBOUND_WEBHOOK` (ungu/amber), serta menyoroti kode HTTP dan `duration_ms`. |
| **Action** | - Klik **Detail / Struk** untuk membuka tampilan struk 80mm.<br>- Supervisor klik **Void** -> muncul dialog konfirmasi SweetAlert2 (*"Batalkan transaksi ini dan kembalikan stok?"*) -> submit form POST dengan `csrf_field()` -> `TransaksiController::void($id)` memanggil `POST /api/v1/transaksi/{id}/void`.<br>- Admin/Supervisor menyaring arah log atau klik **Refresh** pada Monitor Log Integrasi. |
| **Response** | - **Void `200 OK`:** Status baris berubah menjadi `VOID`, stok produk kembali bertambah di `gudang-api`, `stok_mutasi` mencatat `VOID_RETURN`, dan notifikasi sukses tampil.<br>- **Void `403 Forbidden`:** Jika pengguna non-supervisor memaksa akses URL -> tolak dengan pesan *"Akses ditolak: hanya Supervisor yang dapat membatalkan transaksi."*<br>- **Void `409 Conflict`:** Jika transaksi sudah `VOID` -> tampilkan pesan *"Transaksi sudah berstatus VOID."*<br>- **Log Integrasi `200 OK`:** Menampilkan lalu lintas API & Webhook secara transparan; jika kosong, tampilkan *empty state*. |

---

## 9. Referensi Kontrak API & Status Tahapan RAD

Kontrak lengkap seluruh endpoint `/api/v1/*` (header wajib, matriks RBAC, contoh *Request Body*, contoh *Response JSON* sukses `200`/`201` serta error `400`, `401`, `403`, `404`, `409`, `422`, `500`) dikunci pada dokumen terpisah: **[`docs/API_SPEC.md`](./API_SPEC.md)**.

### Status Tahapan RAD

- **Tahap 1 (Selesai & Disetujui):** Requirement Planning, Arsitektur Sistem & Workspace Setup (`gudang-api/`, `kasir-web/`, `.env`, `docs/ARCHITECTURE.md`).
- **Tahap 2 (Saat Ini):** Desain Database 8 Tabel (ERD + Kamus Data), Wireframe 5 Layar Inti `kasir-web`, dan Kontrak API v1 lengkap (`docs/API_SPEC.md`).
- **Tahap 3 (Berikutnya setelah persetujuan):** Pembangunan `gudang-api` (Migrations, `DemoSeeder`, Filters, Controllers, Services, Routes).
- **Tahap 4:** API Testing & Automated Contract Verification (Postman Collection + PHPUnit `ApiIntegrationTest`).
- **Tahap 5:** Pembangunan `kasir-web` (`ApiClient`, `WebAuthFilter`, Tabler UI Layouts, POS Cart, Struk 80mm, CRUD, Monitor Log).
- **Tahap 6:** Pengujian Integrasi End-to-End, Black-Box, Fault Injection & Regresi (`docs/TEST_REPORT.md`).
- **Tahap 7:** Paket Penyerahan, `README.md`, `docs/USER_MANUAL.md`, Mode Offline Demo & Reset Script.
