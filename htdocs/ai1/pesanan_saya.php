<?php
require __DIR__ . '/helpers.php';
$p = wajib_login();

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
require __DIR__ . '/partials/head.php';
require __DIR__ . '/partials/nav.php';
?>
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
        <a class="small" href="antrian.php?id=<?= $idOrder ?>">Lihat nomor antrian</a>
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
<?php require __DIR__ . '/partials/foot.php'; ?>
</body>
</html>
