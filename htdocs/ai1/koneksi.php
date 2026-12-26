<?php
// Koneksi database (PDO). Dipakai oleh semua halaman lewat helpers.php.
//
// Pengaturan bawaan cocok untuk XAMPP (user root, password kosong).
// Kalau beda, salin koneksi.local.example.php menjadi koneksi.local.php
// lalu ubah isinya. File koneksi.local.php TIDAK ikut ke GitHub.

$cfg = [
    'host' => 'localhost',
    'port' => 3306,
    'user' => 'root',
    'pass' => 'avicenna1!',
    'db'   => 'basdatuas',
];

if (is_file(__DIR__ . '/koneksi.local.php')) {
    $cfg = array_merge($cfg, require __DIR__ . '/koneksi.local.php');
}

try {
    $pdo = new PDO(
        "mysql:host={$cfg['host']};port={$cfg['port']};dbname={$cfg['db']};charset=utf8mb4",
        $cfg['user'],
        $cfg['pass'],
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    http_response_code(500);
    exit('Koneksi database gagal: ' . htmlspecialchars($e->getMessage())
       . '<br>Cek: MySQL di XAMPP sudah Start, database "' . htmlspecialchars($cfg['db'])
       . '" sudah di-import, dan user/password di koneksi.local.php benar.');
}
