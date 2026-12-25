<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">
  <meta name="csrf-token" content="<?= esc(csrf_hash()) ?>">
  <title>Scanner Barcode HP | Sinar Niaga</title>
  <link rel="stylesheet" href="<?= esc(ui_asset_url('tabler_css')) ?>">
  <link rel="stylesheet" href="<?= esc(ui_asset_url('icons_css')) ?>">
  <link rel="stylesheet" href="<?= esc(base_url('assets/css/custom.css')) ?>">
  <style>
    body { background: #111827; color: #f8fafc; min-height: 100vh; }
    .scanner-shell { max-width: 480px; margin: 0 auto; padding: 1rem; }
    .scanner-card { background: #1f2937; border: 1px solid #374151; border-radius: 14px; }
    .pin-input { font-size: 1.75rem; letter-spacing: 0.35rem; text-align: center; font-weight: 700; }
    #hp-qr-reader { width: 100%; border-radius: 10px; overflow: hidden; background: #000; min-height: 240px; }
    #hp-qr-reader video { border-radius: 10px; }
    .scan-flash { animation: scanPulse 0.45s ease; }
    @keyframes scanPulse {
      0% { box-shadow: 0 0 0 0 rgba(34, 197, 94, 0.85); }
      100% { box-shadow: 0 0 0 18px rgba(34, 197, 94, 0); }
    }
  </style>
</head>
<body>
  <div class="scanner-shell">
    <div class="d-flex align-items-center justify-content-between mb-3">
      <div class="d-flex align-items-center gap-2">
        <span class="avatar bg-success text-white rounded">
          <i class="bi bi-upc-scan"></i>
        </span>
        <div>
          <div class="fw-bold text-white">Sinar Niaga Scanner</div>
          <div class="small text-secondary">Mode Scanner Live ke Kasir Laptop</div>
        </div>
      </div>
      <span id="conn-badge" class="badge bg-secondary text-white">Belum Terhubung</span>
    </div>

    <!-- Panel 1: Input Kode Pairing -->
    <div id="pair-panel" class="scanner-card p-4 mb-3">
      <h3 class="text-white mb-1">Hubungkan ke Layar Laptop</h3>
      <p class="text-secondary small mb-3">
        Klik <strong>Scanner HP (USB)</strong> pada halaman <strong>Kasir (POS)</strong> atau <strong>Tambah Produk</strong> di laptop, lalu masukkan 6 digit kode pairing yang muncul.
      </p>

      <div id="pair-error" class="alert alert-danger py-2 px-3 small d-none"></div>

      <form id="pair-form" autocomplete="off">
        <?= csrf_field() ?>
        <div class="mb-3">
          <label class="form-label text-light" for="input-pin">Kode Pairing (6 Digit)</label>
          <input
            type="text"
            inputmode="numeric"
            pattern="[0-9]{6}"
            maxlength="6"
            id="input-pin"
            class="form-control pin-input bg-dark text-white border-secondary"
            placeholder="000000"
            value="<?= esc($prefillPin ?? '') ?>"
            required
          >
        </div>
        <button type="submit" id="btn-pair-submit" class="btn btn-primary w-100 py-2 fw-semibold">
          <i class="bi bi-link-45deg me-1"></i> Hubungkan &amp; Mulai Scan Live
        </button>
      </form>
    </div>

    <!-- Panel 2: Kamera Live Scanner -->
    <div id="scan-panel" class="scanner-card p-3 mb-3 d-none">
      <div class="d-flex align-items-center justify-content-between mb-2">
        <div class="small text-light">
          PIN Aktif: <strong id="active-pin-label" class="text-success font-monospace">------</strong>
        </div>
        <button type="button" id="btn-disconnect" class="btn btn-sm btn-outline-light">
          <i class="bi bi-x-circle me-1"></i> Putuskan
        </button>
      </div>

      <div id="hp-qr-reader" class="mb-2"></div>

      <div id="scan-status" class="alert alert-info py-2 px-3 small mb-2">
        Mengaktifkan kamera belakang...
      </div>

      <div class="d-flex gap-2 mb-3">
        <button type="button" id="btn-restart-cam" class="btn btn-sm btn-outline-light flex-fill">
          <i class="bi bi-arrow-clockwise me-1"></i> Muat Ulang Kamera
        </button>
        <button type="button" id="btn-toggle-beep" class="btn btn-sm btn-outline-success">
          <i class="bi bi-volume-up me-1"></i> Bunyi: ON
        </button>
      </div>

      <div class="border-top border-secondary pt-2">
        <div class="small text-secondary mb-2">Riwayat Scan Terakhir:</div>
        <ul id="scan-history" class="list-unstyled mb-0 small">
          <li class="text-secondary fst-italic">Belum ada barcode dipindai.</li>
        </ul>
      </div>
    </div>
  </div>

  <script src="<?= esc(ui_asset_url('html5_qrcode_js')) ?>"></script>
  <script>
  document.addEventListener('DOMContentLoaded', function () {
    let csrfToken      = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const csrfName     = '<?= esc(csrf_token()) ?>';
    const csrfUrl      = '/scanner/csrf';
    const verifyUrl    = '/scanner/verify';
    const pushUrl      = '/scanner/push';
    const heartbeatUrl = '/scanner/heartbeat';

    const pairPanel    = document.getElementById('pair-panel');
    const scanPanel    = document.getElementById('scan-panel');
    const pairForm     = document.getElementById('pair-form');
    const pinInput     = document.getElementById('input-pin');
    const pairError    = document.getElementById('pair-error');
    const pairBtn      = document.getElementById('btn-pair-submit');
    const activePinLbl = document.getElementById('active-pin-label');
    const connBadge    = document.getElementById('conn-badge');
    const scanStatus   = document.getElementById('scan-status');
    const scanHistory  = document.getElementById('scan-history');
    const readerEl     = document.getElementById('hp-qr-reader');
    const restartBtn   = document.getElementById('btn-restart-cam');
    const disconnectBtn= document.getElementById('btn-disconnect');
    const toggleBeepBtn= document.getElementById('btn-toggle-beep');

    let activePin      = '';
    let scanner        = null;
    let camRunning     = false;
    let heartbeatTimer = null;
    let beepEnabled    = true;
    let lastCode       = '';
    let lastCodeAt     = 0;
    let audioCtx       = null;
    const recentScans  = [];

    function playBeep() {
      if (!beepEnabled) return;
      try {
        if (!audioCtx) {
          const Ctx = window.AudioContext || window.webkitAudioContext;
          if (Ctx) audioCtx = new Ctx();
        }
        if (!audioCtx) return;
        if (audioCtx.state === 'suspended') audioCtx.resume();
        const osc  = audioCtx.createOscillator();
        const gain = audioCtx.createGain();
        osc.type = 'sine';
        osc.frequency.setValueAtTime(1250, audioCtx.currentTime);
        gain.gain.setValueAtTime(0.22, audioCtx.currentTime);
        gain.gain.exponentialRampToValueAtTime(0.001, audioCtx.currentTime + 0.11);
        osc.connect(gain);
        gain.connect(audioCtx.destination);
        osc.start();
        osc.stop(audioCtx.currentTime + 0.11);
      } catch (e) {}
    }

    function setStatus(type, text) {
      scanStatus.className = 'alert alert-' + type + ' py-2 px-3 small mb-2';
      scanStatus.textContent = text;
    }

    function renderHistory() {
      if (recentScans.length === 0) {
        scanHistory.innerHTML = '<li class="text-secondary fst-italic">Belum ada barcode dipindai.</li>';
        return;
      }
      scanHistory.innerHTML = recentScans.map(function (item) {
        const li = document.createElement('li');
        li.className = 'd-flex justify-content-between py-1 border-bottom border-secondary';
        const codeSpan = document.createElement('code');
        codeSpan.className = 'text-success';
        codeSpan.textContent = item.code;
        const timeSpan = document.createElement('span');
        timeSpan.className = 'text-secondary';
        timeSpan.textContent = item.time;
        li.appendChild(codeSpan);
        li.appendChild(timeSpan);
        return li.outerHTML;
      }).join('');
    }

    async function refreshCsrf() {
      const r = await fetch(csrfUrl, {
        credentials: 'same-origin',
        cache: 'no-store',
        headers: { 'Accept': 'application/json' }
      });
      if (!r.ok) return false;
      const j = await r.json();
      if (j && j.csrf_token) {
        csrfToken = j.csrf_token;
        return true;
      }
      return false;
    }

    async function postJson(url, body, allowRetry = true) {
      const payload = Object.assign({}, body);
      payload[csrfName] = csrfToken;

      const resp = await fetch(url, {
        method: 'POST',
        credentials: 'same-origin',
        cache: 'no-store',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-Requested-With': 'XMLHttpRequest',
          'X-CSRF-TOKEN': csrfToken
        },
        body: JSON.stringify(payload)
      });

      const contentType = (resp.headers.get('content-type') || '').toLowerCase();
      if (!contentType.includes('application/json') || resp.status === 403) {
        if (allowRetry && await refreshCsrf()) {
          return postJson(url, body, false);
        }
        throw new Error('Respons server bukan JSON (HTTP ' + resp.status + '). Coba muat ulang halaman.');
      }

      return { status: resp.status, data: await resp.json() };
    }

    async function stopCamera() {
      if (scanner && camRunning) {
        try { await scanner.stop(); } catch (e) {}
        camRunning = false;
      }
    }

    async function handleDecoded(decodedText) {
      const code = (decodedText || '').trim();
      if (code === '' || activePin === '') return;

      const now = Date.now();
      if (code === lastCode && (now - lastCodeAt) < 1800) {
        return;
      }
      lastCode   = code;
      lastCodeAt = now;

      playBeep();
      if (navigator.vibrate) navigator.vibrate(80);
      readerEl.classList.remove('scan-flash');
      void readerEl.offsetWidth;
      readerEl.classList.add('scan-flash');

      setStatus('success', 'Mengirim ke laptop: ' + code + ' ...');

      try {
        const res = await postJson(pushUrl, { pin: activePin, code: code });
        if (res.data && res.data.ok) {
          const timeStr = new Date().toLocaleTimeString('id-ID', { hour12: false });
          recentScans.unshift({ code: code, time: timeStr });
          if (recentScans.length > 6) recentScans.pop();
          renderHistory();
          setStatus('success', 'Terkirim ke kasir laptop: ' + code + ' — siap scan berikutnya!');
        } else {
          setStatus('danger', (res.data && res.data.message) ? res.data.message : 'Gagal mengirim barcode.');
        }
      } catch (err) {
        setStatus('danger', 'Koneksi ke laptop terputus. Periksa kabel USB / Port Forwarding.');
      }
    }

    async function startCamera() {
      if (typeof Html5Qrcode === 'undefined') {
        setStatus('danger', 'Library scanner tidak termuat.');
        return;
      }
      await stopCamera();
      if (!scanner) {
        scanner = new Html5Qrcode('hp-qr-reader');
      }
      setStatus('info', 'Mengaktifkan kamera belakang...');
      try {
        await scanner.start(
          { facingMode: 'environment' },
          {
            fps: 12,
            qrbox: { width: 260, height: 130 },
            aspectRatio: 1.4
          },
          handleDecoded,
          function () {}
        );
        camRunning = true;
        setStatus('info', 'Arahkan kamera HP ke barcode kemasan — otomatis terkirim ke laptop.');
      } catch (err) {
        setStatus('warning', 'Kamera tidak dapat dibuka. Pastikan izin kamera diizinkan dan halaman dibuka di http://localhost:8081/scanner via USB Chrome.');
      }
    }

    function startHeartbeat() {
      if (heartbeatTimer) clearInterval(heartbeatTimer);
      heartbeatTimer = setInterval(function () {
        if (!activePin) return;
        postJson(heartbeatUrl, { pin: activePin }).catch(function () {});
      }, 8000);
    }

    async function connectWithPin(pin) {
      pairError.classList.add('d-none');
      pairBtn.disabled = true;
      try {
        const res = await postJson(verifyUrl, { pin: pin });
        if (!res.data || !res.data.ok) {
          pairError.textContent = (res.data && res.data.message) ? res.data.message : 'Kode pairing tidak valid.';
          pairError.classList.remove('d-none');
          return;
        }

        activePin = pin;
        activePinLbl.textContent = pin.slice(0, 3) + ' ' + pin.slice(3);
        connBadge.className = 'badge bg-success text-white';
        connBadge.textContent = 'Terhubung';
        pairPanel.classList.add('d-none');
        scanPanel.classList.remove('d-none');

        // Buka konteks audio pada gesture klik user agar BEEP langsung aktif di Chrome mobile
        playBeep();
        startHeartbeat();
        await startCamera();
      } catch (err) {
        const detail = (err && err.message) ? ' (' + err.message + ')' : '';
        pairError.textContent = 'Tidak dapat terhubung ke server kasir laptop' + detail + '. Pastikan kabel USB & Port Forwarding 8081 masih aktif, lalu coba tekan tombol lagi.';
        pairError.classList.remove('d-none');
      } finally {
        pairBtn.disabled = false;
      }
    }

    pairForm.addEventListener('submit', function (e) {
      e.preventDefault();
      const pin = (pinInput.value || '').replace(/[^0-9]/g, '');
      if (pin.length !== 6) {
        pairError.textContent = 'Kode pairing harus 6 digit angka.';
        pairError.classList.remove('d-none');
        return;
      }
      connectWithPin(pin);
    });

    restartBtn.addEventListener('click', startCamera);

    toggleBeepBtn.addEventListener('click', function () {
      beepEnabled = !beepEnabled;
      toggleBeepBtn.className = beepEnabled ? 'btn btn-sm btn-outline-success' : 'btn btn-sm btn-outline-secondary';
      toggleBeepBtn.innerHTML = beepEnabled
        ? '<i class="bi bi-volume-up me-1"></i> Bunyi: ON'
        : '<i class="bi bi-volume-mute me-1"></i> Bunyi: OFF';
    });

    disconnectBtn.addEventListener('click', async function () {
      await stopCamera();
      if (heartbeatTimer) clearInterval(heartbeatTimer);
      activePin = '';
      connBadge.className = 'badge bg-secondary text-white';
      connBadge.textContent = 'Belum Terhubung';
      scanPanel.classList.add('d-none');
      pairPanel.classList.remove('d-none');
    });
  });
  </script>
</body>
</html>
