<?php
$role = current_role();

$sections = [];

if ($role === 'admin') {
    $sections = [
        'Manajemen' => [
            ['nav' => 'dashboard', 'href' => 'dashboard.php', 'label' => 'Dashboard', 'icon' => 'home'],
            ['nav' => 'admin-menu', 'href' => 'admin/menu.php', 'label' => 'Kelola Menu', 'icon' => 'dish'],
            ['nav' => 'admin-stock', 'href' => 'admin/stock.php', 'label' => 'Kelola Stok', 'icon' => 'box'],
            ['nav' => 'admin-report', 'href' => 'admin/report.php', 'label' => 'Laporan Penjualan', 'icon' => 'report'],
            ['nav' => 'admin-users', 'href' => 'admin/users.php', 'label' => 'Kelola Pengguna', 'icon' => 'users'],
        ],
    ];
} elseif ($role === 'kasir') {
    $sections = [
        'Kasir' => [
            ['nav' => 'dashboard', 'href' => 'dashboard.php', 'label' => 'Dashboard', 'icon' => 'home'],
            ['nav' => 'kasir-orders', 'href' => 'kasir/orders.php', 'label' => 'Pesanan Pelanggan', 'icon' => 'receipt'],
            ['nav' => 'kasir-receipts', 'href' => 'kasir/receipts.php', 'label' => 'Cetak Struk', 'icon' => 'clock'],
        ],
    ];
} else {
    $sections = [
        'Pesanan Saya' => [
            ['nav' => 'dashboard', 'href' => 'dashboard.php', 'label' => 'Dashboard', 'icon' => 'home'],
            ['nav' => 'menu', 'href' => 'menu.php', 'label' => 'Daftar Menu', 'icon' => 'menu'],
            ['nav' => 'cart', 'href' => 'cart.php', 'label' => 'Keranjang', 'icon' => 'cart'],
            ['nav' => 'checkout', 'href' => 'checkout.php', 'label' => 'Checkout', 'icon' => 'checkout'],
            ['nav' => 'history', 'href' => 'history.php', 'label' => 'Riwayat Pesanan', 'icon' => 'history'],
            ['nav' => 'rating', 'href' => 'rating.php', 'label' => 'Rating', 'icon' => 'star'],
        ],
    ];
}
?>
<aside class="sidebar" id="sidebar">
    <nav class="sidebar-nav">
        <?php foreach ($sections as $sectionLabel => $navItems): ?>
            <span class="nav-label"><?= e($sectionLabel) ?></span>
            <?php foreach ($navItems as $navItem): ?>
                <a class="nav-link <?= $activeNav === $navItem['nav'] ? 'active' : '' ?>" href="<?= url($navItem['href']) ?>">
                    <?= nav_icon($navItem['icon']) ?>
                    <span><?= e($navItem['label']) ?></span>
                    <?php if ($navItem['nav'] === 'cart' && cart_count() > 0): ?>
                        <span class="nav-badge"><?= cart_count() ?></span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        <?php endforeach; ?>
    </nav>

    <div class="sidebar-foot">
        <span class="sidebar-foot-label">Jam Operasional</span>
        <strong>Setiap hari, 10.00 - 22.00</strong>
        <p>Meja favoritmu menanti. Nikmati steak terbaik hari ini.</p>
    </div>
</aside>
<div class="sidebar-backdrop" data-sidebar-close></div>
