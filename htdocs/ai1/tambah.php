<?php
require __DIR__ . '/helpers.php';
wajib_login();

$ambil = fn($sql) => $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
$pilihan = [
    'id_produk' => ['Produk', $ambil('SELECT id_produk id, nama_produk nama, harga_dasar harga FROM produk ORDER BY id_produk')],
    'id_rasa'   => ['Rasa', $ambil('SELECT id_rasa id, nama_rasa nama, 0 harga FROM rasa ORDER BY id_rasa')],
    'id_ukuran' => ['Ukuran', $ambil('SELECT id_ukuran id, nama_ukuran nama, tambahan_harga harga FROM ukuran ORDER BY id_ukuran')],
];
$topping = $ambil('SELECT id_topping id, nama_topping nama, jenis, harga FROM topping ORDER BY jenis, nama_topping');

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $cup = ['kuantitas' => max(1, min(50, (int) ($_POST['kuantitas'] ?? 1))), 'topping' => []];
    foreach ($pilihan as $nama => [$label, $list]) {
        $id = (int) ($_POST[$nama] ?? 0);
        if (!in_array($id, array_column($list, 'id'))) $error = 'Pilih produk, rasa, dan ukuran dulu.';
        $cup[$nama] = $id;
    }
    foreach ($topping as $t) {
        $jml = min(20, (int) ($_POST['topping'][$t['id']] ?? 0));
        if ($jml > 0) $cup['topping'][$t['id']] = $jml;
    }
    if (!$error) {
        $_SESSION['keranjang'][uniqid()] = $cup;
        header('Location: pesan.php');
        exit;
    }
}

$judul = 'Tambah pesanan';
$halaman = 'pesan';
require __DIR__ . '/partials/head.php';
require __DIR__ . '/partials/nav.php';
?>
<section class="ek-sec">
  <div class="container" style="max-width:760px">
    <h1 class="ek-h">Pilih cup kamu</h1>
    <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>

    <form method="post">
      <?php foreach ($pilihan as $nama => [$label, $list]): ?>
        <h2 class="h5 mt-4"><?= $label ?></h2>
        <div class="d-flex flex-wrap gap-2">
          <?php foreach ($list as $o): ?>
            <input type="radio" class="btn-check" required name="<?= $nama ?>" id="<?= $nama . $o['id'] ?>" value="<?= $o['id'] ?>"
              <?= $nama === 'id_produk' && ($_GET['produk'] ?? '') == $o['id'] ? 'checked' : '' ?>>
            <label class="btn btn-outline-danger" for="<?= $nama . $o['id'] ?>">
              <?= e($o['nama']) ?><?php if ($o['harga'] > 0): ?> (<?= ($nama === 'id_ukuran' ? '+' : '') . rupiah($o['harga']) ?>)<?php endif; ?>
            </label>
          <?php endforeach; ?>
        </div>
      <?php endforeach; ?>

      <h2 class="h5 mt-4">Topping</h2>
      <p class="text-muted small">Isi jumlah porsi. Biarkan 0 kalau tidak mau.</p>
      <div class="row g-2">
        <?php foreach ($topping as $t): ?>
          <div class="col-sm-6">
            <label class="d-flex align-items-center justify-content-between gap-2 border rounded p-2">
              <span><?= e($t['nama']) ?> <small class="text-muted"><?= rupiah($t['harga']) ?></small></span>
              <input type="number" name="topping[<?= $t['id'] ?>]" value="0" min="0" max="20" class="form-control" style="width:80px">
            </label>
          </div>
        <?php endforeach; ?>
      </div>

      <label class="h5 mt-4" for="kuantitas">Jumlah cup dengan racikan ini</label>
      <input id="kuantitas" type="number" name="kuantitas" value="1" min="1" max="50" class="form-control mb-4" style="width:120px">

      <button class="btn-red border-0">Simpan cup</button>
      <a href="pesan.php" class="ek-btn-ghost ms-2">Batal</a>
    </form>
  </div>
</section>
<?php require __DIR__ . '/partials/foot.php'; ?>
</body>
</html>
