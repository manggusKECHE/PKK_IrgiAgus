<?php
require_once __DIR__ . '/includes/config.php';
require_role(['pelanggan']);

$user = current_user();
$orderCode = isset($_GET['code']) && is_string($_GET['code']) ? trim($_GET['code']) : '';

$statement = $pdo->prepare('SELECT * FROM orders WHERE order_code = ? AND user_id = ? LIMIT 1');
$statement->execute([$orderCode, (int) $user['id']]);
$order = $statement->fetch();

if ($order === false) {
    flash('error', 'Pesanan tidak ditemukan.');
    redirect('history.php');
}

$itemStatement = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ? ORDER BY id ASC');
$itemStatement->execute([(int) $order['id']]);
$orderItems = $itemStatement->fetchAll();

$itemCount = 0;

foreach ($orderItems as $orderItem) {
    $itemCount += (int) $orderItem['qty'];
}

$paymentMethod = $order['payment_method'];
$paymentTitles = [
    'Cash' => 'Pembayaran tunai di kasir',
    'QRIS' => 'Pembayaran QRIS (DANA)',
    'Transfer' => 'Transfer bank',
];
$paymentTitle = $paymentTitles[$paymentMethod] ?? 'Pembayaran';
$paymentIcons = [
    'Cash' => 'Rp',
    'QRIS' => 'QR',
    'Transfer' => 'TF',
];
$paymentIcon = $paymentIcons[$paymentMethod] ?? 'Rp';
$isPaid = $order['payment_status'] === 'Sudah Dibayar';

$pageTitle = 'Pembayaran';
$activeNav = 'checkout';

require __DIR__ . '/includes/header.php';
?>

<div class="page-head">
    <div>
        <span class="eyebrow">Selesaikan pembayaran</span>
        <h1>Pembayaran pesanan</h1>
        <p>Pesanan <?= e($order['order_code']) ?> sudah dibuat. Selesaikan pembayaran dengan metode <?= e($paymentMethod) ?>.</p>
    </div>
    <a class="btn btn-outline" href="<?= url('history.php') ?>">Riwayat pesanan</a>
</div>

<div class="payment-layout">
    <div class="payment-main">
        <section class="panel">
            <div class="payment-method-head">
                <span class="pay-icon pay-icon-lg"><?= e($paymentIcon) ?></span>
                <div>
                    <span class="eyebrow">Metode pembayaran</span>
                    <h2><?= e($paymentTitle) ?></h2>
                </div>
            </div>

            <?php if ($isPaid): ?>
                <div class="payment-complete">
                    <span class="payment-complete-icon">&#10003;</span>
                    <h3>Pembayaran sudah dikonfirmasi</h3>
                    <p>Pesanan <?= e($order['order_code']) ?> sudah dibayar. Silakan pantau status pesanan di halaman riwayat.</p>
                </div>
            <?php elseif ($paymentMethod === 'Cash'): ?>
                <div class="payment-intro">
                    <h3>Silakan bayar di kasir</h3>
                    <p>Silakan Anda ke kasir untuk membayar pesanan. Tunjukkan kode pesanan di bawah ini agar kasir dapat memproses pembayaranmu.</p>
                </div>

                <div class="pay-highlight">
                    <div class="pay-highlight-item">
                        <span>Kode pesanan</span>
                        <strong><?= e($order['order_code']) ?></strong>
                    </div>
                    <div class="pay-highlight-item">
                        <span>Total yang dibayarkan</span>
                        <strong class="amount"><?= rupiah((int) $order['total']) ?></strong>
                    </div>
                </div>
            <?php elseif ($paymentMethod === 'QRIS'): ?>
                <div class="payment-intro">
                    <h3>Scan kode QR DANA berikut</h3>
                    <p>Scan gambar QR di bawah ini menggunakan aplikasi DANA, lalu selesaikan pembayaran sesuai total pesanan.</p>
                </div>

                <div class="qris-card">
                    <span class="qris-brand">DANA</span>
                    <img src="<?= url('assets/img/qris-dana.png') ?>" alt="Kode QR DANA Steak House Agus">
                    <strong>Steak House Agus</strong>
                    <small>Hanya dapat dibayar menggunakan aplikasi DANA</small>
                </div>

                <div class="pay-highlight">
                    <div class="pay-highlight-item">
                        <span>Kode pesanan</span>
                        <strong><?= e($order['order_code']) ?></strong>
                    </div>
                    <div class="pay-highlight-item">
                        <span>Total yang dibayarkan</span>
                        <strong class="amount"><?= rupiah((int) $order['total']) ?></strong>
                    </div>
                </div>
            <?php else: ?>
                <div class="payment-intro">
                    <h3>Transfer ke rekening berikut</h3>
                    <p>Transfer sesuai total pesanan ke rekening BCA di bawah ini, lalu tunjukkan bukti transfer ke kasir.</p>
                </div>

                <div class="bank-list">
                    <article class="bank-card">
                        <span class="bank-logo">BCA</span>
                        <div class="bank-info">
                            <strong>2009080846</strong>
                            <span>a.n. Steak House Agus</span>
                        </div>
                    </article>
                </div>

                <div class="pay-highlight">
                    <div class="pay-highlight-item">
                        <span>Kode pesanan</span>
                        <strong><?= e($order['order_code']) ?></strong>
                    </div>
                    <div class="pay-highlight-item">
                        <span>Total yang dibayarkan</span>
                        <strong class="amount"><?= rupiah((int) $order['total']) ?></strong>
                    </div>
                </div>
            <?php endif; ?>

            <p class="payment-note">Setelah melakukan pembayaran, tunjukkan bukti pembayaran ke kasir agar status pesanan dikonfirmasi.</p>
        </section>

        <section class="panel">
            <div class="panel-head">
                <div>
                    <span class="eyebrow">Detail pesanan</span>
                    <h2>Item pesananmu</h2>
                </div>
                <span class="panel-count"><?= $itemCount ?> item</span>
            </div>

            <div class="checkout-items">
                <?php foreach ($orderItems as $orderItem): ?>
                    <article class="checkout-item">
                        <div class="checkout-item-main">
                            <div class="checkout-item-head">
                                <h3><?= e($orderItem['menu_name']) ?> <span>&times;<?= (int) $orderItem['qty'] ?></span></h3>
                                <strong><?= rupiah((int) $orderItem['subtotal']) ?></strong>
                            </div>
                            <div class="cart-options">
                                <?php if ($orderItem['doneness'] !== null && $orderItem['doneness'] !== '-'): ?>
                                    <span>Kematangan: <b><?= e($orderItem['doneness']) ?></b></span>
                                    <span>Saus: <b><?= e($orderItem['sauce']) ?></b></span>
                                <?php else: ?>
                                    <span>Topping: <b><?= e($orderItem['topping'] ?? 'Tanpa Topping') ?></b></span>
                                <?php endif; ?>
                                <?php if (!empty($orderItem['note'])): ?>
                                    <span>Catatan: <b><?= e($orderItem['note']) ?></b></span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    </div>

    <aside class="summary-card">
        <span class="eyebrow">Ringkasan pesanan</span>
        <h2><?= e($order['order_code']) ?></h2>

        <div class="summary-row">
            <span>Pemesan</span>
            <strong><?= e($order['customer_name']) ?></strong>
        </div>
        <div class="summary-row">
            <span>Jumlah item</span>
            <strong><?= $itemCount ?> item</strong>
        </div>
        <div class="summary-row">
            <span>Metode</span>
            <strong><?= e($paymentMethod) ?></strong>
        </div>
        <div class="summary-row">
            <span>Status pembayaran</span>
            <?= payment_badge($order['payment_status']) ?>
        </div>

        <div class="summary-total">
            <span>Total</span>
            <strong><?= rupiah((int) $order['total']) ?></strong>
        </div>

        <a class="btn btn-primary btn-block" href="<?= url('history.php') ?>">Lihat riwayat pesanan</a>
        <a class="btn btn-outline btn-block" href="<?= url('menu.php') ?>">Pesan menu lain</a>

        <p class="summary-note">Pembayaran akan dikonfirmasi oleh kasir setelah pesanan dibuat.</p>
    </aside>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
