<?php
require_once __DIR__ . '/includes/config.php';
require_role(['pelanggan']);

$user = current_user();
$pageTitle = 'Riwayat Pesanan';
$activeNav = 'history';

$statement = $pdo->prepare('SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC, id DESC');
$statement->execute([$user['id']]);
$orders = $statement->fetchAll();

$itemStatement = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ? ORDER BY id ASC');

require __DIR__ . '/includes/header.php';
?>

<div class="page-head">
    <div>
        <span class="eyebrow">Jejak pesanan</span>
        <h1>Riwayat pesanan</h1>
        <p>Lihat status pesanan, pembayaran, dan detail item yang pernah kamu pesan.</p>
    </div>
    <a class="btn btn-primary" href="<?= url('menu.php') ?>">Pesan lagi</a>
</div>

<?php if ($orders === []): ?>
    <div class="panel">
        <div class="empty-state">
            <span class="empty-icon"><?= nav_icon('history') ?></span>
            <h3>Belum ada riwayat pesanan</h3>
            <p>Pesanan yang kamu buat akan tampil di halaman ini.</p>
            <a class="btn btn-primary" href="<?= url('menu.php') ?>">Mulai pesanan</a>
        </div>
    </div>
<?php else: ?>
    <div class="order-stack">
        <?php foreach ($orders as $order): ?>
            <?php
            $itemStatement->execute([(int) $order['id']]);
            $orderItems = $itemStatement->fetchAll();
            ?>
            <article class="order-card">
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
                                        &middot; <?= e($item['note']) ?>
                                    <?php endif; ?>
                                </p>
                            </div>
                            <strong><?= rupiah((int) $item['subtotal']) ?></strong>
                        </div>
                    <?php endforeach; ?>
                </div>

                <footer class="order-card-foot">
                    <div class="order-payment">
                        <span>Metode pembayaran</span>
                        <strong><?= e($order['payment_method']) ?></strong>
                    </div>

                    <?php if ($order['payment_status'] === 'Menunggu Konfirmasi' && $order['status'] !== 'Dibatalkan'): ?>
                        <a class="btn btn-soft btn-sm" href="<?= url('payment.php?code=' . rawurlencode($order['order_code'])) ?>">Instruksi pembayaran</a>
                    <?php endif; ?>

                    <?php if ($order['rating'] !== null): ?>
                        <div class="order-rating">
                            <span>Rating kamu</span>
                            <div><?= stars_html((int) $order['rating']) ?></div>
                            <?php if (!empty($order['rating_note'])): ?>
                                <small><?= e($order['rating_note']) ?></small>
                            <?php endif; ?>
                        </div>
                    <?php elseif ($order['status'] === 'Selesai'): ?>
                        <a class="btn btn-soft btn-sm" href="<?= url('rating.php') ?>">Beri rating</a>
                    <?php endif; ?>

                    <div class="order-total">
                        <span>Total</span>
                        <strong><?= rupiah((int) $order['total']) ?></strong>
                    </div>
                </footer>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
