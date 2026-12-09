<?php
require_once __DIR__ . '/../includes/config.php';
require_role(['admin']);

function simpan_upload_foto(array $file): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Upload foto gagal. Silakan coba kembali.');
    }

    if (($file['size'] ?? 0) > 3 * 1024 * 1024) {
        throw new RuntimeException('Ukuran foto maksimal 3 MB.');
    }

    $extension = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
    $allowedMimes = ['image/jpeg', 'image/png', 'image/webp', 'image/avif'];
    $mime = '';

    if (function_exists('finfo_open')) {
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file($file['tmp_name']);
    }

    $isAvif = $extension === 'avif' && in_array($mime, ['image/avif', 'application/octet-stream', ''], true);

    if (!in_array($extension, ['jpg', 'jpeg', 'png', 'webp', 'avif'], true) || (!in_array($mime, $allowedMimes, true) && !$isAvif)) {
        throw new RuntimeException('Format foto harus JPG, PNG, WEBP, atau AVIF.');
    }

    $directory = dirname(__DIR__) . '/assets/uploads';

    if (!is_dir($directory) && !mkdir($directory, 0775, true)) {
        throw new RuntimeException('Folder upload tidak dapat dibuat.');
    }

    $filename = 'menu-' . bin2hex(random_bytes(10)) . '.' . $extension;

    if (!move_uploaded_file($file['tmp_name'], $directory . '/' . $filename)) {
        throw new RuntimeException('Foto gagal disimpan.');
    }

    return 'assets/uploads/' . $filename;
}

if (is_post()) {
    verify_csrf();

    $action = post_value('action');

    if ($action === 'save') {
        $id = (int) post_value('id');
        $name = post_value('name');
        $price = (int) post_value('price');
        $stock = (int) post_value('stock');
        $imageInput = post_value('image_url');

        try {
            if ($name === '' || $price <= 0 || $stock < 0) {
                throw new RuntimeException('Nama, harga, dan stok menu wajib diisi dengan benar.');
            }

            $uploaded = simpan_upload_foto($_FILES['image_file'] ?? []);

            if ($id > 0) {
                $existingStatement = $pdo->prepare('SELECT image FROM menus WHERE id = ? LIMIT 1');
                $existingStatement->execute([$id]);
                $existing = $existingStatement->fetch();

                if ($existing === false) {
                    throw new RuntimeException('Menu tidak ditemukan.');
                }

                $image = $existing['image'];

                if ($uploaded !== null) {
                    $image = $uploaded;
                } elseif ($imageInput !== '') {
                    $image = $imageInput;
                }

                $update = $pdo->prepare('UPDATE menus SET name = ?, price = ?, stock = ?, image = ? WHERE id = ?');
                $update->execute([$name, $price, $stock, $image, $id]);
                flash('success', 'Menu ' . $name . ' berhasil diperbarui.');
            } else {
                $image = $uploaded ?? ($imageInput !== '' ? $imageInput : 'assets/img/t-bone-steak.jpg');
                $insert = $pdo->prepare('INSERT INTO menus (name, price, stock, image) VALUES (?, ?, ?, ?)');
                $insert->execute([$name, $price, $stock, $image]);
                flash('success', 'Menu ' . $name . ' berhasil ditambahkan.');
            }
        } catch (Throwable $exception) {
            flash('error', $exception->getMessage());
        }

        redirect('admin/menu.php');
    }

    if ($action === 'delete') {
        $id = (int) post_value('id');
        $delete = $pdo->prepare('DELETE FROM menus WHERE id = ?');
        $delete->execute([$id]);
        flash('success', 'Menu berhasil dihapus.');
        redirect('admin/menu.php');
    }
}

$pageTitle = 'Kelola Menu';
$activeNav = 'admin-menu';
$menus = $pdo->query('SELECT * FROM menus ORDER BY id ASC')->fetchAll();

require __DIR__ . '/../includes/header.php';
?>

<div class="page-head">
    <div>
        <span class="eyebrow">Manajemen</span>
        <h1>Kelola menu</h1>
        <p>Tambah menu baru, ubah harga, perbarui stok, atau ganti foto menu.</p>
    </div>
    <button type="button" class="btn btn-primary" data-menu-modal>Tambah menu</button>
</div>

<section class="panel">
    <?php if ($menus === []): ?>
        <div class="empty-state">
            <span class="empty-icon"><?= nav_icon('dish') ?></span>
            <h3>Belum ada menu</h3>
            <p>Tambahkan menu pertama untuk mulai berjualan.</p>
            <button type="button" class="btn btn-primary" data-menu-modal>Tambah menu</button>
        </div>
    <?php else: ?>
        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Menu</th>
                        <th>Harga</th>
                        <th>Stok</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($menus as $menu): ?>
                        <?php
                        $menuData = [
                            'id' => (int) $menu['id'],
                            'name' => $menu['name'],
                            'price' => (int) $menu['price'],
                            'stock' => (int) $menu['stock'],
                            'image' => (string) $menu['image'],
                            'preview' => image_url($menu['image']),
                        ];
                        ?>
                        <tr>
                            <td>
                                <div class="table-menu">
                                    <img src="<?= e(image_url($menu['image'])) ?>" alt="<?= e($menu['name']) ?>">
                                    <div>
                                        <strong><?= e($menu['name']) ?></strong>
                                        <span>ID #<?= (int) $menu['id'] ?></span>
                                    </div>
                                </div>
                            </td>
                            <td class="cell-price"><?= rupiah((int) $menu['price']) ?></td>
                            <td>
                                <?php if ((int) $menu['stock'] <= 5): ?>
                                    <span class="badge status-waiting"><?= (int) $menu['stock'] ?> porsi</span>
                                <?php else: ?>
                                    <?= (int) $menu['stock'] ?> porsi
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="table-actions">
                                    <button type="button" class="btn btn-soft btn-sm" data-menu-modal data-menu="<?= e(json_encode($menuData, JSON_UNESCAPED_UNICODE)) ?>">Edit</button>
                                    <form method="post" action="<?= url('admin/menu.php') ?>" data-confirm="Hapus menu <?= e($menu['name']) ?>?">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int) $menu['id'] ?>">
                                        <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<div class="modal-overlay is-hidden" id="menuFormModal">
    <div class="modal" role="dialog" aria-modal="true" aria-labelledby="menuFormTitle">
        <button type="button" class="modal-close" data-close-menu-modal aria-label="Tutup">&times;</button>
        <span class="eyebrow">Data menu</span>
        <h2 id="menuFormTitle">Tambah menu</h2>
        <p class="modal-subtitle">Isi detail menu. Foto dapat menggunakan URL/path yang sudah ada atau unggahan baru.</p>

        <form method="post" action="<?= url('admin/menu.php') ?>" enctype="multipart/form-data" class="menu-form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" id="menuId" value="">

            <label for="menuName">Nama menu</label>
            <input type="text" id="menuName" name="name" placeholder="Contoh: Ribeye Steak" required>

            <div class="form-row">
                <div>
                    <label for="menuPrice">Harga</label>
                    <input type="number" id="menuPrice" name="price" min="1" placeholder="85000" required>
                </div>
                <div>
                    <label for="menuStock">Stok</label>
                    <input type="number" id="menuStock" name="stock" min="0" placeholder="20" required>
                </div>
            </div>

            <label for="menuImageUrl">URL foto (opsional)</label>
            <input type="text" id="menuImageUrl" name="image_url" placeholder="assets/img/t-bone-steak.jpg">

            <label for="menuImageFile">Atau unggah foto baru</label>
            <input type="file" id="menuImageFile" name="image_file" accept=".jpg,.jpeg,.png,.webp,.avif,image/*">

            <div class="image-preview">
                <img id="menuImagePreview" src="<?= url('assets/img/t-bone-steak.jpg') ?>" alt="Preview menu">
            </div>

            <div class="modal-actions">
                <button type="button" class="btn btn-outline" data-close-menu-modal>Batal</button>
                <button type="submit" class="btn btn-primary">Simpan menu</button>
            </div>
        </form>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
