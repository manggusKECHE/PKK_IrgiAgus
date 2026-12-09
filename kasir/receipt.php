<?php
require_once __DIR__ . '/../includes/config.php';
require_role(['kasir', 'admin']);

$orderId = isset($_GET['order']) ? (int) $_GET['order'] : 0;

$statement = $pdo->prepare('SELECT * FROM orders WHERE id = ? LIMIT 1');
$statement->execute([$orderId]);
$order = $statement->fetch();

if ($order === false) {
    http_response_code(404);
    $pageTitle = 'Struk tidak ditemukan';
    ?>
    <!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Struk tidak ditemukan</title>
        <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
    </head>
    <body class="receipt-body">
        <div class="receipt-toolbar">
            <a class="btn btn-outline btn-sm" href="<?= url('kasir/receipts.php') ?>">Kembali</a>
        </div>
        <div class="panel receipt-error">
            <h1>Struk tidak ditemukan</h1>
            <p>Pesanan yang Anda cari tidak tersedia.</p>
        </div>
    </body>
    </html>
    <?php
    exit;
}

$itemStatement = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ? ORDER BY id ASC');
$itemStatement->execute([$orderId]);
$items = $itemStatement->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk <?= e($order['order_code']) ?> &middot; <?= e(APP_NAME) ?></title>
    <link rel="icon" type="image/png" href="<?= url('assets/img/favicon.png') ?>">
    <link rel="apple-touch-icon" href="<?= url('assets/img/apple-touch-icon.png') ?>">
    <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
</head>
<body class="receipt-body">
    <div class="receipt-toolbar">
        <a class="btn btn-outline btn-sm" href="<?= url('kasir/receipts.php') ?>">Kembali</a>
        <button type="button" class="btn btn-primary btn-sm" data-print>Cetak struk</button>
    </div>

    <main class="receipt-shell">
        <header class="receipt-head">
            <img src="<?= url('assets/img/logo-steak-house-agus.png') ?>" alt="Steak House Agus">
            <h1>STEAK HOUSE AGUS</h1>
            <p>Premium grilled steak &middot; Buka 10.00 - 22.00</p>
        </header>

        <div class="receipt-meta">
            <div><span>No. pesanan</span><strong><?= e($order['order_code']) ?></strong></div>
            <div><span>Tanggal</span><strong><?= tanggal_indo($order['created_at']) ?></strong></div>
            <div><span>Pelanggan</span><strong><?= e($order['customer_name']) ?></strong></div>
            <div><span>Pembayaran</span><strong><?= e($order['payment_method']) ?> &middot; <?= e($order['payment_status']) ?></strong></div>
            <div><span>Status</span><strong><?= e($order['status']) ?></strong></div>
        </div>

        <table class="receipt-table">
            <thead>
                <tr>
                    <th>Item</th>
                    <th>Qty</th>
                    <th>Subtotal</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $item): ?>
                    <tr>
                        <td>
                            <strong><?= e($item['menu_name']) ?></strong>
                            <?php if ($item['doneness'] !== null && $item['doneness'] !== '-'): ?>
                                <small><?= e($item['doneness']) ?> / <?= e($item['sauce']) ?></small>
                            <?php else: ?>
                                <small>Topping <?= e($item['topping'] ?? 'Tanpa Topping') ?></small>
                            <?php endif; ?>
                            <?php if (!empty($item['note'])): ?>
                                <small>Catatan: <?= e($item['note']) ?></small>
                            <?php endif; ?>
                        </td>
                        <td><?= (int) $item['qty'] ?></td>
                        <td><?= rupiah((int) $item['subtotal']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="receipt-total">
            <span>Total</span>
            <strong><?= rupiah((int) $order['total']) ?></strong>
        </div>

        <footer class="receipt-foot">
            <p>Terima kasih telah berbelanja di Steak House Agus!</p>
            <p>Jangan lupa datang lagi, ya.</p>
        </footer>
    </main>

    <script src="<?= url('assets/js/app.js') ?>"></script>
</body>
</html>
