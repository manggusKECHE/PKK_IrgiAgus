<?php
require_once __DIR__ . '/includes/config.php';
require_login();

$user = current_user();
$role = $user['role'];
$pageTitle = 'Dashboard';
$activeNav = 'dashboard';
$isStaff = in_array($role, ['admin', 'kasir'], true);

$menuCount = (int) $pdo->query('SELECT COUNT(*) FROM menus')->fetchColumn();
$stockTotal = (int) $pdo->query('SELECT COALESCE(SUM(stock), 0) FROM menus')->fetchColumn();
$statusCounts = ['Menunggu' => 0, 'Diproses' => 0, 'Selesai' => 0, 'Dibatalkan' => 0];

if ($isStaff) {
    $orderCount = (int) $pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();
    $activeOrderCount = (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE status IN ('Menunggu', 'Diproses')")->fetchColumn();
    $salesTotal = (int) $pdo->query("SELECT COALESCE(SUM(total), 0) FROM orders WHERE status <> 'Dibatalkan'")->fetchColumn();

    $recentOrders = $pdo->query(
        "SELECT o.*, COALESCE((SELECT SUM(oi.qty) FROM order_items oi WHERE oi.order_id = o.id), 0) AS item_count
         FROM orders o
         ORDER BY o.created_at DESC, o.id DESC
         LIMIT 5"
    )->fetchAll();

    $statusRows = $pdo->query('SELECT status, COUNT(*) AS total FROM orders GROUP BY status')->fetchAll();

    foreach ($statusRows as $row) {
        $statusCounts[$row['status']] = (int) $row['total'];
    }

    $lowStockMenus = $pdo->query('SELECT * FROM menus WHERE stock <= 5 ORDER BY stock ASC, name ASC LIMIT 5')->fetchAll();

    $stats = [
        ['label' => 'Menu Tersedia', 'value' => (string) $menuCount, 'icon' => 'menu', 'tone' => 'red'],
        ['label' => 'Total Pesanan', 'value' => (string) $orderCount, 'icon' => 'receipt', 'tone' => 'dark'],
        ['label' => 'Stok Tersedia', 'value' => (string) $stockTotal, 'icon' => 'box', 'tone' => 'yellow'],
        ['label' => 'Penjualan', 'value' => rupiah($salesTotal), 'icon' => 'wallet', 'tone' => 'green'],
    ];

    $primaryAction = $role === 'kasir' ? 'kasir/orders.php' : 'admin/menu.php';
    $primaryLabel = $role === 'kasir' ? 'Lihat Pesanan' : 'Kelola Menu';
    $secondaryAction = $role === 'kasir' ? 'kasir/receipts.php' : 'admin/report.php';
    $secondaryLabel = $role === 'kasir' ? 'Cetak Struk' : 'Laporan Penjualan';
    $heroCopy = $role === 'kasir'
        ? 'Semua pesanan pelanggan ada di satu tempat. Konfirmasi pembayaran, perbarui status, dan cetak struk dengan cepat.'
        : 'Pantau performa restoran, kelola menu dan stok, serta lihat laporan penjualan secara real-time.';

    $ownOrderCount = 0;
    $ownSpending = 0;
    $featuredMenus = [];
} else {
    $ownOrderCount = (int) $pdo->query('SELECT COUNT(*) FROM orders WHERE user_id = ' . (int) $user['id'])->fetchColumn();

    $activeStatement = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE user_id = ? AND status IN ('Menunggu', 'Diproses')");
    $activeStatement->execute([$user['id']]);
    $activeOrderCount = (int) $activeStatement->fetchColumn();

    $spendingStatement = $pdo->prepare("SELECT COALESCE(SUM(total), 0) FROM orders WHERE user_id = ? AND status <> 'Dibatalkan'");
    $spendingStatement->execute([$user['id']]);
    $ownSpending = (int) $spendingStatement->fetchColumn();

    $recentStatement = $pdo->prepare(
        "SELECT o.*, COALESCE((SELECT SUM(oi.qty) FROM order_items oi WHERE oi.order_id = o.id), 0) AS item_count
         FROM orders o
         WHERE o.user_id = ?
         ORDER BY o.created_at DESC, o.id DESC
         LIMIT 4"
    );
    $recentStatement->execute([$user['id']]);
    $recentOrders = $recentStatement->fetchAll();

    $featuredMenus = $pdo->query('SELECT * FROM menus ORDER BY stock DESC, id ASC LIMIT 3')->fetchAll();

    $stats = [
        ['label' => 'Menu Tersedia', 'value' => (string) $menuCount, 'icon' => 'menu', 'tone' => 'red'],
        ['label' => 'Pesanan Saya', 'value' => (string) $ownOrderCount, 'icon' => 'receipt', 'tone' => 'dark'],
        ['label' => 'Pesanan Aktif', 'value' => (string) $activeOrderCount, 'icon' => 'clock', 'tone' => 'yellow'],
        ['label' => 'Total Belanja', 'value' => rupiah($ownSpending), 'icon' => 'wallet', 'tone' => 'green'],
    ];

    $primaryAction = 'menu.php';
    $primaryLabel = 'Pesan Sekarang';
    $secondaryAction = 'history.php';
    $secondaryLabel = 'Riwayat Pesanan';
    $heroCopy = 'Steak pilihan siap menemani harimu. Pilih menu, atur kematangan, dan lanjutkan pembayaran dalam beberapa langkah.';
    $lowStockMenus = [];
}

$firstName = explode(' ', trim($user['name']))[0];
$pageTitle = 'Dashboard';

require __DIR__ . '/includes/header.php';
?>

<section class="hero">
    <img class="hero-image" src="<?= url('assets/img/logo-steak-house-agus.png') ?>" alt="Logo Steak House Agus">
    <div class="hero-overlay"></div>
    <div class="hero-content">
        <span class="eyebrow eyebrow-light">Steak House Agus</span>
        <h1>Halo, <?= e($firstName) ?>.</h1>
        <p><?= e($heroCopy) ?></p>
        <div class="hero-actions">
            <a class="btn btn-yellow" href="<?= url($primaryAction) ?>"><?= e($primaryLabel) ?></a>
            <a class="btn btn-glass" href="<?= url($secondaryAction) ?>"><?= e($secondaryLabel) ?></a>
        </div>
        <span class="hero-note"><i></i> Dapur buka sampai 22.00</span>
    </div>
</section>

<section class="stats-grid">
    <?php foreach ($stats as $stat): ?>
        <article class="stat-card">
            <span class="stat-icon tone-<?= e($stat['tone']) ?>"><?= nav_icon($stat['icon']) ?></span>
            <div class="stat-copy">
                <span><?= e($stat['label']) ?></span>
                <strong><?= e($stat['value']) ?></strong>
            </div>
        </article>
    <?php endforeach; ?>
</section>

<?php if (!$isStaff): ?>
    <div class="content-grid">
        <section class="panel">
            <div class="panel-head">
                <div>
                    <span class="eyebrow">Rekomendasi</span>
                    <h2>Menu pilihan hari ini</h2>
                </div>
                <a class="text-link" href="<?= url('menu.php') ?>">Lihat semua</a>
            </div>

            <div class="mini-menu-grid">
                <?php foreach ($featuredMenus as $menu): ?>
                    <article class="mini-menu">
                        <div class="mini-menu-image">
                            <img src="<?= e(image_url($menu['image'])) ?>" alt="<?= e($menu['name']) ?>">
                            <span class="mini-price"><?= rupiah((int) $menu['price']) ?></span>
                        </div>
                        <div class="mini-menu-body">
                            <h3><?= e($menu['name']) ?></h3>
                            <p><?= (int) $menu['stock'] > 0 ? 'Stok tersedia ' . (int) $menu['stock'] . ' porsi' : 'Stok habis' ?></p>
                            <a class="btn btn-soft btn-sm" href="<?= url('menu.php') ?>">Pilih menu</a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="panel">
            <div class="panel-head">
                <div>
                    <span class="eyebrow">Aktivitas</span>
                    <h2>Pesanan terakhir</h2>
                </div>
                <a class="text-link" href="<?= url('history.php') ?>">Riwayat</a>
            </div>

            <?php if ($recentOrders === []): ?>
                <div class="empty-state compact">
                    <span class="empty-icon"><?= nav_icon('receipt') ?></span>
                    <h3>Belum ada pesanan</h3>
                    <p>Mulai pesanan pertamamu dari daftar menu.</p>
                    <a class="btn btn-primary btn-sm" href="<?= url('menu.php') ?>">Pilih menu</a>
                </div>
            <?php else: ?>
                <div class="activity-list">
                    <?php foreach ($recentOrders as $order): ?>
                        <a class="activity-item" href="<?= url('history.php') ?>">
                            <div>
                                <strong><?= e($order['order_code']) ?></strong>
                                <span><?= tanggal_indo($order['created_at']) ?> &middot; <?= (int) $order['item_count'] ?> item</span>
                            </div>
                            <div class="activity-right">
                                <?= status_badge($order['status']) ?>
                                <strong><?= rupiah((int) $order['total']) ?></strong>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>

    <section class="promo-strip">
        <div>
            <span class="eyebrow">Paket lengkap</span>
            <h2>Steak, kentang, sayur, dan saus dalam satu piring.</h2>
            <p>Setiap porsi disiapkan dengan daging pilihan dan pelengkap segar agar pengalaman makanmu terasa istimewa.</p>
        </div>
        <a class="btn btn-primary" href="<?= url('menu.php') ?>">Pesan sekarang</a>
    </section>
<?php else: ?>
    <div class="content-grid">
        <section class="panel">
            <div class="panel-head">
                <div>
                    <span class="eyebrow">Operasional</span>
                    <h2>Pesanan terbaru</h2>
                </div>
                <a class="text-link" href="<?= url($role === 'admin' ? 'admin/report.php' : 'kasir/orders.php') ?>">Lihat semua</a>
            </div>

            <?php if ($recentOrders === []): ?>
                <div class="empty-state compact">
                    <span class="empty-icon"><?= nav_icon('receipt') ?></span>
                    <h3>Belum ada pesanan</h3>
                    <p>Pesanan pelanggan akan muncul di sini.</p>
                </div>
            <?php else: ?>
                <div class="table-scroll">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Pesanan</th>
                                <th>Pelanggan</th>
                                <th>Total</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentOrders as $order): ?>
                                <tr>
                                    <td>
                                        <strong><?= e($order['order_code']) ?></strong>
                                        <span class="cell-sub"><?= tanggal_indo($order['created_at']) ?></span>
                                    </td>
                                    <td><?= e($order['customer_name']) ?></td>
                                    <td class="cell-price"><?= rupiah((int) $order['total']) ?></td>
                                    <td><?= status_badge($order['status']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

        <section class="panel">
            <div class="panel-head">
                <div>
                    <span class="eyebrow">Ringkasan</span>
                    <h2>Status pesanan</h2>
                </div>
            </div>

            <div class="status-summary">
                <?php foreach ($statusCounts as $status => $count): ?>
                    <div class="status-row">
                        <?= status_badge($status) ?>
                        <strong><?= $count ?></strong>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="notice-card">
                <span class="notice-icon"><?= nav_icon('clock') ?></span>
                <div>
                    <strong><?= $activeOrderCount ?> pesanan aktif</strong>
                    <p><?= $activeOrderCount > 0 ? 'Pesanan menunggu tindakan kasir.' : 'Tidak ada pesanan yang menunggu.' ?></p>
                </div>
            </div>

            <?php if ($role === 'admin' && $lowStockMenus !== []): ?>
                <div class="low-stock">
                    <span class="eyebrow">Perlu restock</span>
                    <?php foreach ($lowStockMenus as $menu): ?>
                        <div class="low-stock-row">
                            <span><?= e($menu['name']) ?></span>
                            <strong><?= (int) $menu['stock'] ?> porsi</strong>
                        </div>
                    <?php endforeach; ?>
                    <a class="text-link" href="<?= url('admin/stock.php') ?>">Kelola stok</a>
                </div>
            <?php endif; ?>
        </section>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
