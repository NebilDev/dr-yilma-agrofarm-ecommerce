<?php
$session_lifetime = 28800;
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.gc_maxlifetime', (string)$session_lifetime);
    session_set_cookie_params([
        'lifetime' => $session_lifetime,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

$cart_count = array_sum($_SESSION['cart'] ?? []);
$is_logged_in = isset($_SESSION['user_id'], $_SESSION['role']);
$user_role = $_SESSION['role'] ?? '';
$dashboard_link = in_array($user_role, ['owner', 'employee'], true) ? 'admin/index.php' : 'customer_dashboard.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="assets/favicon.png">
    <title><?= htmlspecialchars($page_title ?? 'Dr. Yilma Agro-farm') ?> | Dr. Yilma Agro-farm</title>
    <link rel="stylesheet" href="assets/bootstrap.min.css">
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="d-flex flex-column min-vh-100">

    <!-- Shared Public Navigation Bar -->
    <header class="bg-agro-primary text-white py-3 shadow-sm">
        <div class="container d-flex flex-wrap justify-content-between align-items-center gap-3">
            <a href="index.php" class="text-decoration-none">
                <img src="assets/logo2.png" width="180" alt="Dr. Yilma Agro-farm">
            </a>

            <nav class="d-flex flex-wrap align-items-center gap-3 gap-md-4 small fw-semibold">
                <a href="index.php"
                   class="<?= ($current_page ?? '') === 'store' ? 'text-white border-bottom border-2 pb-1' : 'agro-header-link' ?> text-decoration-none"
                   style="<?= ($current_page ?? '') === 'store' ? 'border-color: var(--agro-accent) !important;' : '' ?>">
                    Products
                </a>
                <a href="cart.php"
                   class="<?= ($current_page ?? '') === 'cart' ? 'text-white border-bottom border-2 pb-1' : 'agro-header-link' ?> text-decoration-none"
                   style="<?= ($current_page ?? '') === 'cart' ? 'border-color: var(--agro-accent) !important;' : '' ?>">
                    Cart
                    <?php if ($cart_count > 0): ?>
                        <span class="badge rounded-pill ms-1" style="background-color: var(--agro-accent); color: var(--agro-primary);">
                            <?= (int)$cart_count ?>
                        </span>
                    <?php endif; ?>
                </a>
                <a href="contact.php"
                   class="<?= ($current_page ?? '') === 'contact' ? 'text-white border-bottom border-2 pb-1' : 'agro-header-link' ?> text-decoration-none"
                   style="<?= ($current_page ?? '') === 'contact' ? 'border-color: var(--agro-accent) !important;' : '' ?>">
                    Contact Us
                </a>
                <?php if ($is_logged_in): ?>
                    <a href="<?= htmlspecialchars($dashboard_link) ?>"
                       class="<?= ($current_page ?? '') === 'dashboard' ? 'text-white border-bottom border-2 pb-1' : 'agro-header-link' ?> text-decoration-none"
                       style="<?= ($current_page ?? '') === 'dashboard' ? 'border-color: var(--agro-accent) !important;' : '' ?>">
                        <?= in_array($user_role, ['owner', 'employee'], true) ? 'Admin Portal' : 'My Orders' ?>
                    </a>
                <?php endif; ?>
            </nav>

            <div class="d-flex align-items-center gap-2 small">
                <?php if ($is_logged_in): ?>
                    <span class="d-none d-sm-inline me-2 fw-semibold">
                        Hi, <?= htmlspecialchars($_SESSION['full_name'] ?? 'User') ?>
                    </span>
                    <a href="logout.php" class="btn btn-sm btn-outline-light px-3">Logout</a>
                <?php else: ?>
                    <a href="login.php" class="btn btn-sm btn-outline-light px-3">Sign In</a>
                    <a href="register.php" class="btn btn-sm px-3 fw-semibold" style="background-color: var(--agro-accent); color: var(--agro-primary);">
                        Register
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <main class="container my-5 flex-grow-1">