<?php
declare(strict_types=1);
require __DIR__ . '/helpers.php';

// Tombol "Pesan": simpan keranjang ke database dalam SATU transaksi.
// orders -> item_pesanan -> item_topping -> UPDATE total_harga -> COMMIT
// Baris orders baru dibuat di sini (bukan di awal), jadi nomor antrian tidak terbuang.

$p = wajib_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('pesan.php');
}
if (!csrf_valid($_POST['csrf'] ?? null)) {
    redirect('pesan.php?err=sesi');
}

$m = master($pdo);

// Validasi ulang semua isi keranjang terhadap data master.
$items = [];
foreach (keranjang() as $raw) {
    $it = normalisasi_item($m, $raw);
    if ($it === null) {
        redirect('pesan.php?err=item');
    }
    $items[] = $it;
}
if (!$items) {
    redirect('pesan.php?err=kosong');
}

$catatan = trim((string) ($_POST['catatan'] ?? ''));
$catatan = potong_teks($catatan, 200);
$catatan = $catatan === '' ? null : $catatan;
$total   = total_keranjang($m, $items);

$idOrder = 0;
$sukses  = false;

// Nomor antrian dihitung trigger (MAX + 1). Kalau banyak pelanggan menekan Pesan di detik yang sama,
// transaksi bisa saling kunci (deadlock). GET_LOCK membuat mereka antre satu per satu selama
// proses simpan yang cuma beberapa milidetik. Kalau tetap gagal, transaksi diulang dari awal.
const MAKS_COBA = 6;
$punyaKunci = false;

for ($coba = 1; $coba <= MAKS_COBA && !$sukses; $coba++) {
    try {
        $punyaKunci = (bool) $pdo->query("SELECT GET_LOCK('antrian_orders', 5)")->fetchColumn();
        $pdo->beginTransaction();

        $pdo->prepare('INSERT INTO orders (id_pelanggan, catatan, dibuat_pada) VALUES (:p, :c, NOW())')
            ->execute([':p' => $p['id'], ':c' => $catatan]);
        $idOrder = (int) $pdo->lastInsertId();

        $insItem = $pdo->prepare(
            'INSERT INTO item_pesanan (id_order, id_produk, id_ukuran, id_rasa, kuantitas)
             VALUES (:o, :pr, :u, :r, :q)'
        );
        $insTop = $pdo->prepare(
            'INSERT INTO item_topping (id_item, id_topping, jumlah) VALUES (:i, :t, :j)'
        );
        foreach ($items as $it) {
            $insItem->execute([
                ':o' => $idOrder, ':pr' => $it['produk'], ':u' => $it['ukuran'],
                ':r' => $it['rasa'], ':q' => $it['kuantitas'],
            ]);
            $idItem = (int) $pdo->lastInsertId();
            foreach ($it['topping'] as $idTop => $jumlah) {
                $insTop->execute([':i' => $idItem, ':t' => $idTop, ':j' => $jumlah]);
            }
        }

        $pdo->prepare('UPDATE orders SET total_harga = :t WHERE id_order = :o')
            ->execute([':t' => $total, ':o' => $idOrder]);

        $pdo->commit();
        $sukses = true;
        $pdo->query("SELECT RELEASE_LOCK('antrian_orders')");
        $punyaKunci = false;
    } catch (PDOException $e) {
        die($e->getMessage());
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($punyaKunci) {
            $pdo->query("SELECT RELEASE_LOCK('antrian_orders')");
            $punyaKunci = false;
        }
        $kode = (int) ($e->errorInfo[1] ?? 0);
        // 1062 pada uq_antrian = dua pelanggan menekan Pesan bersamaan dan dapat nomor yang sama.
        // 1213/1205 = deadlock atau lock timeout. Keduanya aman diulang dari awal.
        $bisaUlang = ($kode === 1062 && str_contains($e->getMessage(), 'uq_antrian'))
                  || in_array($kode, [1213, 1205], true);
        if (!$bisaUlang || $coba === MAKS_COBA) {
            error_log('proses_pesan gagal: ' . $e->getMessage());
            redirect('pesan.php?err=gagal');
        }
        usleep(random_int(20000, 120000));   // jeda acak sebelum mencoba lagi
    }
}

keranjang_simpan([]);
$_SESSION['order_terakhir'] = $idOrder;
redirect('antrian.php?id=' . $idOrder);
