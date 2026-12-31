# Basis Data - Kelompok 4

Web pemesanan es krim dan yoghurt self-service (PHP + MySQL, tampilan template Sarab).
Pelanggan login dengan nama dan nomor HP, memilih produk, rasa, ukuran, dan topping lewat popup,
lalu menekan **Pesan** dan mendapat nomor antrian.

GitHub dipakai sebagai tempat menyimpan dan berbagi file (bukan hosting). Web dijalankan lewat XAMPP di laptop masing-masing.

## Cara menjalankan

Syarat: XAMPP dengan PHP 8.0 atau lebih baru.

1. Nyalakan **Apache** dan **MySQL** di XAMPP Control Panel.
2. Clone repo ke `C:\xampp\htdocs\`:
   `git clone https://github.com/samzuoo/basdat.git`
3. Buka `http://localhost/phpmyadmin`, tab **SQL** atau **Import**, lalu jalankan `sql/eskrim_yogurt_schema_v8.sql`.
   Skrip ini membuat database `basdatuas` dari nol. Import ulang menghapus semua pesanan lama di database lokal.
4. Buka `http://localhost/basdat/`.

Kalau MySQL kamu memakai password: buat file `koneksi.local.php` (contoh isinya ada di komentar `koneksi.php`), lalu isi password-nya.
File `koneksi.local.php` tidak ikut ke GitHub.

## Alur halaman

| Halaman | File |
|---|---|
| Judul + tombol Start | `index.php` |
| Login pelanggan | `login.php` |
| Beranda (menu, harga) | `main.php` |
| Pesan: popup pilih cup + keranjang | `pesan.php`, `keranjang.php`, `assets/pesan.js` |
| Simpan pesanan (transaksi database) | `proses_pesan.php` |
| Riwayat pesanan + nomor antrian (`?id=...`) | `pesanan_saya.php` |

Pendukung: `koneksi.php` (PDO), `helpers.php` (session, login, hitung harga), `partials/` (kepala, navbar, footer), `assets/` (CSS dan JS sendiri), `sarab/` (template).

## Struktur

- `sql/` : skema dan data database
- `sarab/` : template Sarab (CSS, JS, gambar)
- `docs/` : EER dan dokumen (kalau ada)

## Aturan kerja bareng

- Klik **Fetch origin** dan **Pull origin** di GitHub Desktop sebelum mulai kerja dan sebelum push.
- Jangan edit harga di tabel `produk`, `ukuran`, dan `topping` setelah ada pesanan, karena rincian pesanan lama membaca harga dari tabel master.
