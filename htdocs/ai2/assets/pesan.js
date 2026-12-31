// Halaman Pesan: popup builder cup, keranjang, dan pratinjau harga.
// Harga di sini HANYA pratinjau. Server (keranjang.php dan proses_pesan.php) menghitung ulang dari database.
(function () {
  'use strict';

  var EK = window.EK;
  var LANGKAH = ['produk', 'rasa', 'ukuran', 'topping'];

  var $ = function (id) { return document.getElementById(id); };
  var rp = function (n) { return 'Rp' + Number(n).toLocaleString('id-ID'); };
  var esc = function (s) {
    return String(s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  };
  var cari = function (daftar, id) {
    for (var i = 0; i < daftar.length; i++) { if (daftar[i].id === id) return daftar[i]; }
    return null;
  };

  // ------------------------------------------------------------ API keranjang
  function api(aksi, ekstra) {
    var body = Object.assign({ aksi: aksi }, ekstra || {});
    return fetch('keranjang.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': window.EK_CSRF },
      body: JSON.stringify(body)
    }).then(function (r) {
      return r.json().then(function (j) { j.status = r.status; return j; });
    });
  }

  // ------------------------------------------------------------ Popup (buka/tutup)
  var terakhirFokus = null;
  function buka(el) {
    terakhirFokus = document.activeElement;
    el.hidden = false;
    var f = el.querySelector('button.ek-opsi, button.btn-red:not(:disabled), .ek-close');
    if (f) f.focus();
  }
  function tutup(el) {
    el.hidden = true;
    if (terakhirFokus && terakhirFokus.focus) terakhirFokus.focus();
  }
  document.querySelectorAll('.ek-modal').forEach(function (m) {
    m.addEventListener('click', function (e) {
      if (e.target === m || e.target.closest('[data-tutup]')) tutup(m);
    });
  });
  document.addEventListener('keydown', function (e) {
    if (e.key !== 'Escape') return;
    document.querySelectorAll('.ek-modal:not([hidden])').forEach(tutup);
  });

  // ------------------------------------------------------------ Keranjang
  var modalK = $('modalKeranjang');
  var cart = { items: [], total: 0, cup: 0 };

  function terapkanCart(j) {
    cart = { items: j.items, total: j.total, cup: j.cup };
    document.querySelectorAll('[data-cart-count]').forEach(function (el) { el.textContent = cart.cup; });
    document.querySelectorAll('[data-cart-total]').forEach(function (el) { el.textContent = rp(cart.total); });
    $('kTotal').textContent = rp(cart.total);
    $('kPesan').disabled = cart.items.length === 0;

    if (!cart.items.length) {
      $('kBody').innerHTML = '<div class="ek-kosong">Keranjang masih kosong.<br>Klik Tambah pesanan untuk mulai.</div>';
      return;
    }
    $('kBody').innerHTML = cart.items.map(function (it) {
      var top = it.topping.length
        ? it.topping.map(function (t) { return esc(t.nama) + ' x' + t.jumlah; }).join(', ')
        : 'tanpa topping';
      return '<div class="ek-cup"><div>' +
        '<strong>' + esc(it.produk) + ' ' + esc(it.ukuran) + '</strong>, ' + esc(it.rasa) +
        '<div class="small text-muted">' + top + '</div>' +
        '<div class="ek-step my-2">' +
        '<button type="button" data-ubah="' + it.index + '" data-d="-1" aria-label="Kurangi jumlah"' + (it.kuantitas <= 1 ? ' disabled' : '') + '>&minus;</button>' +
        '<span>' + it.kuantitas + '</span>' +
        '<button type="button" data-ubah="' + it.index + '" data-d="1" aria-label="Tambah jumlah"' + (it.kuantitas >= EK.maksCup ? ' disabled' : '') + '>+</button>' +
        '</div><br>' +
        '<button type="button" class="ek-hapus" data-hapus="' + it.index + '"><i class="fas fa-trash-alt me-1"></i>Hapus</button>' +
        '</div><div class="ek-price-sm">' + rp(it.subtotal) + '</div></div>';
    }).join('');
  }

  function muatCart() {
    return fetch('keranjang.php').then(function (r) { return r.json(); }).then(function (j) {
      if (j.ok) terapkanCart(j);
    });
  }

  $('kBody').addEventListener('click', function (e) {
    var u = e.target.closest('[data-ubah]');
    if (u) {
      u.disabled = true;
      api('ubah', { index: Number(u.getAttribute('data-ubah')), d: Number(u.getAttribute('data-d')) })
        .then(function (j) { if (j.ok) terapkanCart(j); else { u.disabled = false; alert(j.error); } });
      return;
    }
    var b = e.target.closest('[data-hapus]');
    if (!b) return;
    api('hapus', { index: Number(b.getAttribute('data-hapus')) }).then(function (j) { if (j.ok) terapkanCart(j); });
  });
  $('btnKeranjang').addEventListener('click', function () { buka(modalK); });
  $('kTambah').addEventListener('click', function () { tutup(modalK); bukaBuilder(0); });

  // ------------------------------------------------------------ Builder cup
  var modalB = $('modalBuilder');
  var S = { langkah: 0, produk: 0, rasa: 0, ukuran: 0, topping: {}, qty: 1 };

  function hargaCup() {
    var p = cari(EK.produk, S.produk), u = cari(EK.ukuran, S.ukuran);
    var per = (p ? p.harga : 0) + (u ? u.harga : 0);
    Object.keys(S.topping).forEach(function (id) {
      var t = cari(EK.topping, Number(id));
      if (t) per += t.harga * S.topping[id];
    });
    return per * S.qty;
  }

  // Alamat foto: assets/<folder>/<nama_huruf_kecil>.jpg (sama seperti foto() di PHP).
  var foto = function (folder, nama, kelas) {
    return '<img class="' + kelas + '" src="assets/' + folder + '/' + esc(nama.toLowerCase().replace(/ /g, '_')) + '.jpg" alt="">';
  };

  function pilihHtml(daftar, kunci, info) {
    return '<div class="ek-pilih">' + daftar.map(function (d) {
      return '<button type="button" class="ek-opsi' + (S[kunci] === d.id ? ' on' : '') + '" data-pilih="' + kunci + '" data-id="' + d.id + '">' +
        foto(kunci, d.nama, 'foto-opsi') + esc(d.nama) + (info ? '<small>' + info(d) + '</small>' : '') + '</button>';
    }).join('') + '</div>';
  }

  function toppingHtml() {
    var html = '';
    EK.topping.forEach(function (t) {
      var n = S.topping[t.id] || 0;
      html += '<div class="ek-top"><span>' + foto('topping', t.nama, 'foto-topping') + esc(t.nama) + ' <span class="text-muted">' + rp(t.harga) + '</span></span>' +
        '<span class="ek-step"><button type="button" data-top="' + t.id + '" data-d="-1" aria-label="Kurangi ' + esc(t.nama) + '"' + (n === 0 ? ' disabled' : '') + '>&minus;</button>' +
        '<span>' + n + '</span>' +
        '<button type="button" data-top="' + t.id + '" data-d="1" aria-label="Tambah ' + esc(t.nama) + '"' + (n >= EK.maksTopping ? ' disabled' : '') + '>+</button></span></div>';
    });
    html += '<div class="ek-top mt-2"><strong>Jumlah cup (pilihan sama)</strong>' +
      '<span class="ek-step"><button type="button" data-qty="-1" aria-label="Kurangi cup"' + (S.qty <= 1 ? ' disabled' : '') + '>&minus;</button>' +
      '<span>' + S.qty + '</span>' +
      '<button type="button" data-qty="1" aria-label="Tambah cup"' + (S.qty >= EK.maksCup ? ' disabled' : '') + '>+</button></span></div>';
    return html;
  }

  function gambar() {
    var k = LANGKAH[S.langkah];
    var judul = {
      produk: 'Pilih produk', rasa: 'Pilih rasa', ukuran: 'Pilih ukuran', topping: 'Pilih topping (boleh lebih dari satu, boleh kosong)'
    }[k];
    var isi = '<p class="fw-semibold mb-2">' + judul + '</p>';
    if (k === 'produk') isi += pilihHtml(EK.produk, 'produk', function (d) { return rp(d.harga); });
    if (k === 'rasa') isi += pilihHtml(EK.rasa, 'rasa');
    if (k === 'ukuran') isi += pilihHtml(EK.ukuran, 'ukuran', function (d) { return d.volume + ' ml, ' + (d.harga ? '+' + rp(d.harga) : 'harga dasar'); });
    if (k === 'topping') isi += toppingHtml();
    $('bBody').innerHTML = isi;

    document.querySelectorAll('#bProgress li').forEach(function (li, i) {
      li.className = i === S.langkah ? 'on' : (i < S.langkah ? 'done' : '');
    });
    $('bKembali').style.visibility = S.langkah === 0 ? 'hidden' : 'visible';
    $('bLanjut').innerHTML = S.langkah === LANGKAH.length - 1
      ? '<i class="fas fa-plus"></i>Tambah pesanan' : 'Lanjut';
    $('bHarga').textContent = rp(hargaCup());
  }

  function tampilError(pesan) {
    var el = $('bError');
    el.textContent = pesan || '';
    el.hidden = !pesan;
  }

  function bukaBuilder(produkAwal) {
    S = { langkah: 0, produk: 0, rasa: 0, ukuran: 0, topping: {}, qty: 1 };
    if (produkAwal && cari(EK.produk, produkAwal)) { S.produk = produkAwal; S.langkah = 1; }
    tampilError('');
    gambar();
    buka(modalB);
  }

  $('bBody').addEventListener('click', function (e) {
    var o = e.target.closest('[data-pilih]');
    if (o) { S[o.getAttribute('data-pilih')] = Number(o.getAttribute('data-id')); tampilError(''); gambar(); return; }

    var t = e.target.closest('[data-top]');
    if (t) {
      var id = t.getAttribute('data-top');
      var n = (S.topping[id] || 0) + Number(t.getAttribute('data-d'));
      n = Math.max(0, Math.min(EK.maksTopping, n));
      if (n === 0) delete S.topping[id]; else S.topping[id] = n;
      gambar(); return;
    }
    var q = e.target.closest('[data-qty]');
    if (q) { S.qty = Math.max(1, Math.min(EK.maksCup, S.qty + Number(q.getAttribute('data-qty')))); gambar(); }
  });

  $('bKembali').addEventListener('click', function () {
    if (S.langkah > 0) { S.langkah--; tampilError(''); gambar(); }
  });

  $('bLanjut').addEventListener('click', function () {
    var k = LANGKAH[S.langkah];
    if (k !== 'topping') {
      if (!S[k]) { tampilError('Pilih salah satu dulu.'); return; }
      S.langkah++; tampilError(''); gambar(); return;
    }
    // Langkah terakhir: kirim ke keranjang (session) lewat server.
    var btn = $('bLanjut');
    btn.disabled = true;
    api('tambah', { item: { produk: S.produk, rasa: S.rasa, ukuran: S.ukuran, kuantitas: S.qty, topping: S.topping } })
      .then(function (j) {
        if (!j.ok) { tampilError(j.error || 'Gagal menambah pesanan.'); return; }
        terapkanCart(j);
        tutup(modalB);
        buka(modalK);
      })
      .catch(function () { tampilError('Koneksi bermasalah. Coba lagi.'); })
      .then(function () { btn.disabled = false; });
  });

  $('btnTambah').addEventListener('click', function () { bukaBuilder(0); });

  // ------------------------------------------------------------ Mulai
  muatCart().then(function () {
    if (EK.produkAwal) bukaBuilder(EK.produkAwal);
  });
})();
