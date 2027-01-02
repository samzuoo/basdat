<?php
require __DIR__ . '/helpers.php';

if (pelanggan_login()) {
    redirect('main.php');
}

$error = '';
$nama  = '';
$hp    = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim((string) ($_POST['nama'] ?? ''));
    $hp   = trim((string) ($_POST['hp'] ?? ''));
    $hpNorm = normalisasi_hp($hp);

    if (!csrf_valid($_POST['csrf'] ?? null)) {
        $error = 'Sesi habis. Muat ulang halaman lalu coba lagi.';
    } elseif (panjang_teks($nama) < 2 || panjang_teks($nama) > 50) {
        $error = 'Nama harus 2 sampai 50 karakter.';
    } elseif ($hpNorm === null) {
        $error = 'Nomor HP tidak valid. Contoh: 081234567890.';
    } else {
        // Nomor HP bersifat unik. Kalau sudah terdaftar, namanya harus sama; kalau belum, akun dibuat otomatis.
        // Huruf besar/kecil dan spasi dobel diabaikan: "Andi  Putra" sama dengan "andi putra".
        $rapikan = fn(string $n): string => strtolower(preg_replace('/\s+/', ' ', trim($n)));
        $st = $pdo->prepare('SELECT id_pelanggan, nama_pelanggan FROM pelanggan WHERE nomor_hp = :hp');
        $st->execute([':hp' => $hpNorm]);
        $row = $st->fetch();

        if (!$row) {
            $ins = $pdo->prepare('INSERT INTO pelanggan (nama_pelanggan, nomor_hp) VALUES (:nama, :hp)');
            $ins->execute([':nama' => $nama, ':hp' => $hpNorm]);
            $row = ['id_pelanggan' => (int) $pdo->lastInsertId(), 'nama_pelanggan' => $nama];
        }

        if ($rapikan($row['nama_pelanggan']) !== $rapikan($nama)) {
            $error = 'Nomor HP ini sudah dipakai dengan nama lain. Masukkan nama yang sama seperti saat daftar, atau pakai nomor lain.';
        } else {
            session_regenerate_id(true);
            $_SESSION['pelanggan'] = [
                'id'   => (int) $row['id_pelanggan'],
                'nama' => $row['nama_pelanggan'],
                'hp'   => $hpNorm,
            ];
            redirect('main.php');
        }
    }
}



$judul = 'Masuk';
$bodyClass = 'ek-login-page';
require __DIR__ . '/partials/head.php';
?>
<main class="ek-center">

<style>
.fcard.ek-login {
  display: flex;
  flex-direction: column;
  max-width: 440px;
  width: 100%;
}

.fcard.ek-login .alert {
  width: 100%;
  overflow-wrap: anywhere;
  line-height: 1.4;
}
</style>
  <div class="fcard ek-login">
    <div class="text-center mb-4">
      <div class="bico mx-auto mb-3" style="width:58px;height:58px;font-size:1.6rem;"><i class="fas fa-ice-cream"></i></div>
      <h2 class="h3 mb-1">Masuk untuk memesan</h2>
      <p class="text-muted small mb-0">Belum terdaftar? Akun dibuat otomatis dari nama dan nomor HP kamu.</p>
    </div>

    

    <form method="post" autocomplete="off" novalidate>
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <div class="mb-3">
        <label class="flbl" for="nama">Nama</label>
        <input class="fctrl" type="text" id="nama" name="nama" maxlength="50" required value="<?= e($nama) ?>" placeholder="Contoh: Andi">
      </div>
      <div class="mb-4">
        <label class="flbl" for="hp">Nomor HP</label>
        <input class="fctrl" type="tel" id="hp" name="hp" maxlength="20" required value="<?= e($hp) ?>" placeholder="081234567890" inputmode="tel">
      </div>
      <button class="btn-red w-100 justify-content-center" type="submit"><i class="fas fa-sign-in-alt"></i>Masuk</button>
    </form>
    <div class="text-center mt-3"><a href="index.php" class="small text-muted">Kembali ke awal</a></div>

    <?php if ($error): ?>
      <div class="alert alert-danger py-2 small" role="alert"><?= e($error) ?></div>
    <?php endif; ?>
  </div>
</main>
<script src="sarab/js/bootstrap.bundle.min.js"></script>
</body>
</html>
