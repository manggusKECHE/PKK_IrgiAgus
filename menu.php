<?php
require_once __DIR__ . '/includes/config.php';
require_role(['pelanggan']);

$pageTitle = 'Daftar Menu';
$activeNav = 'menu';
$menus = $pdo->query('SELECT * FROM menus ORDER BY name ASC')->fetchAll();

require __DIR__ . '/includes/header.php';
?>

<div class="page-head">
    <div>
        <span class="eyebrow">Pilih favoritmu</span>
        <h1>Daftar menu steak</h1>
        <p>Atur tingkat kematangan, saus, dan catatan khusus sebelum masuk ke keranjang.</p>
    </div>
    <div class="page-head-actions">
        <input type="search" class="search-input" placeholder="Cari menu..." data-menu-search aria-label="Cari menu">
        <a class="btn btn-outline" href="<?= url('cart.php') ?>">Keranjang (<?= cart_count() ?>)</a>
    </div>
</div>

<?php if ($menus === []): ?>
    <div class="panel">
        <div class="empty-state">
            <span class="empty-icon"><?= nav_icon('menu') ?></span>
            <h3>Menu belum tersedia</h3>
            <p>Admin belum menambahkan menu. Silakan kembali lagi nanti.</p>
        </div>
    </div>
<?php else: ?>
    <div class="menu-grid" data-menu-grid>
        <?php foreach ($menus as $menu): ?>
            <?php $isSteak = menu_has_steak_options($menu['name']); ?>
            <article class="menu-card" data-menu-card data-name="<?= e(mb_strtolower($menu['name'])) ?>">
                <div class="menu-card-media">
                    <img src="<?= e(image_url($menu['image'])) ?>" alt="<?= e($menu['name']) ?>" loading="lazy">
                    <span class="menu-tag"><?= $isSteak ? 'Steak' : 'Spesial' ?></span>
                    <?php if ((int) $menu['stock'] <= 0): ?>
                        <span class="menu-soldout">Stok habis</span>
                    <?php endif; ?>
                </div>
                <div class="menu-card-body">
                    <div class="menu-card-head">
                        <h3><?= e($menu['name']) ?></h3>
                        <span class="price"><?= rupiah((int) $menu['price']) ?></span>
                    </div>
                    <p class="menu-stock <?= (int) $menu['stock'] <= 5 ? 'low' : '' ?>">
                        <?= (int) $menu['stock'] > 0 ? 'Tersedia ' . (int) $menu['stock'] . ' porsi' : 'Sedang tidak tersedia' ?>
                    </p>
                    <button
                        type="button"
                        class="btn btn-primary btn-block"
                        data-open-steak
                        data-menu-id="<?= (int) $menu['id'] ?>"
                        data-menu-name="<?= e($menu['name']) ?>"
                        data-is-steak="<?= $isSteak ? '1' : '0' ?>"
                        data-stock="<?= (int) $menu['stock'] ?>"
                        <?= (int) $menu['stock'] <= 0 ? 'disabled' : '' ?>
                    >
                        <?= (int) $menu['stock'] > 0 ? 'Pilih menu' : 'Stok habis' ?>
                    </button>
                </div>
            </article>
        <?php endforeach; ?>
    </div>

    <div class="menu-note">
        <strong>Paket lengkap setiap porsi:</strong> steak pilihan, kentang goreng, sayuran segar, dan saus signature. Untuk menu non-steak, pilihan topping akan ditampilkan otomatis.
    </div>
<?php endif; ?>

<div class="modal-overlay is-hidden" id="steakModal">
    <div class="modal" role="dialog" aria-modal="true" aria-labelledby="steakModalTitle">
        <button type="button" class="modal-close" data-close-modal aria-label="Tutup">&times;</button>
        <span class="eyebrow">Kustomisasi pesanan</span>
        <h2 id="steakModalTitle">Pilih steak Anda</h2>
        <p class="modal-subtitle"><strong id="selectedSteakName">Steak</strong> &middot; sesuaikan sebelum ditambahkan ke keranjang.</p>

        <form method="post" action="<?= url('cart.php') ?>" id="steakForm">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add">
            <input type="hidden" name="menu_id" id="steakMenuId" value="">

            <div class="option-group" data-steak-only>
                <span class="form-label">Tingkat kematangan</span>
                <div class="option-grid">
                    <label class="option-card">
                        <input type="radio" name="doneness" value="Rare">
                        <span>Rare</span>
                    </label>
                    <label class="option-card">
                        <input type="radio" name="doneness" value="Medium Rare">
                        <span>Medium Rare</span>
                    </label>
                    <label class="option-card">
                        <input type="radio" name="doneness" value="Medium" checked>
                        <span>Medium</span>
                    </label>
                    <label class="option-card">
                        <input type="radio" name="doneness" value="Medium Well">
                        <span>Medium Well</span>
                    </label>
                    <label class="option-card">
                        <input type="radio" name="doneness" value="Well Done">
                        <span>Well Done</span>
                    </label>
                </div>
            </div>

            <div class="option-group" data-steak-only>
                <span class="form-label">Pilih saus steak</span>
                <div class="option-grid">
                    <label class="option-card">
                        <input type="radio" name="sauce" value="Black Pepper" checked>
                        <span>Black Pepper</span>
                    </label>
                    <label class="option-card">
                        <input type="radio" name="sauce" value="Mushroom">
                        <span>Mushroom</span>
                    </label>
                    <label class="option-card">
                        <input type="radio" name="sauce" value="BBQ">
                        <span>BBQ</span>
                    </label>
                    <label class="option-card">
                        <input type="radio" name="sauce" value="Cheese">
                        <span>Cheese</span>
                    </label>
                    <label class="option-card">
                        <input type="radio" name="sauce" value="Tanpa Saus">
                        <span>Tanpa saus</span>
                    </label>
                </div>
            </div>

            <div class="option-group is-hidden" data-dessert-only>
                <span class="form-label">Pilih topping</span>
                <div class="option-grid">
                    <label class="option-card">
                        <input type="radio" name="topping" value="Cokelat" checked>
                        <span>Cokelat</span>
                    </label>
                    <label class="option-card">
                        <input type="radio" name="topping" value="Stroberi">
                        <span>Stroberi</span>
                    </label>
                    <label class="option-card">
                        <input type="radio" name="topping" value="Oreo">
                        <span>Oreo</span>
                    </label>
                    <label class="option-card">
                        <input type="radio" name="topping" value="Tanpa Topping">
                        <span>Tanpa topping</span>
                    </label>
                </div>
            </div>

            <div class="form-row">
                <div class="option-group">
                    <label class="form-label" for="steakQty">Jumlah</label>
                    <input type="number" id="steakQty" name="qty" value="1" min="1" step="1" required>
                </div>
                <div class="option-group modal-note">
                    <label class="form-label" for="steakNote">Catatan tambahan</label>
                    <textarea id="steakNote" name="note" maxlength="200" placeholder="Contoh: tanpa sayur, saus dipisah..."></textarea>
                </div>
            </div>

            <div class="modal-actions">
                <button type="button" class="btn btn-outline" data-close-modal>Batal</button>
                <button type="submit" class="btn btn-primary">Tambah ke keranjang</button>
            </div>
        </form>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
