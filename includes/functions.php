<?php
declare(strict_types=1);

function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function image_url(?string $image): string
{
    $image = trim((string) $image);

    if ($image === '') {
        return url('assets/img/t-bone-steak.jpg');
    }

    if (preg_match('#^https?://#i', $image)) {
        return $image;
    }

    return url($image);
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function post_value(string $key, string $default = ''): string
{
    $value = $_POST[$key] ?? $default;

    return is_string($value) ? trim($value) : $default;
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = [
        'type' => $type,
        'message' => $message,
    ];
}

function flashes(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);

    return is_array($messages) ? $messages : [];
}

function rupiah(int|float $amount): string
{
    return 'Rp ' . number_format((float) $amount, 0, ',', '.');
}

function tanggal_indo(string $datetime): string
{
    $time = strtotime($datetime);

    if ($time === false) {
        return $datetime;
    }

    $months = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
        5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
        9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];

    return date('d', $time) . ' ' . $months[(int) date('n', $time)] . ' ' . date('Y, H:i', $time);
}

function current_user(): ?array
{
    return isset($_SESSION['user']) && is_array($_SESSION['user']) ? $_SESSION['user'] : null;
}

function current_role(): string
{
    return current_user()['role'] ?? '';
}

function is_role(string ...$roles): bool
{
    return in_array(current_role(), $roles, true);
}

function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id' => (int) $user['id'],
        'name' => $user['name'],
        'username' => $user['username'],
        'role' => $user['role'],
    ];
    unset($_SESSION['cart']);
}

function logout_user(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }

    session_destroy();
}

function require_login(): void
{
    if (current_user() === null) {
        flash('error', 'Silakan masuk terlebih dahulu.');
        redirect('login.php');
    }
}

function require_role(array $roles): void
{
    require_login();

    if (!in_array(current_role(), $roles, true)) {
        flash('error', 'Anda tidak memiliki akses ke halaman tersebut.');
        redirect('dashboard.php');
    }
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $submitted = $_POST['csrf_token'] ?? '';

    if (!is_string($submitted) || !hash_equals(csrf_token(), $submitted)) {
        http_response_code(419);
        exit('Sesi formulir tidak valid. Muat ulang halaman lalu coba kembali.');
    }
}

function role_label(string $role): string
{
    return match ($role) {
        'admin' => 'Admin',
        'kasir' => 'Kasir',
        'pelanggan' => 'Pelanggan',
        default => ucfirst($role),
    };
}

function role_badge(string $role): string
{
    return '<span class="role-badge role-' . e($role) . '">' . e(role_label($role)) . '</span>';
}

function status_badge(string $status): string
{
    $class = match ($status) {
        'Menunggu' => 'waiting',
        'Diproses' => 'processing',
        'Selesai' => 'done',
        'Dibatalkan' => 'cancelled',
        default => 'neutral',
    };

    return '<span class="badge status-' . $class . '">' . e($status) . '</span>';
}

function payment_badge(string $status): string
{
    $class = $status === 'Sudah Dibayar' ? 'paid' : 'pending';

    return '<span class="badge payment-' . $class . '">' . e($status) . '</span>';
}

function stars_html(?int $rating): string
{
    $rating = max(0, min(5, (int) $rating));
    $html = '<span class="stars">';

    for ($index = 1; $index <= 5; $index++) {
        $html .= '<span class="' . ($index <= $rating ? 'filled' : 'empty') . '">&#9733;</span>';
    }

    return $html . '</span>';
}

function menu_has_steak_options(string $name): bool
{
    return stripos($name, 'steak') !== false;
}

function cart_items(): array
{
    return isset($_SESSION['cart']) && is_array($_SESSION['cart']) ? $_SESSION['cart'] : [];
}

function cart_key(int $menuId, string $doneness, string $sauce, string $topping, string $note): string
{
    return substr(hash('sha256', $menuId . '|' . $doneness . '|' . $sauce . '|' . $topping . '|' . $note), 0, 20);
}

function cart_add(array $menu, string $doneness, string $sauce, string $topping, string $note, int $qty = 1): bool
{
    if ($qty < 1) {
        return false;
    }

    $items = cart_items();
    $menuId = (int) $menu['id'];
    $key = cart_key($menuId, $doneness, $sauce, $topping, $note);
    $currentQty = isset($items[$key]) ? (int) $items[$key]['qty'] : 0;

    $menuQty = 0;

    foreach ($items as $item) {
        if ((int) $item['menu_id'] === $menuId) {
            $menuQty += (int) $item['qty'];
        }
    }

    if ($menuQty + $qty > (int) $menu['stock']) {
        return false;
    }

    if (isset($items[$key])) {
        $items[$key]['qty'] = $currentQty + $qty;
    } else {
        $items[$key] = [
            'menu_id' => (int) $menu['id'],
            'name' => $menu['name'],
            'price' => (int) $menu['price'],
            'image' => $menu['image'],
            'qty' => $qty,
            'doneness' => $doneness,
            'sauce' => $sauce,
            'topping' => $topping,
            'note' => $note,
        ];
    }

    $_SESSION['cart'] = $items;

    return true;
}

function cart_set_qty(string $key, int $qty): void
{
    $items = cart_items();

    if (!isset($items[$key])) {
        return;
    }

    if ($qty <= 0) {
        unset($items[$key]);
    } else {
        $items[$key]['qty'] = $qty;
    }

    $_SESSION['cart'] = $items;
}

function cart_remove(string $key): void
{
    $items = cart_items();
    unset($items[$key]);
    $_SESSION['cart'] = $items;
}

function cart_clear(): void
{
    unset($_SESSION['cart']);
}

function cart_total(): int
{
    $total = 0;

    foreach (cart_items() as $item) {
        $total += (int) $item['price'] * (int) $item['qty'];
    }

    return $total;
}

function cart_count(): int
{
    $count = 0;

    foreach (cart_items() as $item) {
        $count += (int) $item['qty'];
    }

    return $count;
}

function nav_icon(string $name): string
{
    $icons = [
        'home' => '<path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V21h14V9.5"/><path d="M9 21v-6h6v6"/>',
        'menu' => '<path d="M6 3v7a3 3 0 0 0 6 0V3"/><path d="M9 3v18"/><path d="M18 3c-2 2-3 5-3 8h4V3Z"/><path d="M19 11v10"/>',
        'cart' => '<circle cx="9" cy="20" r="1.5"/><circle cx="18" cy="20" r="1.5"/><path d="M3 4h2l2.4 10.2a2 2 0 0 0 2 1.6h8.9a2 2 0 0 0 2-1.6L22 7H6"/>',
        'checkout' => '<path d="M4 5h16v14H4z"/><path d="M4 10h16"/><path d="M8 15h4"/>',
        'history' => '<path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/><path d="M12 7v5l3 2"/>',
        'star' => '<path d="m12 3 2.8 5.7 6.2.9-4.5 4.4 1.1 6.2-5.6-2.9-5.6 2.9 1.1-6.2L3 9.6l6.2-.9L12 3Z"/>',
        'dish' => '<path d="M4 5h16M4 12h16M4 19h10"/>',
        'box' => '<path d="m3 7 9-4 9 4-9 4-9-4Z"/><path d="M3 12l9 4 9-4"/><path d="M3 17l9 4 9-4"/>',
        'report' => '<path d="M4 20V10"/><path d="M10 20V4"/><path d="M16 20v-7"/><path d="M22 20H2"/>',
        'users' => '<circle cx="9" cy="8" r="3"/><path d="M3 20c0-3.3 2.7-6 6-6s6 2.7 6 6"/><path d="M16 8a3 3 0 0 1 0 6"/><path d="M18 14.5c1.8.8 3 2.7 3 5.5"/>',
        'receipt' => '<path d="M6 3h12v18l-3-2-3 2-3-2-3 2V3Z"/><path d="M9 8h6"/><path d="M9 12h6"/><path d="M9 16h4"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'wallet' => '<path d="M4 6h14a2 2 0 0 1 2 2v10H4a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h12"/><path d="M16 12h4"/>',
    ];

    $content = $icons[$name] ?? $icons['menu'];

    return '<svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $content . '</svg>';
}
