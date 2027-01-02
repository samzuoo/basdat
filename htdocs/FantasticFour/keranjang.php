<?php
declare(strict_types=1);
require __DIR__ . '/helpers.php';

// Endpoint JSON untuk keranjang (disimpan di session). Dipanggil dari assets/pesan.js.
header('Content-Type: application/json; charset=utf-8');

function kirim(array $data, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

if (!pelanggan_login()) {
    kirim(['ok' => false, 'error' => 'Silakan masuk dulu.'], 401);
}

$m = master($pdo);
$in = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
        kirim(['ok' => false, 'error' => 'Sesi habis. Muat ulang halaman.'], 403);
    }
    $in = json_decode((string) file_get_contents('php://input'), true);
    if (!is_array($in)) {
        kirim(['ok' => false, 'error' => 'Permintaan tidak valid.'], 400);
    }
}

$k = keranjang();
$aksi = $in['aksi'] ?? 'daftar';

if ($aksi === 'tambah') {
    $item = normalisasi_item($m, is_array($in['item'] ?? null) ? $in['item'] : []);
    if ($item === null) {
        kirim(['ok' => false, 'error' => 'Pilihan tidak valid. Cek produk, rasa, ukuran, dan topping.'], 422);
    }
    // Pilihan identik digabung lewat kolom kuantitas.
    $ketemu = false;
    foreach ($k as $i => $ada) {
        if (sama_pilihan($ada, $item)) {
            $baru = $ada['kuantitas'] + $item['kuantitas'];
            if ($baru > MAKS_CUP_PER_BARIS) {
                kirim(['ok' => false, 'error' => 'Maksimal ' . MAKS_CUP_PER_BARIS . ' cup untuk pilihan yang sama.'], 422);
            }
            $k[$i]['kuantitas'] = $baru;
            $ketemu = true;
            break;
        }
    }
    if (!$ketemu) {
        if (count($k) >= MAKS_BARIS_KERANJANG) {
            kirim(['ok' => false, 'error' => 'Keranjang penuh. Pesan dulu yang ada, lalu tambah lagi.'], 422);
        }
        $k[] = $item;
    }
    keranjang_simpan($k);
} elseif ($aksi === 'hapus') {
    $idx = (int) ($in['index'] ?? -1);
    if (isset($k[$idx])) {
        unset($k[$idx]);
        keranjang_simpan($k);
    }
} elseif ($aksi === 'ubah') {
    // Tombol - / + di keranjang: tambah atau kurangi jumlah cup pada satu baris.
    $idx = (int) ($in['index'] ?? -1);
    $d   = (int) ($in['d'] ?? 0);
    if (isset($k[$idx]) && ($d === 1 || $d === -1)) {
        $baru = $k[$idx]['kuantitas'] + $d;
        if ($baru > MAKS_CUP_PER_BARIS) {
            kirim(['ok' => false, 'error' => 'Maksimal ' . MAKS_CUP_PER_BARIS . ' cup untuk pilihan yang sama.'], 422);
        }
        if ($baru >= 1) {
            $k[$idx]['kuantitas'] = $baru;
            keranjang_simpan($k);
        }
    }
} elseif ($aksi === 'kosongkan') {
    keranjang_simpan([]);
} elseif ($aksi !== 'daftar') {
    kirim(['ok' => false, 'error' => 'Aksi tidak dikenal.'], 400);
}

$k = keranjang();
kirim([
    'ok'    => true,
    'items' => keranjang_untuk_tampil($m, $k),
    'total' => total_keranjang($m, $k),
    'cup'   => array_sum(array_column($k, 'kuantitas')),   // jumlah semua cup
]);
