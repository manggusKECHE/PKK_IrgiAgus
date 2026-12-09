<?php
require_once __DIR__ . '/includes/config.php';

if (is_post()) {
    verify_csrf();
}

logout_user();
session_start();
flash('success', 'Anda telah keluar dari akun.');
redirect('login.php');
