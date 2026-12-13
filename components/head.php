<?php
require_once __DIR__ . '/../config/auth.php';

$pageTitle = $pageTitle ?? 'PMB Universitas Borobudur';
$pageDescription = $pageDescription ?? 'Portal Penerimaan Mahasiswa Baru Universitas Borobudur.';

/*
|--------------------------------------------------------------------------
| Menentukan base path aset
|--------------------------------------------------------------------------
| Agar CSS dan JavaScript tetap bisa dipanggil dari:
| - index.php
| - pages/tentang.php
| - pages/fakultas.php
*/

$scriptDirectory = str_replace(
    '\\',
    '/',
    dirname($_SERVER['SCRIPT_NAME'] ?? '/')
);

$assetBase = preg_match('~/pages$~', $scriptDirectory)
    ? dirname($scriptDirectory)
    : $scriptDirectory;

$assetBase = rtrim($assetBase, '/');
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        <?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?>
    </title>

    <meta name="description" content="<?= htmlspecialchars($pageDescription, ENT_QUOTES, 'UTF-8') ?>">

    <meta name="theme-color" content="#ffffff">

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">

    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">

    <!-- Tailwind CSS CDN -->
    <script>
    tailwind.config = {
        corePlugins: {
            preflight: false
        }
    };
    </script>

    <script src="https://cdn.tailwindcss.com"></script>

    <!-- CSS Utama -->
    <link rel="stylesheet" href="<?= htmlspecialchars($assetBase, ENT_QUOTES, 'UTF-8') ?>/assets/css/style.css?v=2">

</head>

<body>