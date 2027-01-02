<?php
require __DIR__ . '/helpers.php';

// TOMBOL "PESAN": menyimpan isi keranjang ke database.
// Urutannya 6 langkah, dari atas ke bawah.

// 1. Pelanggan harus sudah login, dan formulir harus dikirim dari halaman kita sendiri.
$p = wajib_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_valid($_POST['csrf'] ?? null)) {
    redirect('pesan.php?err=sesi');
}

// 2. Ambil daftar harga dari database (produk, ukuran, topping).
$m = master($pdo);

// 3. Periksa isi keranjang. Kalau ada pilihan yang tidak ada di database, batalkan.
$items = [];
foreach (keranjang() as $mentah) {
    $item = normalisasi_item($m, $mentah);
    if ($item === null) {
        redirect('pesan.php?err=item');
    }
    $items[] = $item;
}
if (!$items) {
    redirect('pesan.php?err=kosong');
}

// 4. Hitung total harga dari harga di database (bukan dari browser).
$total   = total_keranjang($m, $items);
$catatan = potong_teks(trim((string) ($_POST['catatan'] ?? '')), 200) ?: null;

// 5. Simpan semuanya. Kalau ada satu langkah yang gagal, semuanya dibatalkan
//    (rollBack), jadi tidak pernah ada pesanan yang tersimpan setengah-setengah.
try {
    $pdo->beginTransaction();

    // 5a. Buat pesanannya. Nomor antrian diisi otomatis oleh trigger di database.
    $pdo->prepare('INSERT INTO orders (id_pelanggan, catatan, total_harga, dibuat_pada) VALUES (?, ?, ?, NOW())')
        ->execute([$p['id'], $catatan, $total]);
    $idOrder = (int) $pdo->lastInsertId();

    // 5b. Simpan tiap cup, lalu topping milik cup itu.
    foreach ($items as $item) {
        $pdo->prepare('INSERT INTO item_pesanan (id_order, id_produk, id_ukuran, id_rasa, kuantitas)
                       VALUES (?, ?, ?, ?, ?)')
            ->execute([$idOrder, $item['produk'], $item['ukuran'], $item['rasa'], $item['kuantitas']]);
        $idItem = (int) $pdo->lastInsertId();

        foreach ($item['topping'] as $idTopping => $jumlah) {
            $pdo->prepare('INSERT INTO item_topping (id_item, id_topping, jumlah) VALUES (?, ?, ?)')
                ->execute([$idItem, $idTopping, $jumlah]);
        }
    }

    $pdo->commit();   // semua berhasil: simpan permanen
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack(); // ada yang gagal: batalkan semuanya
    }
    error_log('proses_pesan gagal: ' . $e->getMessage());
    redirect('pesan.php?err=gagal');   // keranjang masih utuh, pelanggan tinggal tekan Pesan lagi
}

// 6. Kosongkan keranjang, lalu tampilkan nomor antrian.
keranjang_simpan([]);
redirect('pesanan_saya.php?id=' . $idOrder);
