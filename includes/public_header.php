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

    <!-- Shared Responsive Public Navigation Bar -->
    <header class="bg-agro-primary text-white shadow-sm sticky-top">
        <nav class="navbar navbar-expand-lg navbar-dark py-2 py-lg-3">
            <div class="container">
                <a href="index.php" class="navbar-brand text-decoration-none py-0">
                    <img src="assets/logo2.png" alt="Dr. Yilma Agro-farm" style="max-width: 175px; height: auto;">
                </a>

                <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#publicNavbar" aria-controls="publicNavbar" aria-expanded="false" aria-label="Toggle navigation">
                    <span class="navbar-toggler-icon"></span>
                </button>

                <div class="collapse navbar-collapse mt-3 mt-lg-0" id="publicNavbar">
                    <ul class="navbar-nav mx-auto mb-3 mb-lg-0 gap-lg-3 small fw-semibold">
                        <li class="nav-item">
                            <a href="index.php"
                               class="nav-link px-0 px-lg-2 <?= ($current_page ?? '') === 'store' ? 'text-white border-bottom border-2 d-inline-block' : 'agro-header-link' ?>"
                               style="<?= ($current_page ?? '') === 'store' ? 'border-color: var(--agro-accent) !important;' : '' ?>">
                                Products
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="cart.php"
                               class="nav-link px-0 px-lg-2 <?= ($current_page ?? '') === 'cart' ? 'text-white border-bottom border-2 d-inline-block' : 'agro-header-link' ?>"
                               style="<?= ($current_page ?? '') === 'cart' ? 'border-color: var(--agro-accent) !important;' : '' ?>">
                                Cart
                                <?php if ($cart_count > 0): ?>
                                    <span class="badge rounded-pill ms-1" style="background-color: var(--agro-accent); color: var(--agro-primary);">
                                        <?= (int)$cart_count ?>
                                    </span>
                                <?php endif; ?>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="contact.php"
                               class="nav-link px-0 px-lg-2 <?= ($current_page ?? '') === 'contact' ? 'text-white border-bottom border-2 d-inline-block' : 'agro-header-link' ?>"
                               style="<?= ($current_page ?? '') === 'contact' ? 'border-color: var(--agro-accent) !important;' : '' ?>">
                                Contact Us
                            </a>
                        </li>
                        <?php if ($is_logged_in): ?>
                            <li class="nav-item">
                                <a href="<?= htmlspecialchars($dashboard_link) ?>"
                                   class="nav-link px-0 px-lg-2 <?= ($current_page ?? '') === 'dashboard' ? 'text-white border-bottom border-2 d-inline-block' : 'agro-header-link' ?>"
                                   style="<?= ($current_page ?? '') === 'dashboard' ? 'border-color: var(--agro-accent) !important;' : '' ?>">
                                    <?= in_array($user_role, ['owner', 'employee'], true) ? 'Admin Portal' : 'My Orders' ?>
                                </a>
                            </li>
                        <?php endif; ?>
                    </ul>

                    <div class="d-flex flex-column flex-lg-row align-items-stretch align-items-lg-center gap-2 pt-3 pt-lg-0 small">
                        <?php if ($is_logged_in): ?>
                            <span class="text-white me-lg-2 fw-semibold mb-1 mb-lg-0">
                                Hi, <?= htmlspecialchars($_SESSION['full_name'] ?? 'User') ?>
                            </span>
                            <a href="logout.php" class="btn btn-sm btn-outline-light px-3 text-nowrap">Logout</a>
                        <?php else: ?>
                            <a href="login.php" class="btn btn-sm btn-outline-light px-3 text-nowrap">Sign In</a>
                            <a href="register.php" class="btn btn-sm px-3 fw-semibold text-nowrap" style="background-color: var(--agro-accent); color: var(--agro-primary);">
                                Register
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </nav>
    </header>

    <main class="container my-5 flex-grow-1">