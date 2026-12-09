<?php
require_once __DIR__ . '/../includes/config.php';
require_role(['admin']);

$user = current_user();

if (is_post()) {
    verify_csrf();

    $action = post_value('action');

    if ($action === 'create') {
        $name = post_value('name');
        $username = post_value('username');
        $password = (string) ($_POST['password'] ?? '');
        $role = post_value('role');

        if ($name === '' || $username === '') {
            flash('error', 'Nama dan username wajib diisi.');
        } elseif (!preg_match('/^[a-zA-Z0-9._]{3,30}$/', $username)) {
            flash('error', 'Username minimal 3 karakter dan hanya boleh berisi huruf, angka, titik, atau garis bawah.');
        } elseif (strlen($password) < 6) {
            flash('error', 'Password minimal 6 karakter.');
        } elseif (!in_array($role, ['admin', 'kasir', 'pelanggan'], true)) {
            flash('error', 'Hak akses tidak valid.');
        } else {
            $check = $pdo->prepare('SELECT id FROM users WHERE username = ? LIMIT 1');
            $check->execute([$username]);

            if ($check->fetch() !== false) {
                flash('error', 'Username sudah digunakan.');
            } else {
                $insert = $pdo->prepare('INSERT INTO users (name, username, password, role) VALUES (?, ?, ?, ?)');
                $insert->execute([$name, $username, password_hash($password, PASSWORD_DEFAULT), $role]);
                flash('success', 'Akun ' . $name . ' berhasil dibuat.');
            }
        }

        redirect('admin/users.php');
    }

    if ($action === 'delete') {
        $targetId = (int) post_value('id');

        if ($targetId === (int) $user['id']) {
            flash('error', 'Anda tidak dapat menghapus akun sendiri.');
            redirect('admin/users.php');
        }

        $targetStatement = $pdo->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
        $targetStatement->execute([$targetId]);
        $target = $targetStatement->fetch();

        if ($target === false) {
            flash('error', 'Akun tidak ditemukan.');
        } elseif ($target['role'] === 'admin') {
            $adminCount = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();

            if ($adminCount <= 1) {
                flash('error', 'Akun admin terakhir tidak dapat dihapus.');
                redirect('admin/users.php');
            }

            $delete = $pdo->prepare('DELETE FROM users WHERE id = ?');
            $delete->execute([$targetId]);
            flash('success', 'Akun ' . $target['name'] . ' berhasil dihapus.');
        } else {
            $delete = $pdo->prepare('DELETE FROM users WHERE id = ?');
            $delete->execute([$targetId]);
            flash('success', 'Akun ' . $target['name'] . ' berhasil dihapus.');
        }

        redirect('admin/users.php');
    }
}

$pageTitle = 'Kelola Pengguna';
$activeNav = 'admin-users';
$users = $pdo->query('SELECT * FROM users ORDER BY id ASC')->fetchAll();
$adminCount = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();

require __DIR__ . '/../includes/header.php';
?>

<div class="page-head">
    <div>
        <span class="eyebrow">Akses &amp; akun</span>
        <h1>Kelola pengguna</h1>
        <p>Tambahkan akun kasir atau admin baru dan kelola akses yang sudah ada.</p>
    </div>
</div>

<div class="content-grid">
    <section class="panel">
        <div class="panel-head">
            <div>
                <span class="eyebrow">Daftar akun</span>
                <h2>Semua pengguna</h2>
            </div>
            <span class="panel-count"><?= count($users) ?> akun</span>
        </div>

        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Username</th>
                        <th>Hak akses</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $account): ?>
                        <tr>
                            <td>
                                <strong><?= e($account['name']) ?></strong>
                                <span class="cell-sub">Dibuat <?= tanggal_indo($account['created_at']) ?></span>
                            </td>
                            <td><?= e($account['username']) ?></td>
                            <td><?= role_badge($account['role']) ?></td>
                            <td>
                                <?php if ((int) $account['id'] === (int) $user['id']): ?>
                                    <span class="badge status-done">Akun Anda</span>
                                <?php elseif ($account['role'] === 'admin' && $adminCount <= 1): ?>
                                    <span class="muted">Admin terakhir</span>
                                <?php else: ?>
                                    <form method="post" action="<?= url('admin/users.php') ?>" data-confirm="Hapus akun <?= e($account['name']) ?>?">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int) $account['id'] ?>">
                                        <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="panel">
        <div class="panel-head">
            <div>
                <span class="eyebrow">Akun baru</span>
                <h2>Tambah pengguna</h2>
            </div>
        </div>

        <form method="post" action="<?= url('admin/users.php') ?>" class="user-form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="create">

            <label for="userName">Nama lengkap</label>
            <input type="text" id="userName" name="name" placeholder="Nama pengguna" required>

            <label for="userUsername">Username</label>
            <input type="text" id="userUsername" name="username" placeholder="username" autocomplete="off" required>

            <label for="userPassword">Password</label>
            <input type="password" id="userPassword" name="password" placeholder="Minimal 6 karakter" autocomplete="new-password" required>

            <label for="userRole">Hak akses</label>
            <select id="userRole" name="role" required>
                <option value="kasir">Kasir</option>
                <option value="admin">Admin</option>
                <option value="pelanggan">Pelanggan</option>
            </select>

            <button type="submit" class="btn btn-primary btn-block">Tambah pengguna</button>
        </form>
    </section>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
