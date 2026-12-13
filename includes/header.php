<?php
declare(strict_types=1);

$pageTitle       = $pageTitle ?? APP_NAME;
$pageDescription = $pageDescription ?? 'Portal Resmi Penerimaan Mahasiswa Baru (PMB) Universitas Borobudur.';
$extraCss        = $extraCss ?? [];
?>
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <meta name="description" content="<?= e($pageDescription) ?>">

    <!-- Google Fonts: Poppins (Sans-Serif Utama) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- Font Awesome 6 CDN -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer">

    <!-- Tailwind CSS v4.0 Browser CDN -->
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>

    <!-- Base Custom CSS Native -->
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">

    <?php foreach ($extraCss as $cssFile): ?>
        <link rel="stylesheet" href="<?= e(url($cssFile)) ?>">
    <?php endforeach; ?>
</head>
<body class="bg-[#F8FAFC] text-[#1E293B] antialiased selection:bg-[#1E3A8A] selection:text-white flex flex-col min-h-screen">