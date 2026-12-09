<?php
require_once __DIR__ . '/../includes/config.php';
require_role(['admin']);

if (is_post()) {
    verify_csrf();

    if (post_value('action') === 'add_stock') {
        $menuId = (int) post_value('menu_id');
        $amount = (int) post_value('amount');

        if ($amount <= 0) {
            flash('error', 'Masukkan jumlah stok yang ingin ditambahkan.');
        } else {
            $statement = $pdo->prepare('SELECT name FROM menus WHERE id = ? LIMIT 1');
            $statement->execute([$menuId]);
            $menu = $statement->fetch();

            if ($menu === false) {
                flash('error', 'Menu tidak ditemukan.');
            } else {
                $update = $pdo->prepare('UPDATE menus SET stock = stock + ? WHERE id = ?');
                $update->execute([$amount, $menuId]);
                flash('success', 'Stok ' . $menu['name'] . ' bertambah ' . $amount . ' porsi.');
            }
        }
    }

    redirect('admin/stock.php');
}

$pageTitle = 'Kelola Stok';
$activeNav = 'admin-stock';
$menus = $pdo->query('SELECT * FROM menus ORDER BY name ASC')->fetchAll();
$totalStock = (int) $pdo->query('SELECT COALESCE(SUM(stock), 0) FROM menus')->fetchColumn();
$lowStockCount = (int) $pdo->query('SELECT COUNT(*) FROM menus WHERE stock <= 5')->fetchColumn();

require __DIR__ . '/../includes/header.php';
?>

<div class="page-head">
    <div>
        <span class="eyebrow">Inventori</span>
        <h1>Kelola stok</h1>
        <p>Pantau persediaan dan tambahkan stok setelah restock dapur.</p>
    </div>
    <div class="page-head-meta">
        <span>Total stok</span>
        <strong><?= $totalStock ?> porsi</strong>
    </div>
</div>

<?php if ($lowStockCount > 0): ?>
    <div class="notice-banner">
        <span class="notice-icon"><?= nav_icon('box') ?></span>
        <div>
            <strong><?= $lowStockCount ?> menu perlu segera diisi ulang.</strong>
            <p>Menu dengan stok 5 porsi atau kurang ditandai pada tabel di bawah.</p>
        </div>
    </div>
<?php endif; ?>

<section class="panel">
    <?php if ($menus === []): ?>
        <div class="empty-state">
            <span class="empty-icon"><?= nav_icon('box') ?></span>
            <h3>Belum ada menu</h3>
            <p>Tambahkan menu terlebih dahulu sebelum mengelola stok.</p>
            <a class="btn btn-primary" href="<?= url('admin/menu.php') ?>">Kelola menu</a>
        </div>
    <?php else: ?>
        <div class="table-scroll">
            <table class="data-table stock-table">
                <thead>
                    <tr>
                        <th>Menu</th>
                        <th>Stok saat ini</th>
                        <th>Tambah stok</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($menus as $menu): ?>
                        <tr>
                            <td>
                                <div class="table-menu">
                                    <img src="<?= e(image_url($menu['image'])) ?>" alt="<?= e($menu['name']) ?>">
                                    <div>
                                        <strong><?= e($menu['name']) ?></strong>
                                        <span><?= rupiah((int) $menu['price']) ?></span>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <?php if ((int) $menu['stock'] <= 5): ?>
                                    <span class="badge status-waiting"><?= (int) $menu['stock'] ?> porsi</span>
                                <?php else: ?>
                                    <strong><?= (int) $menu['stock'] ?></strong> porsi
                                <?php endif; ?>
                            </td>
                            <td>
                                <form method="post" action="<?= url('admin/stock.php') ?>" class="inline-form">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="add_stock">
                                    <input type="hidden" name="menu_id" value="<?= (int) $menu['id'] ?>">
                                    <input type="number" name="amount" min="1" max="10000" value="1" required aria-label="Jumlah stok baru">
                                    <button type="submit" class="btn btn-primary btn-sm">Tambah</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
