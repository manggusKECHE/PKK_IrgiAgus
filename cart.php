<?php
require_once __DIR__ . '/includes/config.php';
require_role(['pelanggan']);

if (is_post()) {
    verify_csrf();

    $action = post_value('action');

    if ($action === 'add') {
        $menuId = (int) post_value('menu_id');
        $statement = $pdo->prepare('SELECT * FROM menus WHERE id = ? LIMIT 1');
        $statement->execute([$menuId]);
        $menu = $statement->fetch();

        if ($menu === false) {
            flash('error', 'Menu tidak ditemukan.');
            redirect('menu.php');
        }

        $isSteak = menu_has_steak_options($menu['name']);

        if ($isSteak) {
            $doneness = in_array(post_value('doneness'), ['Rare', 'Medium Rare', 'Medium', 'Medium Well', 'Well Done'], true)
                ? post_value('doneness')
                : 'Medium';
            $sauce = in_array(post_value('sauce'), ['Black Pepper', 'Mushroom', 'BBQ', 'Cheese', 'Tanpa Saus'], true)
                ? post_value('sauce')
                : 'Black Pepper';
            $topping = '-';
        } else {
            $doneness = '-';
            $sauce = '-';
            $topping = in_array(post_value('topping'), ['Cokelat', 'Stroberi', 'Oreo', 'Tanpa Topping'], true)
                ? post_value('topping')
                : 'Tanpa Topping';
        }

        $note = mb_substr(post_value('note'), 0, 200);
        $qty = max(1, min((int) post_value('qty', '1'), 99));

        if ((int) $menu['stock'] <= 0) {
            flash('error', 'Stok ' . $menu['name'] . ' sedang habis.');
            redirect('menu.php');
        }

        if (!cart_add($menu, $doneness, $sauce, $topping, $note, $qty)) {
            flash('error', 'Jumlah pesanan melebihi stok yang tersedia.');
            redirect('cart.php');
        }

        flash('success', $menu['name'] . ' ditambahkan ke keranjang.');
        redirect('cart.php');
    }

    if ($action === 'increase' || $action === 'decrease') {
        $key = post_value('key');
        $items = cart_items();

        if (isset($items[$key])) {
            $menuId = (int) $items[$key]['menu_id'];
            $statement = $pdo->prepare('SELECT stock FROM menus WHERE id = ? LIMIT 1');
            $statement->execute([$menuId]);
            $stock = $statement->fetchColumn();

            if ($stock === false) {
                flash('error', 'Menu sudah tidak tersedia.');
                cart_remove($key);
            } else {
                $change = $action === 'increase' ? 1 : -1;
                $newQty = (int) $items[$key]['qty'] + $change;
                $menuQty = 0;

                foreach ($items as $item) {
                    if ((int) $item['menu_id'] === $menuId) {
                        $menuQty += (int) $item['qty'];
                    }
                }

                $newMenuQty = $menuQty - (int) $items[$key]['qty'] + $newQty;

                if ($change > 0 && $newMenuQty > (int) $stock) {
                    flash('error', 'Jumlah melebihi stok yang tersedia.');
                } else {
                    cart_set_qty($key, $newQty);
                }
            }
        }

        redirect('cart.php');
    }

    if ($action === 'remove') {
        cart_remove(post_value('key'));
        flash('success', 'Item dihapus dari keranjang.');
        redirect('cart.php');
    }

    if ($action === 'clear') {
        cart_clear();
        flash('success', 'Keranjang dikosongkan.');
        redirect('cart.php');
    }

    redirect('cart.php');
}

$pageTitle = 'Keranjang';
$activeNav = 'cart';
$items = cart_items();
$menusById = [];
$quantitiesByMenu = [];
$cartHasIssue = false;

if ($items !== []) {
    foreach ($pdo->query('SELECT * FROM menus')->fetchAll() as $menuRow) {
        $menusById[(int) $menuRow['id']] = $menuRow;
    }

    foreach ($items as $item) {
        $menuId = (int) $item['menu_id'];
        $quantitiesByMenu[$menuId] = ($quantitiesByMenu[$menuId] ?? 0) + (int) $item['qty'];
    }

    foreach ($items as $item) {
        $menuId = (int) $item['menu_id'];
        $menu = $menusById[$menuId] ?? null;

        if ($menu === null || $quantitiesByMenu[$menuId] > (int) $menu['stock']) {
            $cartHasIssue = true;
            break;
        }
    }
}

require __DIR__ . '/includes/header.php';
?>

<div class="page-head">
    <div>
        <span class="eyebrow">Pesananmu</span>
        <h1>Keranjang belanja</h1>
        <p>Periksa kembali detail pesanan sebelum melanjutkan ke pembayaran.</p>
    </div>
    <a class="btn btn-outline" href="<?= url('menu.php') ?>">Tambah menu</a>
</div>

<?php if ($items === []): ?>
    <div class="panel">
        <div class="empty-state">
            <span class="empty-icon"><?= nav_icon('cart') ?></span>
            <h3>Keranjang masih kosong</h3>
            <p>Pilih steak favoritmu dan tambahkan ke keranjang untuk mulai memesan.</p>
            <a class="btn btn-primary" href="<?= url('menu.php') ?>">Lihat daftar menu</a>
        </div>
    </div>
<?php else: ?>
    <div class="cart-layout">
        <div class="cart-list">
            <?php foreach ($items as $key => $item): ?>
                <?php
                $menuId = (int) $item['menu_id'];
                $menu = $menusById[$menuId] ?? null;
                $subtotal = (int) $item['price'] * (int) $item['qty'];
                $stockLeft = $menu ? (int) $menu['stock'] : 0;
                $lineIssue = $menu === null || $quantitiesByMenu[$menuId] > $stockLeft;
                ?>
                <article class="cart-item">
                    <img class="cart-thumb" src="<?= e(image_url($item['image'])) ?>" alt="<?= e($item['name']) ?>">
                    <div class="cart-item-main">
                        <div class="cart-item-head">
                            <div>
                                <h3><?= e($item['name']) ?></h3>
                                <span class="price"><?= rupiah((int) $item['price']) ?></span>
                            </div>
                            <strong class="cart-subtotal"><?= rupiah($subtotal) ?></strong>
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

                        <?php if ($lineIssue): ?>
                            <p class="inline-warning">Total jumlah untuk menu ini melebihi stok tersedia (<?= $stockLeft ?> porsi). Kurangi jumlah atau hapus item.</p>
                        <?php else: ?>
                            <p class="inline-info">Stok tersedia: <?= $stockLeft ?> porsi</p>
                        <?php endif; ?>

                        <div class="cart-item-actions">
                            <div class="qty-control">
                                <form method="post" action="<?= url('cart.php') ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="decrease">
                                    <input type="hidden" name="key" value="<?= e($key) ?>">
                                    <button type="submit" aria-label="Kurangi jumlah">&minus;</button>
                                </form>
                                <span><?= (int) $item['qty'] ?></span>
                                <form method="post" action="<?= url('cart.php') ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="increase">
                                    <input type="hidden" name="key" value="<?= e($key) ?>">
                                    <button type="submit" aria-label="Tambah jumlah">+</button>
                                </form>
                            </div>

                            <form method="post" action="<?= url('cart.php') ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="remove">
                                <input type="hidden" name="key" value="<?= e($key) ?>">
                                <button type="submit" class="link-danger">Hapus</button>
                            </form>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>

            <form method="post" action="<?= url('cart.php') ?>" class="cart-clear">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="clear">
                <button type="submit" class="link-danger">Kosongkan keranjang</button>
            </form>
        </div>

        <aside class="summary-card">
            <span class="eyebrow">Ringkasan</span>
            <h2>Total pesanan</h2>
            <div class="summary-row">
                <span>Jumlah item</span>
                <strong><?= cart_count() ?> item</strong>
            </div>
            <div class="summary-row">
                <span>Subtotal</span>
                <strong><?= rupiah(cart_total()) ?></strong>
            </div>
            <div class="summary-total">
                <span>Total</span>
                <strong><?= rupiah(cart_total()) ?></strong>
            </div>
            <a class="btn btn-primary btn-block" href="<?= url('checkout.php') ?>">Lanjut ke checkout</a>
            <a class="btn btn-soft btn-block" href="<?= url('menu.php') ?>">Tambah menu lain</a>
            <p class="summary-note">Harga akhir akan dihitung ulang berdasarkan harga menu terbaru saat checkout.</p>
        </aside>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
