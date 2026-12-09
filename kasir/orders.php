<?php
require_once __DIR__ . '/../includes/config.php';
require_role(['kasir']);

$allowedStatuses = ['Menunggu', 'Diproses', 'Selesai', 'Dibatalkan'];
$returnFilter = post_value('return_status');

if (!in_array($returnFilter, $allowedStatuses, true)) {
    $returnFilter = '';
}

$returnUrl = 'kasir/orders.php' . ($returnFilter !== '' ? '?status=' . urlencode($returnFilter) : '');

if (is_post()) {
    verify_csrf();

    $action = post_value('action');
    $orderId = (int) post_value('order_id');

    if ($action === 'confirm_payment' && $orderId > 0) {
        $update = $pdo->prepare("UPDATE orders SET payment_status = 'Sudah Dibayar' WHERE id = ? AND payment_status = 'Menunggu Konfirmasi'");
        $update->execute([$orderId]);
        flash($update->rowCount() > 0 ? 'success' : 'error', $update->rowCount() > 0 ? 'Pembayaran berhasil dikonfirmasi.' : 'Pembayaran tidak dapat dikonfirmasi.');
    }

    if ($action === 'process' && $orderId > 0) {
        $update = $pdo->prepare("UPDATE orders SET status = 'Diproses' WHERE id = ? AND status = 'Menunggu'");
        $update->execute([$orderId]);
        flash($update->rowCount() > 0 ? 'success' : 'error', $update->rowCount() > 0 ? 'Pesanan mulai diproses.' : 'Pesanan tidak dapat diproses.');
    }

    if ($action === 'finish' && $orderId > 0) {
        $update = $pdo->prepare("UPDATE orders SET status = 'Selesai' WHERE id = ? AND status = 'Diproses'");
        $update->execute([$orderId]);
        flash($update->rowCount() > 0 ? 'success' : 'error', $update->rowCount() > 0 ? 'Pesanan telah selesai.' : 'Pesanan tidak dapat diselesaikan.');
    }

    if ($action === 'cancel' && $orderId > 0) {
        try {
            $pdo->beginTransaction();

            $statement = $pdo->prepare('SELECT * FROM orders WHERE id = ? LIMIT 1 FOR UPDATE');
            $statement->execute([$orderId]);
            $order = $statement->fetch();

            if ($order === false || !in_array($order['status'], ['Menunggu', 'Diproses'], true)) {
                throw new RuntimeException('Pesanan tidak dapat dibatalkan.');
            }

            $itemsStatement = $pdo->prepare('SELECT menu_id, qty FROM order_items WHERE order_id = ?');
            $itemsStatement->execute([$orderId]);

            $restore = $pdo->prepare('UPDATE menus SET stock = stock + ? WHERE id = ?');

            foreach ($itemsStatement->fetchAll() as $item) {
                if ($item['menu_id'] !== null) {
                    $restore->execute([(int) $item['qty'], (int) $item['menu_id']]);
                }
            }

            $cancel = $pdo->prepare("UPDATE orders SET status = 'Dibatalkan' WHERE id = ?");
            $cancel->execute([$orderId]);

            $pdo->commit();
            flash('success', 'Pesanan dibatalkan dan stok dikembalikan.');
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            flash('error', $exception->getMessage());
        }
    }

    redirect($returnUrl);
}

$filter = isset($_GET['status']) && in_array($_GET['status'], $allowedStatuses, true) ? $_GET['status'] : '';

$statusRows = $pdo->query('SELECT status, COUNT(*) AS total FROM orders GROUP BY status')->fetchAll();
$statusCounts = ['Menunggu' => 0, 'Diproses' => 0, 'Selesai' => 0, 'Dibatalkan' => 0];

foreach ($statusRows as $row) {
    $statusCounts[$row['status']] = (int) $row['total'];
}

$totalOrders = array_sum($statusCounts);

if ($filter !== '') {
    $statement = $pdo->prepare(
        'SELECT * FROM orders WHERE status = ? ORDER BY
         CASE WHEN status IN (\'Menunggu\', \'Diproses\') THEN 0 ELSE 1 END,
         created_at DESC, id DESC'
    );
    $statement->execute([$filter]);
    $orders = $statement->fetchAll();
} else {
    $orders = $pdo->query(
        "SELECT * FROM orders ORDER BY
         CASE WHEN status IN ('Menunggu', 'Diproses') THEN 0 ELSE 1 END,
         created_at DESC, id DESC"
    )->fetchAll();
}

$itemStatement = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ? ORDER BY id ASC');

$pageTitle = 'Pesanan Pelanggan';
$activeNav = 'kasir-orders';

require __DIR__ . '/../includes/header.php';
?>

<div class="page-head">
    <div>
        <span class="eyebrow">Operasional kasir</span>
        <h1>Pesanan pelanggan</h1>
        <p>Konfirmasi pembayaran, perbarui status pesanan, dan cetak struk pelanggan.</p>
    </div>
    <div class="page-head-meta">
        <span>Pesanan aktif</span>
        <strong><?= $statusCounts['Menunggu'] + $statusCounts['Diproses'] ?></strong>
    </div>
</div>

<div class="filter-tabs">
    <a class="filter-tab <?= $filter === '' ? 'active' : '' ?>" href="<?= url('kasir/orders.php') ?>">Semua <span><?= $totalOrders ?></span></a>
    <?php foreach ($statusCounts as $status => $count): ?>
        <a class="filter-tab <?= $filter === $status ? 'active' : '' ?>" href="<?= url('kasir/orders.php?status=' . urlencode($status)) ?>">
            <?= e($status) ?> <span><?= $count ?></span>
        </a>
    <?php endforeach; ?>
</div>

<?php if ($orders === []): ?>
    <div class="panel">
        <div class="empty-state">
            <span class="empty-icon"><?= nav_icon('receipt') ?></span>
            <h3>Tidak ada pesanan</h3>
            <p><?= $filter !== '' ? 'Belum ada pesanan dengan status ' . e($filter) . '.' : 'Pesanan pelanggan akan muncul di sini.' ?></p>
        </div>
    </div>
<?php else: ?>
    <div class="order-stack">
        <?php foreach ($orders as $order): ?>
            <?php
            $itemStatement->execute([(int) $order['id']]);
            $orderItems = $itemStatement->fetchAll();
            ?>
            <article class="order-card cashier-order">
                <header class="order-card-head">
                    <div>
                        <span class="order-code"><?= e($order['order_code']) ?></span>
                        <span class="order-date"><?= tanggal_indo($order['created_at']) ?></span>
                    </div>
                    <div class="order-badges">
                        <?= status_badge($order['status']) ?>
                        <?= payment_badge($order['payment_status']) ?>
                    </div>
                </header>

                <div class="cashier-customer">
                    <div>
                        <span>Pelanggan</span>
                        <strong><?= e($order['customer_name']) ?></strong>
                    </div>
                    <div>
                        <span>Metode bayar</span>
                        <strong><?= e($order['payment_method']) ?></strong>
                    </div>
                    <div>
                        <span>Total</span>
                        <strong class="total-highlight"><?= rupiah((int) $order['total']) ?></strong>
                    </div>
                </div>

                <div class="order-items">
                    <?php foreach ($orderItems as $item): ?>
                        <div class="order-item">
                            <div>
                                <strong><?= e($item['menu_name']) ?> <span>&times;<?= (int) $item['qty'] ?></span></strong>
                                <p>
                                    <?php if ($item['doneness'] !== null && $item['doneness'] !== '-'): ?>
                                        Kematangan <?= e($item['doneness']) ?> &middot; Saus <?= e($item['sauce']) ?>
                                    <?php else: ?>
                                        Topping <?= e($item['topping'] ?? 'Tanpa Topping') ?>
                                    <?php endif; ?>
                                    <?php if (!empty($item['note'])): ?>
                                        &middot; Catatan: <?= e($item['note']) ?>
                                    <?php endif; ?>
                                </p>
                            </div>
                            <strong><?= rupiah((int) $item['subtotal']) ?></strong>
                        </div>
                    <?php endforeach; ?>
                </div>

                <footer class="cashier-actions">
                    <div class="action-group">
                        <?php if ($order['payment_status'] === 'Menunggu Konfirmasi' && $order['status'] !== 'Dibatalkan'): ?>
                            <form method="post" action="<?= url('kasir/orders.php') ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="confirm_payment">
                                <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
                                <input type="hidden" name="return_status" value="<?= e($filter) ?>">
                                <button type="submit" class="btn btn-primary btn-sm">Konfirmasi pembayaran</button>
                            </form>
                        <?php endif; ?>

                        <?php if ($order['status'] === 'Menunggu'): ?>
                            <form method="post" action="<?= url('kasir/orders.php') ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="process">
                                <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
                                <input type="hidden" name="return_status" value="<?= e($filter) ?>">
                                <button type="submit" class="btn btn-yellow btn-sm">Proses pesanan</button>
                            </form>
                        <?php endif; ?>

                        <?php if ($order['status'] === 'Diproses'): ?>
                            <form method="post" action="<?= url('kasir/orders.php') ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="finish">
                                <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
                                <input type="hidden" name="return_status" value="<?= e($filter) ?>">
                                <button type="submit" class="btn btn-primary btn-sm">Selesaikan pesanan</button>
                            </form>
                        <?php endif; ?>

                        <?php if (in_array($order['status'], ['Menunggu', 'Diproses'], true)): ?>
                            <form method="post" action="<?= url('kasir/orders.php') ?>" data-confirm="Batalkan pesanan <?= e($order['order_code']) ?>? Stok akan dikembalikan.">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="cancel">
                                <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
                                <input type="hidden" name="return_status" value="<?= e($filter) ?>">
                                <button type="submit" class="btn btn-outline btn-sm">Batalkan</button>
                            </form>
                        <?php endif; ?>
                    </div>

                    <a class="btn btn-soft btn-sm" href="<?= url('kasir/receipt.php?order=' . (int) $order['id']) ?>" target="_blank" rel="noopener">Cetak struk</a>
                </footer>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
