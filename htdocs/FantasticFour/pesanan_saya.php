<?php
require __DIR__ . '/helpers.php';
$p = wajib_login();

// Halaman ini punya dua tampilan:
//   pesanan_saya.php       -> daftar semua pesanan milikku
//   pesanan_saya.php?id=5  -> nomor antrian + rincian satu pesanan (tampil setelah menekan Pesan)
$idLihat = (int) ($_GET['id'] ?? 0);

if ($idLihat) {
    // Tampilan nomor antrian. Hanya pemilik pesanan yang boleh melihat.
    $st = $pdo->prepare('SELECT id_order, tanggal_order, nomor_antrian, total_harga, catatan
                           FROM orders WHERE id_order = :o AND id_pelanggan = :p');
    $st->execute([':o' => $idLihat, ':p' => $p['id']]);
    $order = $st->fetch();
    if (!$order) {
        redirect('pesanan_saya.php');
    }

    $st = $pdo->prepare('SELECT nama_produk, nama_ukuran, nama_rasa, topping, kuantitas, subtotal
                           FROM v_detail_pesanan WHERE id_order = :o ORDER BY id_item');
    $st->execute([':o' => $idLihat]);
    $cups = $st->fetchAll();

    $judul = 'Nomor antrian';
    $halaman = 'pesan';
} else {
    // Tampilan daftar pesanan: kelompokkan baris per pesanan.
    $st = $pdo->prepare('SELECT id_order, tanggal_order, nomor_antrian, id_item, nama_produk, nama_ukuran,
                                nama_rasa, topping, kuantitas, subtotal, total_harga
                           FROM v_detail_pesanan
                          WHERE id_pelanggan = :p
                          ORDER BY id_order DESC, id_item');
    $st->execute([':p' => $p['id']]);

    $pesanan = [];
    foreach ($st as $r) {
        $o = (int) $r['id_order'];
        if (!isset($pesanan[$o])) {
            $pesanan[$o] = [
                'tanggal' => $r['tanggal_order'], 'antrian' => (int) $r['nomor_antrian'],
                'total' => (int) $r['total_harga'], 'cups' => [],
            ];
        }
        $pesanan[$o]['cups'][] = $r;
    }

    $judul = 'Pesanan saya';
    $halaman = 'saya';
}

require __DIR__ . '/partials/head.php';
require __DIR__ . '/partials/nav.php';
?>
<?php if ($idLihat): ?>
<main class="container ek-sec">
  <div class="ek-antrian">
    <div class="ek-ok"><i class="fas fa-check-circle"></i></div>
    <h1 class="h3 mb-1">Pesanan diterima</h1>
    <p class="text-muted mb-3">Tunggu nomor ini dipanggil, <?= e($p['nama']) ?>.</p>
    <div class="ek-nomor"><?= (int) $order['nomor_antrian'] ?></div>
    <div class="small text-muted mb-4">Nomor antrian <?= e(date('d/m/Y', strtotime($order['tanggal_order']))) ?></div>

    <div class="ek-card text-start mb-4">
      <?php foreach ($cups as $c): ?>
        <div class="ek-cup">
          <div>
            <strong><?= e($c['nama_produk']) ?> <?= e($c['nama_ukuran']) ?></strong>, <?= e($c['nama_rasa']) ?>
            <?php if ($c['kuantitas'] > 1): ?><span class="ek-qty">&times;<?= (int) $c['kuantitas'] ?></span><?php endif; ?>
            <div class="small text-muted">Topping: <?= e($c['topping']) ?></div>
          </div>
          <div class="ek-price-sm"><?= rupiah((int) $c['subtotal']) ?></div>
        </div>
      <?php endforeach; ?>
      <?php if ($order['catatan']): ?>
        <div class="small text-muted mt-2">Catatan: <?= e($order['catatan']) ?></div>
      <?php endif; ?>
      <div class="ek-total"><span>Total</span><span><?= rupiah((int) $order['total_harga']) ?></span></div>
    </div>

    <div class="d-flex flex-wrap gap-2 justify-content-center">
      <a href="pesan.php" class="btn-red"><i class="fas fa-ice-cream"></i>Pesan lagi</a>
      <a href="pesanan_saya.php" class="ek-btn-ghost"><i class="fas fa-receipt"></i>Pesanan saya</a>
    </div>
  </div>
</main>
<?php else: ?>
<main class="container ek-sec">
  <h1 class="ek-h mb-4">Pesanan saya</h1>

  <?php if (!$pesanan): ?>
    <div class="ek-card text-center py-5">
      <p class="mb-3">Kamu belum punya pesanan.</p>
      <a href="pesan.php" class="btn-red"><i class="fas fa-ice-cream"></i>Pesan sekarang</a>
    </div>
  <?php endif; ?>

  <?php foreach ($pesanan as $idOrder => $o): ?>
    <div class="ek-card mb-4">
      <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
          <span class="ek-nomor-kecil">Antrian <?= $o['antrian'] ?></span>
          <span class="text-muted small ms-2"><?= e(date('d/m/Y', strtotime($o['tanggal']))) ?></span>
        </div>
        <a class="small" href="pesanan_saya.php?id=<?= $idOrder ?>">Lihat nomor antrian</a>
      </div>
      <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
          <thead><tr><th>Produk</th><th>Ukuran</th><th>Rasa</th><th>Topping</th><th class="text-center">Jumlah</th><th class="text-end">Subtotal</th></tr></thead>
          <tbody>
          <?php foreach ($o['cups'] as $c): ?>
            <tr>
              <td><?= e($c['nama_produk']) ?></td>
              <td><?= e($c['nama_ukuran']) ?></td>
              <td><?= e($c['nama_rasa']) ?></td>
              <td><?= e($c['topping']) ?></td>
              <td class="text-center"><?= (int) $c['kuantitas'] ?></td>
              <td class="text-end"><?= rupiah((int) $c['subtotal']) ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
          <tfoot><tr><th colspan="5" class="text-end">Total</th><th class="text-end"><?= rupiah($o['total']) ?></th></tr></tfoot>
        </table>
      </div>
    </div>
  <?php endforeach; ?>
</main>
<?php endif; ?>
<?php require __DIR__ . '/partials/foot.php'; ?>
</body>
</html>
