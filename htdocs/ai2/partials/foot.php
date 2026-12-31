<style>
.ff-foot { margin-top: auto; background: linear-gradient(120deg, #cde9fb, #e9e0fa 60%, #ffdbe5); color: #1f4e73; padding: 48px 0 18px; }
.ff-brand { font-family: "Playfair Display", serif; font-weight: 900; font-size: 2rem; line-height: 1.1; }
.ff-badge { display: inline-block; background: #fff; border-radius: 50px; padding: 5px 16px; font-size: .8rem; font-weight: 700; margin: 12px 0; }
.ff-title { font-size: .8rem; font-weight: 700; text-transform: uppercase; letter-spacing: .08em; margin-bottom: 14px; }
.ff-member { display: flex; align-items: center; gap: 10px; background: rgba(255,255,255,.7); border-radius: 14px; padding: 10px 12px; height: 100%; }
.ff-avatar { flex: 0 0 36px; height: 36px; border-radius: 50%; background: #a9d8f5; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: .8rem; }
.ff-member strong { display: block; font-size: .85rem; line-height: 1.3; }
.ff-member small { font-size: .75rem; opacity: .75; }
.ff-wa { display: inline-flex; align-items: center; gap: 10px; background: #1f4e73; color: #fff; border-radius: 50px; padding: 11px 22px; font-weight: 600; font-size: .9rem; text-decoration: none; }
.ff-wa:hover { background: #2f7fb5; color: #fff; }
.ff-line { border-top: 1px solid rgba(31,78,115,.18); margin-top: 32px; padding-top: 16px; text-align: center; font-size: .8rem; }
</style>
<div class="ff-foot" role="contentinfo">
  <div class="container">
    <div class="row g-4">
      <div class="col-lg-4">
        <div class="ff-brand"><?= e(APP_NAME) ?></div>
        <span class="ff-badge">Kelompok 4</span>
        <p class="small mb-3">Es krim dan yoghurt racikanmu sendiri.</p>
        <div class="ff-title mb-2">Contact Person</div>
        <a class="ff-wa" href="https://wa.me/62895354068252" target="_blank" rel="noopener"><i class="fab fa-whatsapp"></i>0895-3540-68252</a>
      </div>
      <div class="col-lg-8">
        <div class="ff-title">Anggota Kelompok</div>
        <div class="row g-3">
          <?php foreach ([
              ['AS', 'Anggun Sarmila', '1314625003'],
              ['VA', 'Victoria Anggun Utami', '1314625043'],
              ['FS', 'Felice Santoso', '1314625044'],
              ['MH', 'Muhammad Hisyam Mujahid', '1314625082'],
          ] as [$inisial, $nama, $nim]): ?>
            <div class="col-sm-6">
              <div class="ff-member">
                <span class="ff-avatar"><?= $inisial ?></span>
                <div><strong><?= $nama ?></strong><small><?= $nim ?></small></div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
    <div class="ff-line">Proyek Basis Data &middot; Kelompok 4</div>
  </div>
</div>
<script src="sarab/js/bootstrap.bundle.min.js"></script>
