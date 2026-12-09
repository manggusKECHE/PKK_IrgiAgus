<?php
require_once __DIR__ . '/../includes/config.php';
require_role(['admin']);

$pageTitle = 'Laporan Penjualan';
$activeNav = 'admin-report';

$totalOrders = (int) $pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();
$paidOrders = (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE status <> 'Dibatalkan'")->fetchColumn();
$totalSales = (int) $pdo->query("SELECT COALESCE(SUM(total), 0) FROM orders WHERE status <> 'Dibatalkan'")->fetchColumn();
$totalItems = (int) $pdo->query(
    "SELECT COALESCE(SUM(oi.qty), 0)
     FROM order_items oi
     JOIN orders o ON o.id = oi.order_id
     WHERE o.status <> 'Dibatalkan'"
)->fetchColumn();
$averageOrder = $paidOrders > 0 ? (int) round($totalSales / $paidOrders) : 0;

$orders = $pdo->query(
    "SELECT o.*, COALESCE((SELECT SUM(oi.qty) FROM order_items oi WHERE oi.order_id = o.id), 0) AS item_count
     FROM orders o
     ORDER BY o.created_at DESC, o.id DESC"
)->fetchAll();

$topMenus = $pdo->query(
    "SELECT oi.menu_name, SUM(oi.qty) AS sold, SUM(oi.subtotal) AS revenue
     FROM order_items oi
     JOIN orders o ON o.id = oi.order_id
     WHERE o.status <> 'Dibatalkan'
     GROUP BY oi.menu_name
     ORDER BY sold DESC, revenue DESC
     LIMIT 5"
)->fetchAll();

$statusRows = $pdo->query('SELECT status, COUNT(*) AS total FROM orders GROUP BY status')->fetchAll();
$statusCounts = ['Menunggu' => 0, 'Diproses' => 0, 'Selesai' => 0, 'Dibatalkan' => 0];

foreach ($statusRows as $row) {
    $statusCounts[$row['status']] = (int) $row['total'];
}

$stats = [
    ['label' => 'Total Pesanan', 'value' => (string) $totalOrders, 'icon' => 'receipt', 'tone' => 'red'],
    ['label' => 'Produk Terjual', 'value' => (string) $totalItems, 'icon' => 'box', 'tone' => 'yellow'],
    ['label' => 'Total Penjualan', 'value' => rupiah($totalSales), 'icon' => 'wallet', 'tone' => 'green'],
    ['label' => 'Rata-rata Transaksi', 'value' => rupiah($averageOrder), 'icon' => 'report', 'tone' => 'dark'],
];

require __DIR__ . '/../includes/header.php';
?>

<div class="page-head">
    <div>
        <span class="eyebrow">Performa bisnis</span>
        <h1>Laporan penjualan</h1>
        <p>Ringkasan transaksi, produk terlaris, dan status pesanan.</p>
    </div>
    <a class="btn btn-outline" href="<?= url('dashboard.php') ?>">Kembali ke dashboard</a>
</div>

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

<div class="content-grid">
    <section class="panel">
        <div class="panel-head">
            <div>
                <span class="eyebrow">Transaksi</span>
                <h2>Daftar penjualan</h2>
            </div>
            <span class="panel-count"><?= count($orders) ?> pesanan</span>
        </div>

        <?php if ($orders === []): ?>
            <div class="empty-state compact">
                <span class="empty-icon"><?= nav_icon('report') ?></span>
                <h3>Belum ada transaksi</h3>
                <p>Laporan akan muncul setelah pelanggan membuat pesanan.</p>
            </div>
        <?php else: ?>
            <div class="table-scroll">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Pesanan</th>
                            <th>Pelanggan</th>
                            <th>Item</th>
                            <th>Total</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $order): ?>
                            <tr>
                                <td>
                                    <strong><?= e($order['order_code']) ?></strong>
                                    <span class="cell-sub"><?= tanggal_indo($order['created_at']) ?></span>
                                </td>
                                <td><?= e($order['customer_name']) ?></td>
                                <td><?= (int) $order['item_count'] ?></td>
                                <td class="cell-price"><?= rupiah((int) $order['total']) ?></td>
                                <td><?= status_badge($order['status']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <div class="panel-stack">
        <section class="panel">
            <div class="panel-head">
                <div>
                    <span class="eyebrow">Favorit</span>
                    <h2>Menu terlaris</h2>
                </div>
            </div>

            <?php if ($topMenus === []): ?>
                <p class="muted">Belum ada data penjualan menu.</p>
            <?php else: ?>
                <div class="rank-list">
                    <?php foreach ($topMenus as $index => $menu): ?>
                        <div class="rank-row">
                            <span class="rank-number"><?= $index + 1 ?></span>
                            <div class="rank-copy">
                                <strong><?= e($menu['menu_name']) ?></strong>
                                <span><?= (int) $menu['sold'] ?> terjual</span>
                            </div>
                            <strong class="rank-value"><?= rupiah((int) $menu['revenue']) ?></strong>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <section class="panel">
            <div class="panel-head">
                <div>
                    <span class="eyebrow">Operasional</span>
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
        </section>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
