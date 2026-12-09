<?php
$user = current_user();
$pageTitle = $pageTitle ?? APP_NAME;
$activeNav = $activeNav ?? '';

if ($user === null) {
    redirect('login.php');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> &middot; <?= e(APP_NAME) ?></title>
    <link rel="icon" type="image/png" href="<?= url('assets/img/favicon.png') ?>">
    <link rel="apple-touch-icon" href="<?= url('assets/img/apple-touch-icon.png') ?>">
    <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
</head>
<body>
<header class="topbar">
    <div class="topbar-inner">
        <button type="button" class="menu-toggle" data-sidebar-toggle aria-label="Buka menu">
            <span></span><span></span><span></span>
        </button>

        <a class="brand" href="<?= url('dashboard.php') ?>">
            <span class="brand-mark">
                <img src="<?= url('assets/img/logo-steak-house-agus.png') ?>" alt="Logo Steak House Agus">
            </span>
            <span class="brand-text">STEAK HOUSE <b>AGUS</b></span>
        </a>

        <div class="user-area">
            <div class="user-meta">
                <strong><?= e($user['name']) ?></strong>
                <?= role_badge($user['role']) ?>
            </div>
            <form method="post" action="<?= url('logout.php') ?>">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-outline btn-sm">Logout</button>
            </form>
        </div>
    </div>
</header>

<div class="layout">
    <?php require __DIR__ . '/sidebar.php'; ?>

    <main class="main-content">
        <?php foreach (flashes() as $flash): ?>
            <div class="flash flash-<?= e($flash['type']) ?>">
                <span><?= e($flash['message']) ?></span>
                <button type="button" class="flash-close" data-flash-close aria-label="Tutup">&times;</button>
            </div>
        <?php endforeach; ?>
