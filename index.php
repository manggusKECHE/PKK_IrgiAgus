<?php
require_once __DIR__ . '/includes/config.php';

$user = current_user();
$isCustomer = $user !== null && $user['role'] === 'pelanggan';
$orderUrl = $user === null ? url('login.php') : ($isCustomer ? url('menu.php') : url('dashboard.php'));
$accountUrl = $user === null ? url('login.php') : url('dashboard.php');
$accountLabel = $user === null ? 'Masuk' : 'Dashboard';
$orderLabel = $user === null ? 'Masuk & Pesan' : 'Pesan Sekarang';
$menuCount = (int) $pdo->query('SELECT COUNT(*) FROM menus')->fetchColumn();
$featuredMenus = $pdo->query('SELECT * FROM menus ORDER BY id ASC LIMIT 3')->fetchAll();
$ratingData = $pdo->query('SELECT COUNT(*) AS total, AVG(rating) AS average FROM orders WHERE rating IS NOT NULL')->fetch();
$ratingCount = (int) ($ratingData['total'] ?? 0);
$ratingAverage = (float) ($ratingData['average'] ?? 0);
$latestReview = $pdo->query(
    "SELECT customer_name, rating, rating_note, created_at
     FROM orders
     WHERE rating IS NOT NULL AND rating_note IS NOT NULL AND rating_note <> ''
     ORDER BY created_at DESC, id DESC
     LIMIT 1"
)->fetch();
$pageTitle = 'Steak Premium';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Steak House Agus menyajikan steak premium yang dipanggang sempurna, dengan suasana hangat dan pelayanan terbaik.">
    <title><?= e($pageTitle) ?> &middot; <?= e(APP_NAME) ?></title>
    <link rel="icon" type="image/png" href="<?= url('assets/img/favicon.png') ?>">
    <link rel="apple-touch-icon" href="<?= url('assets/img/apple-touch-icon.png') ?>">
    <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
    <link rel="stylesheet" href="<?= url('assets/css/landing.css') ?>">
</head>
<body class="landing-body">
<header class="landing-header" data-landing-header>
    <div class="landing-nav-shell">
        <a class="landing-brand" href="<?= url('index.php') ?>">
            <span class="landing-brand-mark">
                <img src="<?= url('assets/img/logo-steak-house-agus.png') ?>" alt="Logo Steak House Agus">
            </span>
            <span>STEAK HOUSE <b>AGUS</b></span>
        </a>

        <nav class="landing-links" id="landingNav" aria-label="Navigasi beranda">
            <a href="#menu">Menu</a>
            <a href="#tentang">Tentang</a>
            <a href="#cara-pesan">Cara Pesan</a>
            <a href="#kontak">Kontak</a>
            <div class="landing-mobile-auth">
                <?php if ($user === null): ?>
                    <a class="btn btn-outline btn-sm" href="<?= url('login.php') ?>">Masuk</a>
                    <a class="btn btn-primary btn-sm" href="<?= url('register.php') ?>">Daftar</a>
                <?php else: ?>
                    <a class="btn btn-primary btn-sm" href="<?= url('dashboard.php') ?>">Buka Dashboard</a>
                <?php endif; ?>
            </div>
        </nav>

        <div class="landing-nav-actions">
            <?php if ($user === null): ?>
                <a class="landing-login" href="<?= url('login.php') ?>">Masuk</a>
                <a class="btn btn-primary btn-sm landing-register" href="<?= url('register.php') ?>">Daftar</a>
            <?php else: ?>
                <a class="btn btn-primary btn-sm landing-register" href="<?= url('dashboard.php') ?>">Dashboard</a>
            <?php endif; ?>
            <button type="button" class="landing-toggle" data-landing-toggle aria-controls="landingNav" aria-expanded="false" aria-label="Buka navigasi">
                <span></span><span></span><span></span>
            </button>
        </div>
    </div>
</header>

<main>
    <section class="landing-hero">
        <div class="landing-shell landing-hero-grid">
            <div class="landing-hero-copy">
                <span class="eyebrow">Premium grilled steak</span>
                <h1>Panggang sempurna, <em>rasa yang tinggal.</em></h1>
                <p>Potongan daging pilihan, dipanggang dengan api dan bumbu signature. Disajikan hangat bersama kentang, sayur, dan saus yang bikin kamu ingin kembali.</p>
                <div class="landing-hero-actions">
                    <a class="btn btn-primary landing-btn-lg" href="<?= $orderUrl ?>"><?= e($orderLabel) ?></a>
                    <a class="btn btn-outline landing-btn-lg" href="#menu">Lihat menu</a>
                </div>
                <div class="landing-proof">
                    <div>
                        <strong><?= $menuCount ?></strong>
                        <span>menu pilihan</span>
                    </div>
                    <div>
                        <strong><?= $ratingCount > 0 ? number_format($ratingAverage, 1, ',', '.') : 'Baru' ?></strong>
                        <span>rating pelanggan</span>
                    </div>
                    <div>
                        <strong>10.00</strong>
                        <span>buka setiap hari</span>
                    </div>
                </div>
            </div>

            <div class="landing-hero-visual">
                <span class="landing-sun"></span>
                <div class="landing-hero-photo">
                    <img src="<?= url('assets/img/t-bone-steak.jpg') ?>" alt="T-Bone Steak panggang dengan rosemary">
                    <span class="landing-season">Signature</span>
                </div>
                <div class="landing-float-card">
                    <span class="landing-float-icon"><?= nav_icon('star') ?></span>
                    <div>
                        <strong><?= $ratingCount > 0 ? 'Disukai pelanggan' : 'Fresh daily' ?></strong>
                        <span><?= $ratingCount > 0 ? number_format($ratingAverage, 1, ',', '.') . ' dari ' . $ratingCount . ' ulasan' : 'Daging segar setiap hari' ?></span>
                    </div>
                </div>
                <div class="landing-open-badge">
                    <span>Buka</span>
                    <strong>10 - 22</strong>
                </div>
            </div>
        </div>
    </section>

    <section class="landing-marks" aria-label="Keunggulan Steak House Agus">
        <div class="landing-shell landing-marks-grid">
            <div class="landing-mark">
                <span class="landing-mark-icon"><?= nav_icon('star') ?></span>
                <div>
                    <strong>Bahan premium</strong>
                    <span>Daging pilihan untuk rasa terbaik.</span>
                </div>
            </div>
            <div class="landing-mark">
                <span class="landing-mark-icon"><?= nav_icon('dish') ?></span>
                <div>
                    <strong>Dimasak fresh</strong>
                    <span>Dipanggang saat pesanan masuk.</span>
                </div>
            </div>
            <div class="landing-mark">
                <span class="landing-mark-icon"><?= nav_icon('menu') ?></span>
                <div>
                    <strong>Level kematangan</strong>
                    <span>Atur sesuai seleramu.</span>
                </div>
            </div>
            <div class="landing-mark">
                <span class="landing-mark-icon"><?= nav_icon('clock') ?></span>
                <div>
                    <strong>Dine in &amp; take away</strong>
                    <span>Nikmati di tempat atau dibawa pulang.</span>
                </div>
            </div>
        </div>
    </section>

    <section class="landing-section landing-menu-section" id="menu">
        <div class="landing-shell">
            <div class="landing-section-head">
                <div>
                    <span class="eyebrow">Menu pilihan</span>
                    <h2>Yang membuat mereka datang kembali.</h2>
                    <p>Setiap porsi lengkap dengan kentang goreng, sayuran segar, dan saus signature.</p>
                </div>
                <a class="btn btn-outline" href="<?= $orderUrl ?>"><?= $user === null ? 'Masuk untuk pesan' : 'Buka semua menu' ?></a>
            </div>

            <?php if ($featuredMenus === []): ?>
                <div class="landing-empty">
                    <h3>Menu sedang disiapkan.</h3>
                    <p>Silakan kembali lagi sebentar, atau hubungi kami untuk ketersediaan hari ini.</p>
                </div>
            <?php else: ?>
                <div class="landing-menu-grid">
                    <?php foreach ($featuredMenus as $menu): ?>
                        <article class="landing-menu-card">
                            <div class="landing-menu-photo">
                                <img src="<?= e(image_url($menu['image'])) ?>" alt="<?= e($menu['name']) ?>" loading="lazy">
                                <span class="landing-menu-tag"><?= menu_has_steak_options($menu['name']) ? 'Steak' : 'Spesial' ?></span>
                                <?php if ((int) $menu['stock'] <= 0): ?>
                                    <span class="landing-menu-soldout">Stok habis</span>
                                <?php endif; ?>
                            </div>
                            <div class="landing-menu-body">
                                <div class="landing-menu-head">
                                    <h3><?= e($menu['name']) ?></h3>
                                    <strong><?= rupiah((int) $menu['price']) ?></strong>
                                </div>
                                <p><?= (int) $menu['stock'] > 0 ? 'Tersedia ' . (int) $menu['stock'] . ' porsi hari ini' : 'Sedang tidak tersedia' ?></p>
                                <a class="btn btn-primary btn-block" href="<?= $orderUrl ?>"><?= (int) $menu['stock'] > 0 ? 'Pesan menu' : 'Lihat menu' ?></a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <section class="landing-story" id="tentang">
        <div class="landing-shell landing-story-grid">
            <div class="landing-story-visual">
                <img src="<?= url('assets/img/sirloin-steak.jpg') ?>" alt="Sirloin steak dengan pelengkap segar" loading="lazy">
                <div class="landing-story-chip">
                    <strong>Sejak pertama dibuka</strong>
                    <span>Steak, kentang, sayur, dan saus dalam satu piring.</span>
                </div>
            </div>
            <div class="landing-story-copy">
                <span class="eyebrow">Tentang kami</span>
                <h2>Bukan sekadar steak. Ini soal momen.</h2>
                <p>Steak House Agus lahir dari kecintaan pada steak yang dimasak dengan benar. Kami memilih potongan terbaik, memanggilnya dengan api, dan menyajikannya tanpa banyak drama.</p>
                <p>Datang untuk makan malam, rayakan hal kecil, atau bawa pulang favoritmu. Dapur kami siap setiap hari sampai pukul 22.00.</p>
                <div class="landing-story-points">
                    <span><?= nav_icon('star') ?> Bahan pilihan</span>
                    <span><?= nav_icon('clock') ?> Dimasak saat dipesan</span>
                    <span><?= nav_icon('dish') ?> Porsi lengkap</span>
                </div>
                <a class="btn btn-primary" href="<?= $orderUrl ?>">Coba sekarang</a>
            </div>
        </div>
    </section>

    <section class="landing-section landing-steps-section" id="cara-pesan">
        <div class="landing-shell">
            <div class="landing-center-head">
                <span class="eyebrow">Cara pesan</span>
                <h2>Dari menu ke meja, dalam empat langkah.</h2>
                <p>Pesan langsung dari perangkatmu. Lebih cepat, lebih mudah, tanpa antre panjang.</p>
            </div>

            <div class="landing-steps">
                <article class="landing-step">
                    <span class="landing-step-no">01</span>
                    <h3>Pilih menu</h3>
                    <p>Temukan steak favoritmu dan tentukan jumlah porsi.</p>
                </article>
                <article class="landing-step">
                    <span class="landing-step-no">02</span>
                    <h3>Atur selera</h3>
                    <p>Pilih tingkat kematangan, saus, dan catatan khusus.</p>
                </article>
                <article class="landing-step">
                    <span class="landing-step-no">03</span>
                    <h3>Bayar</h3>
                    <p>Gunakan Cash, QRIS, atau Transfer sesuai kenyamananmu.</p>
                </article>
                <article class="landing-step">
                    <span class="landing-step-no">04</span>
                    <h3>Nikmati</h3>
                    <p>Pesanan diproses dan disiapkan hangat untukmu.</p>
                </article>
            </div>
        </div>
    </section>

    <?php if ($latestReview !== false): ?>
        <section class="landing-review">
            <div class="landing-shell landing-review-grid">
                <div class="landing-review-score">
                    <span class="eyebrow eyebrow-light">Kata pelanggan</span>
                    <strong><?= number_format($ratingAverage, 1, ',', '.') ?><small>/5</small></strong>
                    <?= stars_html((int) round($ratingAverage)) ?>
                    <span>Dari <?= $ratingCount ?> ulasan pelanggan</span>
                </div>
                <blockquote class="landing-review-quote">
                    <p>&ldquo;<?= e($latestReview['rating_note']) ?>&rdquo;</p>
                    <footer>
                        <strong><?= e($latestReview['customer_name']) ?></strong>
                        <span><?= tanggal_indo($latestReview['created_at']) ?></span>
                    </footer>
                </blockquote>
            </div>
        </section>
    <?php endif; ?>

    <section class="landing-cta-section" id="kontak">
        <div class="landing-shell landing-cta">
            <div>
                <span class="eyebrow">Meja favoritmu menanti</span>
                <h2>Lapar? Waktunya steak.</h2>
                <p>Buka setiap hari pukul 10.00 sampai 22.00. Dine in atau take away, pilih yang paling pas untukmu.</p>
            </div>
            <div class="landing-cta-actions">
                <a class="btn btn-yellow landing-btn-lg" href="<?= $orderUrl ?>"><?= e($orderLabel) ?></a>
                <?php if ($user === null): ?>
                    <a class="landing-cta-link" href="<?= url('register.php') ?>">Belum punya akun? Daftar gratis</a>
                <?php else: ?>
                    <a class="landing-cta-link" href="<?= $accountUrl ?>">Buka <?= e($accountLabel) ?></a>
                <?php endif; ?>
            </div>
        </div>
    </section>
</main>

<footer class="landing-footer">
    <div class="landing-shell landing-footer-grid">
        <div class="landing-footer-brand">
            <a class="landing-brand" href="<?= url('index.php') ?>">
                <span class="landing-brand-mark">
                    <img src="<?= url('assets/img/logo-steak-house-agus.png') ?>" alt="Logo Steak House Agus">
                </span>
                <span>STEAK HOUSE <b>AGUS</b></span>
            </a>
            <p>Steak yang dipanggang dengan pas, untuk momen yang berarti.</p>
        </div>
        <div>
            <strong>Jelajahi</strong>
            <a href="#menu">Menu</a>
            <a href="#tentang">Tentang</a>
            <a href="#cara-pesan">Cara pesan</a>
        </div>
        <div>
            <strong>Jam buka</strong>
            <span>Setiap hari</span>
            <span>10.00 - 22.00</span>
        </div>
        <div>
            <strong>Akun</strong>
            <?php if ($user === null): ?>
                <a href="<?= url('login.php') ?>">Masuk</a>
                <a href="<?= url('register.php') ?>">Daftar</a>
            <?php else: ?>
                <a href="<?= url('dashboard.php') ?>">Dashboard</a>
                <a href="<?= $orderUrl ?>">Pesan sekarang</a>
            <?php endif; ?>
        </div>
    </div>
    <div class="landing-shell landing-footer-bottom">
        <span>&copy; <?= date('Y') ?> <?= e(APP_NAME) ?>.</span>
        <span>Dine in &amp; take away.</span>
    </div>
</footer>

<script src="<?= url('assets/js/app.js') ?>"></script>
</body>
</html>
