<?php
require_once __DIR__ . '/includes/config.php';

if (current_user() !== null) {
    redirect('dashboard.php');
}

$authTitle = 'Masuk';
$error = '';
$oldUsername = '';
$oldRole = 'pelanggan';

if (is_post()) {
    verify_csrf();

    $oldUsername = post_value('username');
    $oldRole = post_value('role');
    $password = (string) ($_POST['password'] ?? '');

    if ($oldUsername === '' || $password === '' || !in_array($oldRole, ['admin', 'kasir', 'pelanggan'], true)) {
        $error = 'Username, password, dan hak akses wajib diisi dengan benar.';
    } else {
        $statement = $pdo->prepare('SELECT * FROM users WHERE username = ? LIMIT 1');
        $statement->execute([$oldUsername]);
        $user = $statement->fetch();

        if ($user === false || !password_verify($password, $user['password']) || $user['role'] !== $oldRole) {
            $error = 'Username, password, atau hak akses tidak sesuai.';
        } else {
            login_user($user);
            flash('success', 'Selamat datang kembali, ' . $user['name'] . '.');
            redirect('dashboard.php');
        }
    }
}

require __DIR__ . '/includes/auth_top.php';
?>
            <span class="eyebrow">Selamat datang kembali</span>
            <h2>Masuk ke akun</h2>
            <p class="auth-subtitle">Pesan steak favoritmu, pantau pesanan, dan kelola restoran dalam satu tempat.</p>

            <?php if ($error !== ''): ?>
                <div class="form-alert"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="post" class="auth-form">
                <?= csrf_field() ?>

                <label for="username">Username</label>
                <input type="text" id="username" name="username" value="<?= e($oldUsername) ?>" placeholder="Masukkan username" autocomplete="username" required>

                <label for="password">Password</label>
                <input type="password" id="password" name="password" placeholder="Masukkan password" autocomplete="current-password" required>

                <label for="role">Masuk sebagai</label>
                <select id="role" name="role" required>
                    <option value="pelanggan" <?= $oldRole === 'pelanggan' ? 'selected' : '' ?>>Pelanggan</option>
                    <option value="kasir" <?= $oldRole === 'kasir' ? 'selected' : '' ?>>Kasir</option>
                    <option value="admin" <?= $oldRole === 'admin' ? 'selected' : '' ?>>Admin</option>
                </select>

                <button type="submit" class="btn btn-primary btn-block">Masuk</button>
            </form>

            <p class="auth-switch">Belum punya akun?</p>
            <a class="btn btn-soft btn-block" href="<?= url('register.php') ?>">Daftar sebagai pelanggan</a>

            <details class="demo-accounts">
                <summary>Akun demo</summary>
                <div class="demo-list">
                    <div><span>Admin</span><code>admin / admin123</code></div>
                    <div><span>Kasir</span><code>kasir / kasir123</code></div>
                    <div><span>Pelanggan</span><code>pelanggan / pelanggan123</code></div>
                </div>
            </details>
<?php require __DIR__ . '/includes/auth_bottom.php'; ?>
