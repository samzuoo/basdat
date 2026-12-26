<?php
// Navbar halaman setelah login. Set $halaman ('main' | 'pesan' | 'saya') untuk menandai menu aktif.
$p = pelanggan_login();
$halaman = $halaman ?? '';
$jmlCup = 0;
foreach (keranjang() as $it) { $jmlCup += $it['kuantitas']; }
?>
<nav class="navbar navbar-expand-lg" id="nav">
  <div class="container">
    <a class="navbar-brand" href="main.php">
      <div class="blogo">
        <div class="bico"><i class="fas fa-ice-cream"></i></div>
        <div>
          <div class="bname"><?= e(APP_NAME) ?></div>
          <div class="bsub">Es krim &amp; yoghurt</div>
        </div>
      </div>
    </a>
    <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navmenu" aria-label="Buka menu">
      <i class="fas fa-bars" style="color:var(--primary);font-size:1.35rem;"></i>
    </button>
    <div class="collapse navbar-collapse" id="navmenu">
      <ul class="navbar-nav mx-auto">
        <li class="nav-item"><a class="nav-link <?= $halaman === 'main' ? 'active' : '' ?>" href="main.php">Beranda</a></li>
        <li class="nav-item"><a class="nav-link <?= $halaman === 'pesan' ? 'active' : '' ?>" href="pesan.php">Pesan</a></li>
        <li class="nav-item"><a class="nav-link <?= $halaman === 'saya' ? 'active' : '' ?>" href="pesanan_saya.php">Pesanan saya</a></li>
      </ul>
      <div class="d-flex align-items-center gap-2 flex-wrap">
        <span class="ek-user"><i class="fas fa-user-circle me-1"></i><?= e($p['nama'] ?? '') ?></span>
        <a href="pesan.php" class="nav-link nav-cta"><i class="fas fa-shopping-cart me-1"></i>Keranjang
          <span class="ek-badge" data-cart-count><?= $jmlCup ?></span></a>
        <a href="logout.php" class="ek-logout" title="Keluar"><i class="fas fa-sign-out-alt"></i><span class="ms-1">Keluar</span></a>
      </div>
    </div>
  </div>
</nav>
