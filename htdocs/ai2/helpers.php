<?php
declare(strict_types=1);

// Fungsi bantu yang dipakai semua halaman: session, login, keranjang, hitung harga.

const APP_NAME = 'Fantastic Four';          // ganti nama toko di sini
const MAKS_CUP_PER_BARIS = 20;      // kuantitas maksimal untuk satu pilihan cup
const MAKS_BARIS_KERANJANG = 20;    // jumlah pilihan cup berbeda dalam satu pesanan
const MAKS_JUMLAH_TOPPING = 10;     // jumlah satu jenis topping per cup

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

require_once __DIR__ . '/koneksi.php';   // menyediakan $pdo

function e($s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// Panjang dan potong teks UTF-8 tanpa bergantung pada ekstensi mbstring.
function panjang_teks(string $s): int
{
    return (int) preg_match_all('/./us', $s);
}

function potong_teks(string $s, int $maks): string
{
    return preg_match('/^.{0,' . $maks . '}/us', $s, $m) ? $m[0] : '';
}

function rupiah(int $n): string
{
    return 'Rp' . number_format($n, 0, ',', '.');
}

// Alamat foto di folder assets/. Contoh: foto('rasa', 'Red Velvet') -> assets/rasa/red_velvet.jpg
function foto(string $folder, string $nama): string
{
    return 'assets/' . $folder . '/' . str_replace(' ', '_', strtolower($nama)) . '.jpg';
}

function redirect(string $to): void
{
    header('Location: ' . $to);
    exit;
}

// ---------------------------------------------------------------- CSRF
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_valid(?string $t): bool
{
    return is_string($t) && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $t);
}

// ---------------------------------------------------------------- Login
function pelanggan_login(): ?array
{
    return $_SESSION['pelanggan'] ?? null;   // ['id' => int, 'nama' => string, 'hp' => string]
}

function wajib_login(): array
{
    $p = pelanggan_login();
    if (!$p) {
        redirect('login.php');
    }
    return $p;
}

// Rapikan nomor HP supaya "0812-3456", "+62 812 3456" dan "62812 3456" dianggap sama.
function normalisasi_hp(string $hp): ?string
{
    $hp = preg_replace('/[\s\-().]/', '', $hp) ?? '';
    if (preg_match('/^\+?62(\d+)$/', $hp, $m)) {
        $hp = '0' . $m[1];
    }
    return preg_match('/^0\d{8,13}$/', $hp) ? $hp : null;
}

// ---------------------------------------------------------------- Data master
function master(PDO $pdo): array
{
    $m = ['produk' => [], 'ukuran' => [], 'rasa' => [], 'topping' => []];
    foreach ($pdo->query('SELECT id_produk AS id, nama_produk AS nama, harga_dasar AS harga FROM produk ORDER BY id_produk') as $r) {
        $m['produk'][(int) $r['id']] = ['id' => (int) $r['id'], 'nama' => $r['nama'], 'harga' => (int) $r['harga']];
    }
    foreach ($pdo->query('SELECT id_ukuran AS id, nama_ukuran AS nama, volume_ml, tambahan_harga AS harga FROM ukuran ORDER BY tambahan_harga, id_ukuran') as $r) {
        $m['ukuran'][(int) $r['id']] = ['id' => (int) $r['id'], 'nama' => $r['nama'], 'volume' => (int) $r['volume_ml'], 'harga' => (int) $r['harga']];
    }
    foreach ($pdo->query('SELECT id_rasa AS id, nama_rasa AS nama FROM rasa ORDER BY nama_rasa') as $r) {
        $m['rasa'][(int) $r['id']] = ['id' => (int) $r['id'], 'nama' => $r['nama']];
    }
    foreach ($pdo->query('SELECT id_topping AS id, nama_topping AS nama, harga FROM topping ORDER BY nama_topping') as $r) {
        $m['topping'][(int) $r['id']] = ['id' => (int) $r['id'], 'nama' => $r['nama'], 'harga' => (int) $r['harga']];
    }
    return $m;
}

// ---------------------------------------------------------------- Keranjang (session)
// Satu elemen = satu pilihan cup:
// ['produk' => id, 'ukuran' => id, 'rasa' => id, 'kuantitas' => n, 'topping' => [id_topping => jumlah]]
function keranjang(): array
{
    return $_SESSION['keranjang'] ?? [];
}

function keranjang_simpan(array $k): void
{
    $_SESSION['keranjang'] = array_values($k);
}

// Validasi isian dari browser terhadap data master. Mengembalikan null kalau tidak valid.
function normalisasi_item(array $m, array $raw): ?array
{
    $produk = (int) ($raw['produk'] ?? 0);
    $ukuran = (int) ($raw['ukuran'] ?? 0);
    $rasa   = (int) ($raw['rasa'] ?? 0);
    $qty    = (int) ($raw['kuantitas'] ?? 1);

    if (!isset($m['produk'][$produk], $m['ukuran'][$ukuran], $m['rasa'][$rasa])) {
        return null;
    }
    if ($qty < 1 || $qty > MAKS_CUP_PER_BARIS) {
        return null;
    }

    $topping = [];
    $rawTop  = $raw['topping'] ?? [];
    if (is_array($rawTop)) {
        foreach ($rawTop as $idTop => $jumlah) {
            $idTop  = (int) $idTop;
            $jumlah = (int) $jumlah;
            if ($jumlah <= 0) {
                continue;
            }
            if (!isset($m['topping'][$idTop]) || $jumlah > MAKS_JUMLAH_TOPPING) {
                return null;
            }
            $topping[$idTop] = $jumlah;
        }
    }
    ksort($topping);

    return ['produk' => $produk, 'ukuran' => $ukuran, 'rasa' => $rasa, 'kuantitas' => $qty, 'topping' => $topping];
}

// Subtotal satu baris: (harga produk + tambahan ukuran + SUM(harga topping x jumlah)) x kuantitas
function subtotal_item(array $m, array $it): int
{
    $per = $m['produk'][$it['produk']]['harga'] + $m['ukuran'][$it['ukuran']]['harga'];
    foreach ($it['topping'] as $idTop => $jumlah) {
        $per += $m['topping'][$idTop]['harga'] * $jumlah;
    }
    return $per * $it['kuantitas'];
}

function total_keranjang(array $m, array $k): int
{
    $t = 0;
    foreach ($k as $it) {
        $t += subtotal_item($m, $it);
    }
    return $t;
}

// Apakah dua pilihan cup sama persis (produk, ukuran, rasa, dan topping)?
// Kalau sama, keranjang cukup menambah kuantitasnya.
function sama_pilihan(array $a, array $b): bool
{
    return $a['produk'] === $b['produk'] && $a['ukuran'] === $b['ukuran']
        && $a['rasa'] === $b['rasa'] && $a['topping'] === $b['topping'];
}

// Bentuk yang dikirim ke browser (sudah berisi nama dan subtotal).
function keranjang_untuk_tampil(array $m, array $k): array
{
    $out = [];
    foreach ($k as $i => $it) {
        $top = [];
        foreach ($it['topping'] as $idTop => $jumlah) {
            $top[] = ['nama' => $m['topping'][$idTop]['nama'], 'jumlah' => $jumlah];
        }
        $out[] = [
            'index'     => $i,
            'produk'    => $m['produk'][$it['produk']]['nama'],
            'ukuran'    => $m['ukuran'][$it['ukuran']]['nama'],
            'rasa'      => $m['rasa'][$it['rasa']]['nama'],
            'topping'   => $top,
            'kuantitas' => $it['kuantitas'],
            'subtotal'  => subtotal_item($m, $it),
        ];
    }
    return $out;
}
