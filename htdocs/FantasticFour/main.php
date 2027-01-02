<?php
require __DIR__ . '/helpers.php';
$p = wajib_login();
$m = master($pdo);

$judul = 'Beranda';
$halaman = 'main';
require __DIR__ . '/partials/head.php';
require __DIR__ . '/partials/nav.php';
?>
<header class="ek-hero">
  <div class="container">
    <p class="slbl mb-1">Halo, <?= e($p['nama']) ?></p>
    <h1 class="ek-hero-title">Mau es krim atau yoghurt hari ini?</h1>
    <p class="ek-hero-sub">Pilih produk, rasa, ukuran, dan topping sesukamu. Satu pesanan boleh berisi beberapa cup, dan setelah dipesan kamu dapat nomor antrian.</p>
    <div class="d-flex flex-wrap gap-2">
      <a href="pesan.php" class="btn-red"><i class="fas fa-ice-cream"></i>Mulai pesan</a>
      <a href="pesanan_saya.php" class="ek-btn-ghost"><i class="fas fa-receipt"></i>Pesanan saya</a>
    </div>
  </div>
</header>

<section class="ek-sec">
  <div class="container">
    <h2 class="ek-h">Produk</h2>
    <p class="ek-lead">Harga dasar untuk ukuran Small. Ukuran lebih besar dan topping ditambahkan di atasnya.</p>
    <div class="row g-4">
      <?php foreach ($m['produk'] as $pr): ?>
        <div class="col-md-6">
          <div class="ek-card ek-produk">
            <img src="<?= foto('produk', $pr['nama']) ?>" alt="<?= e($pr['nama']) ?>" width="90" height="90" class="rounded-circle flex-shrink-0" style="object-fit:cover">
            <div>
              <h3 class="h4 mb-1"><?= e($pr['nama']) ?></h3>
              <div class="ek-price"><?= rupiah($pr['harga']) ?></div>
            </div>
            <a href="pesan.php?produk=<?= $pr['id'] ?>" class="btn-red ms-auto">Pesan</a>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="ek-sec ek-sec-alt">
  <div class="container">
    <h2 class="ek-h">Ukuran</h2>
    <div class="row g-3">
      <?php foreach ($m['ukuran'] as $u): ?>
        <div class="col-sm-4">
          <div class="ek-card text-center">
            <img src="<?= foto('ukuran', $u['nama']) ?>" alt="Cup <?= e($u['nama']) ?>"
                 loading="lazy" class="rounded-3 d-block mx-auto mb-2" style="width:100%;max-width:160px">
            <h3 class="h5 mb-1"><?= e($u['nama']) ?></h3>
            <div class="text-muted small mb-2">sekitar <?= $u['volume'] ?> ml</div>
            <div class="ek-price"><?= $u['harga'] > 0 ? '+' . rupiah($u['harga']) : 'Harga dasar' ?></div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="ek-sec">
  <div class="container">
    <h2 class="ek-h">Rasa</h2>
    <p class="ek-lead">Semua rasa harganya sama dan bisa dipilih untuk es krim maupun yoghurt.</p>
    <div class="row g-3 row-cols-2 row-cols-sm-3 row-cols-lg-5">
      <?php foreach ($m['rasa'] as $r): ?>
        <div class="col">
          <div class="ek-card text-center p-2 h-100">
            <img src="<?= foto('rasa', $r['nama']) ?>" alt="<?= e($r['nama']) ?>"
                 loading="lazy" class="rounded-3 w-100 mb-2" style="aspect-ratio:1;object-fit:cover">
            <div class="fw-semibold"><?= e($r['nama']) ?></div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="ek-sec ek-sec-alt">
  <div class="container">
    <h2 class="ek-h">Topping</h2>
    <p class="ek-lead">Harga per satu porsi topping. Satu cup boleh diberi beberapa topping, tanpa batas.</p>
    <div class="row g-3 row-cols-2 row-cols-sm-3 row-cols-lg-4">
      <?php foreach ($m['topping'] as $t): ?>
        <div class="col">
          <div class="ek-card p-2 h-100 d-flex align-items-center gap-2">
            <img src="<?= foto('topping', $t['nama']) ?>" alt="" loading="lazy" width="44" height="44" class="rounded-circle flex-shrink-0" style="object-fit:cover">
            <div>
              <div class="fw-semibold"><?= e($t['nama']) ?></div>
              <div class="ek-price-sm"><?= rupiah($t['harga']) ?></div>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="ek-sec">
  <div class="container">
    <h2 class="ek-h">Cara memesan</h2>
    <ol class="ek-steps">
      <li>Buka halaman <strong>Pesan</strong>, klik <strong>Tambah pesanan</strong>.</li>
      <li>Pilih produk, rasa, ukuran, lalu topping.</li>
      <li>Tambah cup lain kalau perlu.</li>
      <li>Klik <strong>Selesai pesanan</strong> dan ambil nomor antrianmu.</li>
    </ol>
  </div>
</section>

<?php require __DIR__ . '/partials/foot.php'; ?>
</body>
</html>
