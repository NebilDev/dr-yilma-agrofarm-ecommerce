<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="assets/favicon.png">
    <title><?= htmlspecialchars($page_title ?? 'Admin Portal') ?> | Dr. Yilma Agro-farm</title>
    <link rel="stylesheet" href="../assets/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body class="d-flex flex-column min-vh-100">

    <!-- Shared Staff Navigation Bar -->
    <header class="bg-agro-primary text-white py-3 shadow-sm">
        <div class="container d-flex flex-wrap justify-content-between align-items-center gap-3">
            <a href="index.php" class="text-decoration-none">
                <img src="../assets/logo2.png" width="180" alt="Dr. Yilma Agro-farm">
            </a> 

            <nav class="d-flex flex-wrap align-items-center gap-3 gap-md-4 small fw-semibold">
                <a href="index.php"
                   class="<?= ($current_page ?? '') === 'dashboard' ? 'text-white border-bottom border-2 pb-1' : 'agro-header-link' ?> text-decoration-none"
                   style="<?= ($current_page ?? '') === 'dashboard' ? 'border-color: var(--agro-accent) !important;' : '' ?>">
                    Dashboard
                </a>
                <a href="products.php"
                   class="<?= ($current_page ?? '') === 'products' ? 'text-white border-bottom border-2 pb-1' : 'agro-header-link' ?> text-decoration-none"
                   style="<?= ($current_page ?? '') === 'products' ? 'border-color: var(--agro-accent) !important;' : '' ?>">
                    Products
                </a>
                <a href="orders.php"
                   class="<?= ($current_page ?? '') === 'orders' ? 'text-white border-bottom border-2 pb-1' : 'agro-header-link' ?> text-decoration-none"
                   style="<?= ($current_page ?? '') === 'orders' ? 'border-color: var(--agro-accent) !important;' : '' ?>">
                    Orders
                </a>
                <a href="messages.php"
                   class="<?= ($current_page ?? '') === 'messages' ? 'text-white border-bottom border-2 pb-1' : 'agro-header-link' ?> text-decoration-none"
                   style="<?= ($current_page ?? '') === 'messages' ? 'border-color: var(--agro-accent) !important;' : '' ?>">
                    Messages
                </a>
                <a href="reports.php"
                   class="<?= ($current_page ?? '') === 'reports' ? 'text-white border-bottom border-2 pb-1' : 'agro-header-link' ?> text-decoration-none"
                   style="<?= ($current_page ?? '') === 'reports' ? 'border-color: var(--agro-accent) !important;' : '' ?>">
                    Reports
                </a>
                <?php if (($_SESSION['role'] ?? '') === 'owner'): ?>
                    <a href="users.php"
                       class="<?= ($current_page ?? '') === 'users' ? 'text-white border-bottom border-2 pb-1' : 'agro-header-link' ?> text-decoration-none"
                       style="<?= ($current_page ?? '') === 'users' ? 'border-color: var(--agro-accent) !important;' : '' ?>">
                        Manage Staff
                    </a>
                <?php endif; ?>
            </nav>

            <div class="d-flex align-items-center gap-3 small">
                <a href="../index.php" class="agro-header-link text-decoration-none d-none d-lg-inline">Storefront &nearr;</a>
                <div class="text-end d-none d-sm-block">
                    <div class="fw-semibold"><?= htmlspecialchars($_SESSION['full_name'] ?? 'Staff') ?></div>
                    <span class="badge rounded-pill text-uppercase" style="background-color: var(--agro-accent); color: var(--agro-primary); font-size: 0.7rem;">
                        <?= htmlspecialchars($_SESSION['role'] ?? '') ?>
                    </span>
                </div>
                <a href="../logout.php" class="btn btn-sm btn-outline-light px-3">Logout</a>
            </div>
        </div>
    </header>

    <!-- Main Page Container -->
    <main class="container my-5">