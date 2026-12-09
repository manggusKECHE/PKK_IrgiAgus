<?php
require_once __DIR__ . '/includes/config.php';
require_role(['pelanggan']);

$user = current_user();

if (is_post()) {
    verify_csrf();

    $action = post_value('action');
    $orderId = (int) post_value('order_id');
    $rating = (int) post_value('rating');
    $note = mb_substr(post_value('note'), 0, 200);

    if ($action === 'rate' && $rating >= 1 && $rating <= 5) {
        $check = $pdo->prepare("SELECT id FROM orders WHERE id = ? AND user_id = ? AND status = 'Selesai' LIMIT 1");
        $check->execute([$orderId, $user['id']]);

        if ($check->fetch() !== false) {
            $update = $pdo->prepare('UPDATE orders SET rating = ?, rating_note = ? WHERE id = ?');
            $update->execute([$rating, $note !== '' ? $note : null, $orderId]);
            flash('success', 'Terima kasih, rating kamu sudah disimpan.');
        } else {
            flash('error', 'Pesanan tidak ditemukan atau belum selesai.');
        }
    } else {
        flash('error', 'Pilih jumlah bintang terlebih dahulu.');
    }

    redirect('rating.php');
}

$pageTitle = 'Rating';
$activeNav = 'rating';

$statement = $pdo->prepare("SELECT * FROM orders WHERE user_id = ? AND status = 'Selesai' ORDER BY created_at DESC, id DESC");
$statement->execute([$user['id']]);
$orders = $statement->fetchAll();

$itemStatement = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ? ORDER BY id ASC');

require __DIR__ . '/includes/header.php';
?>

<div class="page-head">
    <div>
        <span class="eyebrow">Masukanmu berarti</span>
        <h1>Beri rating</h1>
        <p>Bagikan pengalamanmu setelah menikmati hidangan dari dapur kami.</p>
    </div>
</div>

<?php if ($orders === []): ?>
    <div class="panel">
        <div class="empty-state">
            <span class="empty-icon"><?= nav_icon('star') ?></span>
            <h3>Belum ada pesanan selesai</h3>
            <p>Rating dapat diberikan setelah pesananmu berstatus selesai.</p>
            <a class="btn btn-primary" href="<?= url('history.php') ?>">Lihat riwayat</a>
        </div>
    </div>
<?php else: ?>
    <div class="order-stack">
        <?php foreach ($orders as $order): ?>
            <?php
            $itemStatement->execute([(int) $order['id']]);
            $orderItems = $itemStatement->fetchAll();
            $orderRating = $order['rating'] !== null ? (int) $order['rating'] : null;
            ?>
            <article class="order-card rating-card">
                <header class="order-card-head">
                    <div>
                        <span class="order-code"><?= e($order['order_code']) ?></span>
                        <span class="order-date"><?= tanggal_indo($order['created_at']) ?></span>
                    </div>
                    <?= status_badge($order['status']) ?>
                </header>

                <div class="rating-summary">
                    <div>
                        <span class="eyebrow">Pesanan</span>
                        <p><?= e(implode(', ', array_map(static fn (array $item): string => $item['menu_name'] . ' x' . $item['qty'], $orderItems))) ?></p>
                    </div>
                    <strong><?= rupiah((int) $order['total']) ?></strong>
                </div>

                <?php if ($orderRating !== null): ?>
                    <div class="rated-box">
                        <div>
                            <span>Rating kamu</span>
                            <?= stars_html($orderRating) ?>
                        </div>
                        <?php if (!empty($order['rating_note'])): ?>
                            <p><?= e($order['rating_note']) ?></p>
                        <?php endif; ?>
                    </div>

                    <details class="rating-edit">
                        <summary>Ubah rating</summary>
                        <form method="post" action="<?= url('rating.php') ?>" class="rating-form">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="rate">
                            <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">

                            <div class="star-picker" data-star-picker>
                                <?php for ($star = 1; $star <= 5; $star++): ?>
                                    <label class="star-option <?= $star <= $orderRating ? 'is-filled' : '' ?>">
                                        <input type="radio" name="rating" value="<?= $star ?>" <?= $star === $orderRating ? 'checked' : '' ?>>
                                        <span>&#9733;</span>
                                    </label>
                                <?php endfor; ?>
                            </div>

                            <input type="text" name="note" maxlength="200" placeholder="Catatan tambahan (opsional)" value="<?= e($order['rating_note'] ?? '') ?>">
                            <button type="submit" class="btn btn-primary btn-sm">Perbarui rating</button>
                        </form>
                    </details>
                <?php else: ?>
                    <form method="post" action="<?= url('rating.php') ?>" class="rating-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="rate">
                        <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">

                        <span class="form-label">Pilih rating</span>
                        <div class="star-picker" data-star-picker>
                            <?php for ($star = 1; $star <= 5; $star++): ?>
                                <label class="star-option">
                                    <input type="radio" name="rating" value="<?= $star ?>">
                                    <span>&#9733;</span>
                                </label>
                            <?php endfor; ?>
                        </div>

                        <div class="rating-form-row">
                            <input type="text" name="note" maxlength="200" placeholder="Tulis pengalamanmu (opsional)">
                            <button type="submit" class="btn btn-primary">Kirim rating</button>
                        </div>
                    </form>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
