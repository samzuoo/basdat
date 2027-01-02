<?php
// Kepala halaman. Set $judul sebelum include.
$judul = $judul ?? APP_NAME;
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($judul) ?> | <?= e(APP_NAME) ?></title>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700;900&family=Poppins:wght@300;400;500;600;700&family=Dancing+Script:wght@700&display=swap" rel="stylesheet">
  <!-- Urutan CSS ini sengaja dipertahankan supaya tampilan tidak berubah. -->
  <link href="sarab/css/style.css" rel="stylesheet">
  <link href="assets/eskrim.css?v=3" rel="stylesheet">
  <link href="sarab/css/bootstrap.min.css" rel="stylesheet">
  <link href="sarab/css/all.min.css" rel="stylesheet">
  <link href="tema.css?v=4" rel="stylesheet">
</head>
<body class="<?= e($bodyClass ?? '') ?>">
