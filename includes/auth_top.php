<?php
$authTitle = $authTitle ?? 'Masuk';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($authTitle) ?> &middot; <?= e(APP_NAME) ?></title>
    <link rel="icon" type="image/png" href="<?= url('assets/img/favicon.png') ?>">
    <link rel="apple-touch-icon" href="<?= url('assets/img/apple-touch-icon.png') ?>">
    <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
</head>
<body class="auth-body">
<main class="auth-page">
    <section class="auth-visual">
        <img class="auth-visual-image" src="<?= url('assets/img/wagyu-steak.avif') ?>" alt="Wagyu steak panggang">
        <div class="auth-visual-overlay"></div>
        <div class="auth-visual-content">
            <a class="auth-brand" href="<?= url('login.php') ?>">
                <span class="brand-mark">
                    <img src="<?= url('assets/img/logo-steak-house-agus.png') ?>" alt="Logo Steak House Agus">
                </span>
                <span>STEAK HOUSE <b>AGUS</b></span>
            </a>

            <div class="auth-copy">
                <span class="eyebrow eyebrow-light">Premium Grilled Steak</span>
                <h1>Steak terbaik untuk momen yang berarti.</h1>
                <p>Daging pilihan, dipanggang dengan pas, disajikan hangat bersama kentang renyah dan saus signature.</p>
                <div class="auth-chips">
                    <span>Halal</span>
                    <span>Fresh Daily</span>
                    <span>Dine In &amp; Take Away</span>
                </div>
            </div>

            <div class="auth-visual-foot">
                <span>Buka setiap hari</span>
                <strong>10.00 - 22.00</strong>
            </div>
        </div>
    </section>

    <section class="auth-panel">
        <div class="auth-card">
            <?php foreach (flashes() as $flash): ?>
                <div class="flash flash-<?= e($flash['type']) ?>">
                    <span><?= e($flash['message']) ?></span>
                </div>
            <?php endforeach; ?>
