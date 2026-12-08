<?php
/** Bagian <head> yang sama untuk semua layout. */
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf" content="<?= e(Auth::tokenCsrf()) ?>">
  <meta name="base-url" content="<?= e(rtrim(url('/'), '/')) ?>">
  <meta name="theme-color" content="#FAF7F6">
  <title><?= e($judul) ?> · Relova</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="<?= e(config('font_url')) ?>">
  <link rel="stylesheet" href="<?= e(aset('/assets/css/relova.css')) ?>">
  <?php foreach (($gaya ?? []) as $berkasGaya): /* CSS tambahan khusus halaman, mis. priloved */ ?><link rel="stylesheet" href="<?= e(aset('/assets/css/' . $berkasGaya . '.css')) ?>"><?php endforeach; ?>
</head>
