<?php
require_once __DIR__ . '/../includes/config.php';
require_role(['kasir']);

$pageTitle = 'Cetak Struk';
$activeNav = 'kasir-receipts';

$orders = $pdo->query(
    "SELECT o.*, COALESCE((SELECT SUM(oi.qty) FROM order_items oi WHERE oi.order_id = o.id), 0) AS item_count
     FROM orders o
     ORDER BY o.created_at DESC, o.id DESC"
)->fetchAll();

require __DIR__ . '/../includes/header.php';
?>

<div class="page-head">
    <div>
        <span class="eyebrow">Dokumen pesanan</span>
        <h1>Cetak struk</h1>
        <p>Buka dan cetak struk untuk pesanan pelanggan.</p>
    </div>
    <a class="btn btn-outline" href="<?= url('kasir/orders.php') ?>">Pesanan pelanggan</a>
</div>

<section class="panel">
    <?php if ($orders === []): ?>
        <div class="empty-state">
            <span class="empty-icon"><?= nav_icon('receipt') ?></span>
            <h3>Belum ada struk</h3>
            <p>Struk akan tersedia setelah ada pesanan masuk.</p>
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
                        <th>Aksi</th>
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
                            <td>
                                <a class="btn btn-soft btn-sm" href="<?= url('kasir/receipt.php?order=' . (int) $order['id']) ?>" target="_blank" rel="noopener">Buka struk</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
