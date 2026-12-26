<?php
require __DIR__ . '/helpers.php';
$p = wajib_login();
$m = master($pdo);

$pesanError = [
    'sesi'   => 'Sesi habis. Muat ulang halaman lalu coba lagi.',
    'item'   => 'Ada pilihan di keranjang yang sudah tidak valid. Hapus lalu tambah lagi.',
    'kosong' => 'Keranjang masih kosong. Tambah pesanan dulu.',
    'gagal'  => 'Pesanan gagal disimpan. Keranjang kamu masih aman, coba tekan Selesai pesanan lagi.',
];
$err = $pesanError[$_GET['err'] ?? ''] ?? '';

// Data master untuk popup (hanya untuk tampilan dan pratinjau harga; server menghitung ulang).
$dataJs = [
    'produk'  => array_values($m['produk']),
    'ukuran'  => array_values($m['ukuran']),
    'rasa'    => array_values($m['rasa']),
    'topping' => array_values($m['topping']),
    'maksCup' => MAKS_CUP_PER_BARIS,
    'maksTopping' => MAKS_JUMLAH_TOPPING,
    'produkAwal'  => (int) ($_GET['produk'] ?? 0),
];

$judul = 'Pesan';
$halaman = 'pesan';
require __DIR__ . '/partials/head.php';
require __DIR__ . '/partials/nav.php';
?>
<main class="container ek-sec">
  <h1 class="ek-h mb-1">Pesan</h1>
  <p class="ek-lead">Tiap klik <strong>Tambah pesanan</strong> menambah satu pilihan cup ke keranjang. Klik <strong>Selesai pesanan</strong> untuk menjadikan semuanya satu order.</p>

  <?php if ($err): ?>
    <div class="alert alert-danger" role="alert"><?= e($err) ?></div>
  <?php endif; ?>

  <div class="ek-card ek-ringkas">
    <div>
      <div class="small text-muted">Keranjang</div>
      <div class="ek-ringkas-isi"><span data-cart-count>0</span> cup &middot; <span data-cart-total><?= rupiah(0) ?></span></div>
    </div>
    <div class="d-flex flex-wrap gap-2">
      <button type="button" class="btn-red" id="btnTambah"><i class="fas fa-plus"></i>Tambah pesanan</button>
      <button type="button" class="ek-btn-ghost" id="btnKeranjang"><i class="fas fa-shopping-cart"></i>Lihat keranjang</button>
      <button type="submit" form="formPesan" class="btn-red"><i class="fas fa-check"></i>Selesai pesanan</button>
    </div>
  </div>
</main>

<!-- POPUP 1: pilih cup (produk -> rasa -> ukuran -> topping) -->
<div class="ek-modal" id="modalBuilder" role="dialog" aria-modal="true" aria-labelledby="bTitle" hidden>
  <div class="ek-box">
    <button type="button" class="ek-close" data-tutup aria-label="Tutup"><i class="fas fa-times"></i></button>
    <h2 class="h4 mb-1" id="bTitle">Tambah pesanan</h2>
    <ol class="ek-progress" id="bProgress">
      <li>Produk</li><li>Rasa</li><li>Ukuran</li><li>Topping</li>
    </ol>
    <div class="ek-body" id="bBody"></div>
    <div class="ek-error" id="bError" role="alert" hidden></div>
    <div class="ek-foot">
      <div class="ek-preview">Harga cup ini <strong id="bHarga">Rp0</strong></div>
      <div class="d-flex gap-2">
        <button type="button" class="ek-btn-ghost" id="bKembali">Kembali</button>
        <button type="button" class="btn-red" id="bLanjut">Lanjut</button>
      </div>
    </div>
  </div>
</div>

<!-- POPUP 2: keranjang -->
<div class="ek-modal" id="modalKeranjang" role="dialog" aria-modal="true" aria-labelledby="kTitle" hidden>
  <div class="ek-box">
    <button type="button" class="ek-close" data-tutup aria-label="Tutup"><i class="fas fa-times"></i></button>
    <h2 class="h4 mb-3" id="kTitle">Keranjang</h2>
    <div class="ek-body" id="kBody"></div>
    <form method="post" action="proses_pesan.php" id="formPesan">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <label class="flbl mt-3" for="catatan">Catatan (opsional)</label>
      <input class="fctrl" type="text" id="catatan" name="catatan" maxlength="200" placeholder="Contoh: topping dipisah">
      <div class="ek-foot">
        <div class="ek-preview">Total <strong id="kTotal">Rp0</strong></div>
        <div class="d-flex gap-2">
          <button type="button" class="ek-btn-ghost" id="kTambah">Tambah pesanan</button>
          <button type="submit" class="btn-red" id="kPesan" disabled><i class="fas fa-check"></i>Selesai pesanan</button>
        </div>
      </div>
    </form>
  </div>
</div>

<script>
  window.EK = <?= json_encode($dataJs, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
  window.EK_CSRF = <?= json_encode(csrf_token()) ?>;
</script>
<script src="assets/pesan.js"></script>
<?php require __DIR__ . '/partials/foot.php'; ?>
</body>
</html>
