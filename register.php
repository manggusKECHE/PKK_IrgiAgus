<?php
require_once __DIR__ . '/includes/config.php';

if (current_user() !== null) {
    redirect('dashboard.php');
}

$authTitle = 'Daftar';
$error = '';
$oldName = '';
$oldUsername = '';

if (is_post()) {
    verify_csrf();

    $oldName = post_value('name');
    $oldUsername = post_value('username');
    $password = (string) ($_POST['password'] ?? '');
    $passwordConfirm = (string) ($_POST['password_confirm'] ?? '');

    if ($oldName === '' || $oldUsername === '') {
        $error = 'Nama lengkap dan username wajib diisi.';
    } elseif (!preg_match('/^[a-zA-Z0-9._]{3,30}$/', $oldUsername)) {
        $error = 'Username minimal 3 karakter dan hanya boleh berisi huruf, angka, titik, atau garis bawah.';
    } elseif (strlen($password) < 6) {
        $error = 'Password minimal 6 karakter.';
    } elseif ($password !== $passwordConfirm) {
        $error = 'Konfirmasi password tidak cocok.';
    } else {
        $statement = $pdo->prepare('SELECT id FROM users WHERE username = ? LIMIT 1');
        $statement->execute([$oldUsername]);

        if ($statement->fetch() !== false) {
            $error = 'Username sudah digunakan. Silakan pilih username lain.';
        } else {
            $insert = $pdo->prepare('INSERT INTO users (name, username, password, role) VALUES (?, ?, ?, ?)');
            $insert->execute([
                $oldName,
                $oldUsername,
                password_hash($password, PASSWORD_DEFAULT),
                'pelanggan',
            ]);

            flash('success', 'Registrasi berhasil. Silakan masuk dengan akun baru Anda.');
            redirect('login.php');
        }
    }
}

require __DIR__ . '/includes/auth_top.php';
?>
            <span class="eyebrow">Akun pelanggan</span>
            <h2>Buat akun baru</h2>
            <p class="auth-subtitle">Daftar sekali untuk memesan steak favorit dan menyimpan riwayat pesananmu.</p>

            <?php if ($error !== ''): ?>
                <div class="form-alert"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="post" class="auth-form">
                <?= csrf_field() ?>

                <label for="name">Nama lengkap</label>
                <input type="text" id="name" name="name" value="<?= e($oldName) ?>" placeholder="Contoh: Agus Pratama" autocomplete="name" required>

                <label for="username">Username</label>
                <input type="text" id="username" name="username" value="<?= e($oldUsername) ?>" placeholder="Contoh: agus.pratama" autocomplete="username" required>

                <label for="password">Password</label>
                <input type="password" id="password" name="password" placeholder="Minimal 6 karakter" autocomplete="new-password" required>

                <label for="password_confirm">Konfirmasi password</label>
                <input type="password" id="password_confirm" name="password_confirm" placeholder="Ulangi password" autocomplete="new-password" required>

                <button type="submit" class="btn btn-primary btn-block">Daftar</button>
            </form>

            <p class="auth-switch">Sudah punya akun?</p>
            <a class="btn btn-soft btn-block" href="<?= url('login.php') ?>">Kembali ke halaman masuk</a>
<?php require __DIR__ . '/includes/auth_bottom.php'; ?>
