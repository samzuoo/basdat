<?php
// Salin file ini menjadi koneksi.local.php, lalu isi sesuai MySQL di laptop kamu.
// koneksi.local.php sudah ada di .gitignore, jadi password tidak ikut ke GitHub.
return [
    'host' => 'localhost',
    'port' => 3306,
    'user' => 'root',
    'pass' => '',          // isi kalau MySQL kamu pakai password
    'db'   => 'basdatuas',
];
