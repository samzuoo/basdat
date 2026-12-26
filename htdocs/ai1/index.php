<?php
require __DIR__ . '/helpers.php';
$judul = 'Selamat datang';
$bodyClass = 'ek-title-page';
$tujuan = pelanggan_login() ? 'main.php' : 'login.php';
require __DIR__ . '/partials/head.php';
?>
<main class="ek-title">
  <div class="ek-title-art" aria-hidden="true"><i class="fas fa-ice-cream"></i></div>
  <p class="slbl mb-1">Pesan sendiri, tanpa antre di kasir</p>
  <h1 class="ek-title-name"><?= e(APP_NAME) ?></h1>
  <p class="ek-title-sub">Es krim dan yoghurt dengan rasa dan topping pilihanmu.</p>
  <a href="<?= e($tujuan) ?>" class="btn-red ek-start"><i class="fas fa-play"></i>Start</a>
</main>
<script src="sarab/js/bootstrap.bundle.min.js"></script>
</body>
</html>
