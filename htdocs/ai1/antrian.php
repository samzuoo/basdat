<?php
require __DIR__ . '/helpers.php';
$p = wajib_login();

$id = (int) ($_GET['id'] ?? ($_SESSION['order_terakhir'] ?? 0));

// Hanya pemilik pesanan yang boleh melihat.
$st = $pdo->prepare('SELECT id_order, tanggal_order, nomor_antrian, total_harga, catatan
                       FROM orders WHERE id_order = :o AND id_pelanggan = :p');
$st->execute([':o' => $id, ':p' => $p['id']]);
$order = $st->fetch();
if (!$order) {
    redirect('pesanan_saya.php');
}

$st = $pdo->prepare('SELECT nama_produk, nama_ukuran, nama_rasa, topping, kuantitas, subtotal
                       FROM v_detail_pesanan WHERE id_order = :o ORDER BY id_item');
$st->execute([':o' => $id]);
$cups = $st->fetchAll();

$judul = 'Nomor antrian';
$halaman = 'pesan';
require __DIR__ . '/partials/head.php';
require __DIR__ . '/partials/nav.php';
?>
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
<?php require __DIR__ . '/partials/foot.php'; ?>
</body>
</html>
