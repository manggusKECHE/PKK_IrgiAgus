<?php
require_once __DIR__ . '/includes/config.php';
require_role(['pelanggan']);

$user = current_user();

if (is_post()) {
    verify_csrf();

    $items = cart_items();
    $payment = post_value('payment_method');

    if ($items === []) {
        flash('error', 'Keranjang masih kosong.');
        redirect('menu.php');
    }

    if (!in_array($payment, ['Cash', 'QRIS', 'Transfer'], true)) {
        flash('error', 'Metode pembayaran tidak valid.');
        redirect('checkout.php');
    }

    try {
        $pdo->beginTransaction();

        uasort($items, static fn (array $left, array $right): int => (int) $left['menu_id'] <=> (int) $right['menu_id']);

        $menuStatement = $pdo->prepare('SELECT id, name, price, stock FROM menus WHERE id = ? LIMIT 1 FOR UPDATE');
        $lines = [];
        $menuQuantities = [];
        $menuStocks = [];
        $total = 0;

        foreach ($items as $item) {
            $menuStatement->execute([(int) $item['menu_id']]);
            $menu = $menuStatement->fetch();

            if ($menu === false) {
                throw new RuntimeException($item['name'] . ' sudah tidak tersedia. Silakan hapus dari keranjang.');
            }

            $qty = (int) $item['qty'];

            if ($qty < 1) {
                throw new RuntimeException('Jumlah pesanan untuk ' . $menu['name'] . ' tidak valid.');
            }

            $menuId = (int) $menu['id'];
            $menuQuantities[$menuId] = ($menuQuantities[$menuId] ?? 0) + $qty;
            $menuStocks[$menuId] = (int) $menu['stock'];

            $price = (int) $menu['price'];
            $subtotal = $price * $qty;
            $total += $subtotal;

            $lines[] = [
                'menu_id' => $menuId,
                'menu_name' => $menu['name'],
                'price' => $price,
                'qty' => $qty,
                'subtotal' => $subtotal,
                'doneness' => $item['doneness'],
                'sauce' => $item['sauce'],
                'topping' => $item['topping'],
                'note' => $item['note'],
            ];
        }

        foreach ($menuQuantities as $menuId => $quantity) {
            if ($quantity > $menuStocks[$menuId]) {
                $name = '';

                foreach ($lines as $line) {
                    if ($line['menu_id'] === $menuId) {
                        $name = $line['menu_name'];
                        break;
                    }
                }

                throw new RuntimeException('Total pesanan ' . $name . ' melebihi stok. Tersisa ' . $menuStocks[$menuId] . ' porsi.');
            }
        }

        $orderCode = 'ORD-' . date('Ymd-His') . '-' . random_int(100, 999);

        $orderStatement = $pdo->prepare(
            'INSERT INTO orders (order_code, user_id, customer_name, total, payment_method, status, payment_status)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $orderStatement->execute([
            $orderCode,
            (int) $user['id'],
            $user['name'],
            $total,
            $payment,
            'Menunggu',
            'Menunggu Konfirmasi',
        ]);

        $orderId = (int) $pdo->lastInsertId();

        $itemStatement = $pdo->prepare(
            'INSERT INTO order_items (order_id, menu_id, menu_name, price, qty, subtotal, doneness, sauce, topping, note)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stockStatement = $pdo->prepare('UPDATE menus SET stock = stock - ? WHERE id = ?');

        foreach ($lines as $line) {
            $itemStatement->execute([
                $orderId,
                $line['menu_id'],
                $line['menu_name'],
                $line['price'],
                $line['qty'],
                $line['subtotal'],
                $line['doneness'],
                $line['sauce'],
                $line['topping'],
                $line['note'],
            ]);

            $stockStatement->execute([$line['qty'], $line['menu_id']]);
        }

        $pdo->commit();
        cart_clear();
        flash('success', 'Pesanan ' . $orderCode . ' berhasil dibuat. Silakan selesaikan pembayaran.');
        redirect('payment.php?code=' . rawurlencode($orderCode));
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        flash('error', $exception->getMessage());
        redirect('cart.php');
    }
}

$pageTitle = 'Checkout';
$activeNav = 'checkout';
$items = cart_items();
$checkoutItems = [];
$displayTotal = 0;
$hasIssue = false;

if ($items !== []) {
    $menuStatement = $pdo->prepare('SELECT * FROM menus WHERE id = ? LIMIT 1');
    $menuCache = [];

    foreach ($items as $key => $item) {
        $menuId = (int) $item['menu_id'];

        if (!isset($menuCache[$menuId])) {
            $menuStatement->execute([$menuId]);
            $menuCache[$menuId] = $menuStatement->fetch();
        }

        $menu = $menuCache[$menuId];
        $stock = $menu === false ? 0 : (int) $menu['stock'];
        $price = $menu === false ? (int) $item['price'] : (int) $menu['price'];
        $qty = (int) $item['qty'];

        $displayTotal += $price * $qty;
        $checkoutItems[] = [
            'key' => $key,
            'menu_id' => $menuId,
            'name' => $item['name'],
            'image' => $item['image'],
            'qty' => $qty,
            'price' => $price,
            'subtotal' => $price * $qty,
            'doneness' => $item['doneness'],
            'sauce' => $item['sauce'],
            'topping' => $item['topping'],
            'note' => $item['note'],
            'stock' => $stock,
            'issue' => $menu === false,
        ];
    }

    $requestedQuantities = [];

    foreach ($checkoutItems as $checkoutItem) {
        $requestedQuantities[$checkoutItem['menu_id']] = ($requestedQuantities[$checkoutItem['menu_id']] ?? 0) + (int) $checkoutItem['qty'];
    }

    foreach ($checkoutItems as $index => $checkoutItem) {
        $issue = $checkoutItem['issue'] || $requestedQuantities[$checkoutItem['menu_id']] > (int) $checkoutItem['stock'];
        $checkoutItems[$index]['issue'] = $issue;

        if ($issue) {
            $hasIssue = true;
        }
    }
}

require __DIR__ . '/includes/header.php';
?>

<div class="page-head">
    <div>
        <span class="eyebrow">Langkah terakhir</span>
        <h1>Checkout</h1>
        <p>Periksa pesanan, pilih metode pembayaran, lalu konfirmasi pesanan.</p>
    </div>
    <a class="btn btn-outline" href="<?= url('cart.php') ?>">Kembali ke keranjang</a>
</div>

<?php if ($checkoutItems === []): ?>
    <div class="panel">
        <div class="empty-state">
            <span class="empty-icon"><?= nav_icon('checkout') ?></span>
            <h3>Belum ada item untuk checkout</h3>
            <p>Tambahkan menu ke keranjang terlebih dahulu.</p>
            <a class="btn btn-primary" href="<?= url('menu.php') ?>">Pilih menu</a>
        </div>
    </div>
<?php else: ?>
    <form method="post" action="<?= url('checkout.php') ?>" class="checkout-layout">
        <?= csrf_field() ?>

        <div class="checkout-main">
            <section class="panel">
                <div class="panel-head">
                    <div>
                        <span class="eyebrow">Detail pesanan</span>
                        <h2>Item pesananmu</h2>
                    </div>
                </div>

                <div class="checkout-items">
                    <?php foreach ($checkoutItems as $item): ?>
                        <article class="checkout-item">
                            <img src="<?= e(image_url($item['image'])) ?>" alt="<?= e($item['name']) ?>">
                            <div class="checkout-item-main">
                                <div class="checkout-item-head">
                                    <h3><?= e($item['name']) ?> <span>&times;<?= (int) $item['qty'] ?></span></h3>
                                    <strong><?= rupiah($item['subtotal']) ?></strong>
                                </div>
                                <div class="cart-options">
                                    <?php if ($item['doneness'] !== '-'): ?>
                                        <span>Kematangan: <b><?= e($item['doneness']) ?></b></span>
                                        <span>Saus: <b><?= e($item['sauce']) ?></b></span>
                                    <?php else: ?>
                                        <span>Topping: <b><?= e($item['topping']) ?></b></span>
                                    <?php endif; ?>
                                    <?php if ($item['note'] !== ''): ?>
                                        <span>Catatan: <b><?= e($item['note']) ?></b></span>
                                    <?php endif; ?>
                                </div>
                                <?php if ($item['issue']): ?>
                                    <p class="inline-warning">Stok tidak mencukupi. Kembali ke keranjang untuk menyesuaikan pesanan.</p>
                                <?php endif; ?>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </section>

            <section class="panel">
                <div class="panel-head">
                    <div>
                        <span class="eyebrow">Pembayaran</span>
                        <h2>Pilih metode pembayaran</h2>
                    </div>
                </div>

                <div class="payment-grid">
                    <label class="payment-card">
                        <input type="radio" name="payment_method" value="Cash" checked>
                        <span class="pay-icon">Rp</span>
                        <span class="pay-copy">
                            <strong>Cash</strong>
                            <small>Bayar langsung di kasir</small>
                        </span>
                    </label>

                    <label class="payment-card">
                        <input type="radio" name="payment_method" value="QRIS">
                        <span class="pay-icon">QR</span>
                        <span class="pay-copy">
                            <strong>QRIS</strong>
                            <small>Scan QR DANA</small>
                        </span>
                    </label>

                    <label class="payment-card">
                        <input type="radio" name="payment_method" value="Transfer">
                        <span class="pay-icon">TF</span>
                        <span class="pay-copy">
                            <strong>Transfer</strong>
                            <small>Transfer bank</small>
                        </span>
                    </label>
                </div>

                <div class="payment-qr" data-payment-detail="QRIS">
                    <img src="<?= url('assets/img/qris-dana.png') ?>" alt="Kode QR DANA Steak House Agus">
                    <div>
                        <strong>Scan QR DANA</strong>
                        <small>Scan QR ini menggunakan aplikasi DANA, lalu selesaikan pembayaran sesuai total pesanan.</small>
                    </div>
                </div>

                <div class="checkout-customer">
                    <span>Pesanan atas nama</span>
                    <strong><?= e($user['name']) ?></strong>
                    <small>Username: <?= e($user['username']) ?></small>
                </div>
            </section>
        </div>

        <aside class="summary-card">
            <span class="eyebrow">Ringkasan</span>
            <h2>Total pembayaran</h2>

            <div class="summary-row">
                <span>Jumlah item</span>
                <strong><?= cart_count() ?> item</strong>
            </div>
            <div class="summary-row">
                <span>Subtotal</span>
                <strong><?= rupiah($displayTotal) ?></strong>
            </div>
            <div class="summary-total">
                <span>Total</span>
                <strong><?= rupiah($displayTotal) ?></strong>
            </div>

            <?php if ($hasIssue): ?>
                <p class="inline-warning">Ada item dengan stok tidak cukup. Perbarui keranjang terlebih dahulu.</p>
                <a class="btn btn-primary btn-block" href="<?= url('cart.php') ?>">Perbarui keranjang</a>
            <?php else: ?>
                <button type="submit" class="btn btn-primary btn-block" data-once>Bayar sekarang</button>
            <?php endif; ?>

            <p class="summary-note">Status pembayaran akan dikonfirmasi oleh kasir setelah pesanan dibuat.</p>
        </aside>
    </form>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
