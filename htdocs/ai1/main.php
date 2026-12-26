  <?php
  require __DIR__ . '/helpers.php';
  $p = wajib_login();
  $m = master($pdo);

  // Kelompokkan topping per jenis untuk ditampilkan.
  $topPerJenis = [];
  foreach ($m['topping'] as $t) {
      $topPerJenis[$t['jenis']][] = $t;
  }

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
              <div class="ek-produk-ico"><i class="fas <?= $pr['nama'] === 'Ice Cream' ? 'fa-ice-cream' : 'fa-cookie-bite' ?>"></i></div>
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
      <div class="d-flex flex-wrap gap-2">
        <?php foreach ($m['rasa'] as $r): ?>
          <span class="ek-chip"><?= e($r['nama']) ?></span>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <section class="ek-sec ek-sec-alt">
    <div class="container">
      <h2 class="ek-h">Topping</h2>
      <p class="ek-lead">Harga per satu porsi topping. Satu cup boleh diberi beberapa topping, tanpa batas.</p>
      <div class="row g-4">
        <?php foreach ($topPerJenis as $jenis => $list): ?>
          <div class="col-md-4 col-sm-6">
            <div class="ek-card h-100">
              <h3 class="h6 mb-3"><?= e($jenis) ?></h3>
              <ul class="ek-list">
                <?php foreach ($list as $t): ?>
                  <li><span><?= e($t['nama']) ?></span><span class="ek-price-sm"><?= rupiah($t['harga']) ?></span></li>
                <?php endforeach; ?>
              </ul>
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
      <p class="small text-muted mb-0">Harga satu cup = (harga produk + tambahan ukuran + harga topping &times; jumlah) &times; kuantitas.</p>
    </div>
  </section>

  <?php require __DIR__ . '/partials/foot.php'; ?>
  </body>
  </html>
