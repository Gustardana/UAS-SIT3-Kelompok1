<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$trx     = (array) ($transaksi ?? []);
$items   = (array) ($trx['items'] ?? []);
$isVoid  = ($trx['status'] ?? '') === 'VOID';
$role    = $currentUser['role'] ?? '';
$isSup   = $role === 'supervisor';
$isKasir = in_array($role, ['kasir', 'supervisor'], true);
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 d-print-none">
  <div class="d-flex gap-2">
    <?php if ($isKasir): ?>
      <a href="<?= esc(site_url('pos')) ?>" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i> Kembali ke POS
      </a>
    <?php endif; ?>
    <a href="<?= esc(site_url('transaksi')) ?>" class="btn btn-outline-secondary">
      <i class="bi bi-receipt me-1"></i> Riwayat Transaksi
    </a>
  </div>

  <?php if ($trx !== []): ?>
    <div class="d-flex flex-wrap gap-2">
      <div class="btn-group">
        <button type="button" id="btn-print-serial" class="btn btn-primary" title="Cetak langsung 1-klik ke Printer Thermal (Bluetooth COM / USB)">
          <i class="bi bi-printer-fill me-1"></i> Cetak Struk Thermal
        </button>
        <button type="button" id="btn-reset-serial" class="btn btn-primary dropdown-toggle-split px-2" title="Ganti Port COM / Printer Thermal">
          <i class="bi bi-gear"></i>
        </button>
      </div>
      <button type="button" id="btn-print-bt" class="btn btn-outline-primary" title="Alternatif cetak via Web Bluetooth (BLE)">
        <i class="bi bi-bluetooth me-1"></i> Bluetooth (BLE)
      </button>
      <button type="button" class="btn btn-outline-secondary" onclick="window.print()">
        <i class="bi bi-file-earmark-pdf me-1"></i> Cetak Browser
      </button>

      <?php if ($isSup && ! $isVoid): ?>
        <form action="<?= esc(site_url('transaksi/' . (int) ($trx['id'] ?? 0) . '/void')) ?>" method="post" id="void-struk-form" class="m-0">
          <?= csrf_field() ?>
          <input type="hidden" name="alasan" id="void-alasan-input" value="">
          <button type="button" id="void-struk-btn" class="btn btn-danger">
            <i class="bi bi-x-octagon me-1"></i> Void Transaksi
          </button>
        </form>
      <?php endif; ?>
    </div>
  <?php endif; ?>
</div>

<?php if ($trx === []): ?>
  <div class="card">
    <div class="card-body text-center py-5">
      <i class="bi bi-receipt fs-1 text-secondary d-block mb-2"></i>
      <h3>Data transaksi tidak ditemukan</h3>
      <p class="text-secondary">Periksa koneksi Server Gudang atau ID transaksi yang diminta.</p>
    </div>
  </div>
<?php else: ?>
  <div class="struk-paper shadow-sm">
    <div class="text-center">
      <div class="fw-bold fs-5">TOKO SINAR NIAGA</div>
      <div>Struk Pembelian</div>
      <div><?= esc(format_tanggal_id($trx['tanggal'] ?? null)) ?></div>
    </div>

    <div class="struk-divider"></div>

    <div>No   : <strong><?= esc($trx['kode_transaksi'] ?? '-') ?></strong></div>
    <div>Kasir: <?= esc($trx['kasir_nama'] ?? '-') ?></div>
    <div>Bayar: <?= esc($trx['metode_bayar'] ?? '-') ?></div>
    <div>Status: <strong><?= esc($trx['status'] ?? '-') ?></strong></div>

    <?php if ($isVoid): ?>
      <div class="struk-void-stamp">*** TRANSAKSI VOID ***</div>
    <?php endif; ?>

    <div class="struk-divider"></div>

    <?php foreach ($items as $item): ?>
      <div class="mb-1">
        <div class="fw-bold"><?= esc($item['nama_produk_snapshot'] ?? '') ?></div>
        <div class="d-flex justify-content-between">
          <span><?= esc((string) ($item['qty'] ?? 0)) ?> x <?= esc(format_rupiah($item['harga_satuan'] ?? 0)) ?></span>
          <span><?= esc(format_rupiah($item['subtotal'] ?? 0)) ?></span>
        </div>
      </div>
    <?php endforeach; ?>

    <div class="struk-divider"></div>

    <div class="d-flex justify-content-between">
      <span>TOTAL ITEM</span>
      <span><?= esc((string) ($trx['total_item'] ?? 0)) ?></span>
    </div>
    <div class="d-flex justify-content-between fw-bold">
      <span>TOTAL</span>
      <span><?= esc(format_rupiah($trx['total_harga'] ?? 0)) ?></span>
    </div>
    <div class="d-flex justify-content-between">
      <span>BAYAR (<?= esc($trx['metode_bayar'] ?? '') ?>)</span>
      <span><?= esc(format_rupiah($trx['bayar'] ?? 0)) ?></span>
    </div>
    <div class="d-flex justify-content-between">
      <span>KEMBALIAN</span>
      <span><?= esc(format_rupiah($trx['kembalian'] ?? 0)) ?></span>
    </div>

    <div class="struk-divider"></div>
    <div class="text-center">
      <div>Terima kasih atas kunjungan Anda</div>
      <div class="small">Simpan struk ini sebagai bukti pembayaran</div>
    </div>
  </div>
<?php endif; ?>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<?php if ($trx !== []): ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
  const receiptData = <?= json_encode([
      'kode'      => (string) ($trx['kode_transaksi'] ?? '-'),
      'tanggal'   => format_tanggal_id($trx['tanggal'] ?? null),
      'kasir'     => (string) ($trx['kasir_nama'] ?? '-'),
      'metode'    => (string) ($trx['metode_bayar'] ?? '-'),
      'status'    => (string) ($trx['status'] ?? '-'),
      'is_void'   => $isVoid,
      'total_item'=> (int) ($trx['total_item'] ?? 0),
      'total'     => format_rupiah($trx['total_harga'] ?? 0),
      'bayar'     => format_rupiah($trx['bayar'] ?? 0),
      'kembalian' => format_rupiah($trx['kembalian'] ?? 0),
      'items'     => array_map(static fn (array $it): array => [
          'nama'     => (string) ($it['nama_produk_snapshot'] ?? ''),
          'qty'      => (int) ($it['qty'] ?? 0),
          'harga'    => format_rupiah($it['harga_satuan'] ?? 0),
          'subtotal' => format_rupiah($it['subtotal'] ?? 0),
      ], $items),
  ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;

  // Format ESC/POS 58mm (32 karakter per baris, kompatibel semua Mini Thermal Printer)
  function buildEscPos58mm(data) {
    const W = 32;
    const bytes = [];
    const push = function (arr) { arr.forEach(function (b) { bytes.push(b); }); };
    const cleanAscii = function (s) {
      return String(s || '').replace(/[^\x20-\x7E]/g, ' ');
    };
    const pushText = function (s) {
      const str = cleanAscii(s);
      for (let i = 0; i < str.length; i++) bytes.push(str.charCodeAt(i));
    };
    const pushLine = function (s) { pushText(s); bytes.push(0x0A); };
    const lineLR = function (left, right) {
      const l = cleanAscii(left);
      const r = cleanAscii(right);
      const space = Math.max(1, W - l.length - r.length);
      if (l.length + r.length + 1 <= W) {
        pushLine(l + ' '.repeat(space) + r);
      } else {
        pushLine(l.slice(0, W));
        pushLine(' '.repeat(Math.max(0, W - r.length)) + r);
      }
    };
    const divider = '-'.repeat(W);

    push([0x1B, 0x40]);             // ESC @ : Init printer
    push([0x1B, 0x61, 0x01]);       // Align Center
    push([0x1B, 0x45, 0x01]);       // Bold ON
    push([0x1D, 0x21, 0x01]);       // Double Height
    pushLine('TOKO SINAR NIAGA');
    push([0x1D, 0x21, 0x00]);       // Normal size
    push([0x1B, 0x45, 0x00]);       // Bold OFF
    pushLine('Struk Pembelian');
    pushLine(data.tanggal);
    push([0x1B, 0x61, 0x00]);       // Align Left
    pushLine(divider);
    pushLine('No    : ' + data.kode);
    pushLine('Kasir : ' + data.kasir);
    pushLine('Bayar : ' + data.metode);
    pushLine('Status: ' + data.status);
    if (data.is_void) {
      push([0x1B, 0x61, 0x01, 0x1B, 0x45, 0x01]);
      pushLine('*** TRANSAKSI VOID ***');
      push([0x1B, 0x45, 0x00, 0x1B, 0x61, 0x00]);
    }
    pushLine(divider);

    (data.items || []).forEach(function (it) {
      const nama = cleanAscii(it.nama);
      for (let i = 0; i < nama.length; i += W) {
        pushLine(nama.slice(i, i + W));
      }
      lineLR(it.qty + ' x ' + it.harga, it.subtotal);
    });

    pushLine(divider);
    lineLR('TOTAL ITEM', String(data.total_item));
    push([0x1B, 0x45, 0x01]);
    lineLR('TOTAL', data.total);
    push([0x1B, 0x45, 0x00]);
    lineLR('BAYAR (' + data.metode + ')', data.bayar);
    lineLR('KEMBALIAN', data.kembalian);
    pushLine(divider);
    push([0x1B, 0x61, 0x01]);
    pushLine('Terima kasih atas kunjungan');
    pushLine('Simpan struk sbg bukti bayar');
    push([0x0A, 0x0A, 0x0A, 0x0A]); // Feed kertas ke pisau sobek

    return new Uint8Array(bytes);
  }

  // 1. Cetak via Web Bluetooth (BLE Thermal Printer)
  const btnBt = document.getElementById('btn-print-bt');
  if (btnBt) {
    btnBt.addEventListener('click', async function () {
      if (!navigator.bluetooth) {
        Swal.fire({
          icon: 'info',
          title: 'Browser Tidak Mendukung Web Bluetooth',
          text: 'Gunakan Google Chrome / Microsoft Edge di laptop, atau klik tombol "Thermal (COM / USB)".'
        });
        return;
      }

      const serviceUuids = [
        '000018f0-0000-1000-8000-00805f9b34fb',
        '0000ff00-0000-1000-8000-00805f9b34fb',
        'e7810a71-73ae-499d-8c15-faa9aef0c3f2',
        '49535343-fe7d-4ae5-8fa9-9fafd205e455',
        '0000ae30-0000-1000-8000-00805f9b34fb',
        '0000fee7-0000-1000-8000-00805f9b34fb'
      ];

      btnBt.disabled = true;
      let device = null;
      try {
        device = await navigator.bluetooth.requestDevice({
          acceptAllDevices: true,
          optionalServices: serviceUuids
        });
        const server = await device.gatt.connect();
        let writeChar = null;

        for (const uuid of serviceUuids) {
          try {
            const svc = await server.getPrimaryService(uuid);
            const chars = await svc.getCharacteristics();
            for (const c of chars) {
              if (c.properties.writeWithoutResponse || c.properties.write) {
                writeChar = c;
                break;
              }
            }
            if (writeChar) break;
          } catch (e) {}
        }

        if (!writeChar) {
          throw new Error('Printer ini memakai Bluetooth Classic (SPP). Silakan pasangkan dulu di Bluetooth Windows lalu klik tombol "Thermal (COM / USB)".');
        }

        const payload = buildEscPos58mm(receiptData);
        const chunkSize = 64;
        for (let i = 0; i < payload.length; i += chunkSize) {
          const chunk = payload.slice(i, i + chunkSize);
          if (writeChar.properties.writeWithoutResponse) {
            await writeChar.writeValueWithoutResponse(chunk);
          } else {
            await writeChar.writeValue(chunk);
          }
          await new Promise(function (r) { setTimeout(r, 25); });
        }

        Swal.fire({
          toast: true,
          position: 'top-end',
          icon: 'success',
          title: 'Struk berhasil dicetak via Bluetooth!',
          showConfirmButton: false,
          timer: 2000
        });
      } catch (err) {
        if (err && err.name !== 'NotFoundError') {
          Swal.fire({
            icon: 'warning',
            title: 'Gagal Cetak via Web Bluetooth',
            text: err.message || 'Jika printer tidak muncul atau tidak kompatibel BLE, pasangkan di Bluetooth Windows lalu gunakan tombol "Thermal (COM / USB)".'
          });
        }
      } finally {
        if (device && device.gatt && device.gatt.connected) {
          try { device.gatt.disconnect(); } catch (e) {}
        }
        btnBt.disabled = false;
      }
    });
  }

  // 2. Cetak 1-Klik via Web Serial (ingat port COM Bluetooth/USB otomatis tanpa popup ulang)
  const btnSerial      = document.getElementById('btn-print-serial');
  const btnResetSerial = document.getElementById('btn-reset-serial');

  async function printViaSerial(forceChoosePort) {
    if (!navigator.serial) {
      Swal.fire({
        icon: 'info',
        title: 'Browser Tidak Mendukung Web Serial',
        text: 'Gunakan Google Chrome / Microsoft Edge di laptop untuk cetak 1-klik ke printer thermal.'
      });
      return;
    }

    if (btnSerial) btnSerial.disabled = true;
    let port = null;
    try {
      if (!forceChoosePort) {
        const savedPorts = await navigator.serial.getPorts();
        if (savedPorts.length > 0) {
          port = savedPorts[savedPorts.length - 1];
        }
      }

      if (!port) {
        port = await navigator.serial.requestPort();
      }

      await port.open({ baudRate: 9600 });
      const writer = port.writable.getWriter();
      const payload = buildEscPos58mm(receiptData);
      await writer.write(payload);
      writer.releaseLock();
      await new Promise(function (r) { setTimeout(r, 300); });
      await port.close();

      Swal.fire({
        toast: true,
        position: 'top-end',
        icon: 'success',
        title: 'Struk berhasil dicetak ke Printer Thermal!',
        showConfirmButton: false,
        timer: 2000
      });
    } catch (err) {
      if (port && port.readable) {
        try { await port.close(); } catch (e) {}
      }
      if (err && err.name !== 'NotFoundError') {
        Swal.fire({
          icon: 'warning',
          title: 'Gagal Cetak ke Printer Thermal',
          text: (err && err.message ? err.message + '. ' : '') + 'Pastikan printer RPP02N/POS58BT menyala. Klik ikon gerigi di samping tombol Cetak untuk memilih port COM lain.'
        });
      }
    } finally {
      if (btnSerial) btnSerial.disabled = false;
    }
  }

  if (btnSerial) {
    btnSerial.addEventListener('click', function () {
      printViaSerial(false);
    });
  }

  if (btnResetSerial) {
    btnResetSerial.addEventListener('click', function () {
      printViaSerial(true);
    });
  }

  const voidBtn = document.getElementById('void-struk-btn');
  const form    = document.getElementById('void-struk-form');
  const alasan  = document.getElementById('void-alasan-input');

  if (voidBtn && form) {
    voidBtn.addEventListener('click', function () {
      Swal.fire({
        title: 'Batalkan Transaksi (VOID)?',
        text: 'Status transaksi akan diubah menjadi VOID dan seluruh stok produk akan dikembalikan otomatis.',
        icon: 'warning',
        input: 'text',
        inputPlaceholder: 'Alasan pembatalan (opsional)',
        showCancelButton: true,
        confirmButtonColor: '#d63939',
        confirmButtonText: 'Ya, Void Transaksi',
        cancelButtonText: 'Batal'
      }).then(function (result) {
        if (result.isConfirmed) {
          alasan.value = result.value || '';
          form.submit();
        }
      });
    });
  }
});
</script>
<?php endif; ?>
<?= $this->endSection() ?>
