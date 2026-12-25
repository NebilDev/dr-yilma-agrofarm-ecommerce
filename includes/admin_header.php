<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="../assets/favicon.png">
    <title><?= htmlspecialchars($page_title ?? 'Admin Portal') ?> | Dr. Yilma Agro-farm</title>
    <link rel="stylesheet" href="../assets/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body class="d-flex flex-column min-vh-100">

    <!-- Shared Responsive Staff Navigation Bar -->
    <header class="bg-agro-primary text-white shadow-sm sticky-top">
        <nav class="navbar navbar-expand-lg navbar-dark py-2 py-lg-3">
            <div class="container">
                <a href="index.php" class="navbar-brand text-decoration-none py-0">
                    <img src="../assets/logo2.png" alt="Dr. Yilma Agro-farm" style="max-width: 175px; height: auto;">
                </a>

                <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#adminNavbar" aria-controls="adminNavbar" aria-expanded="false" aria-label="Toggle admin navigation">
                    <span class="navbar-toggler-icon"></span>
                </button>

                <div class="collapse navbar-collapse mt-3 mt-lg-0" id="adminNavbar">
                    <ul class="navbar-nav mx-auto mb-3 mb-lg-0 gap-lg-3 small fw-semibold">
                        <li class="nav-item">
                            <a href="index.php"
                               class="nav-link px-0 px-lg-2 <?= ($current_page ?? '') === 'dashboard' ? 'text-white border-bottom border-2 d-inline-block' : 'agro-header-link' ?>"
                               style="<?= ($current_page ?? '') === 'dashboard' ? 'border-color: var(--agro-accent) !important;' : '' ?>">
                                Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="products.php"
                               class="nav-link px-0 px-lg-2 <?= ($current_page ?? '') === 'products' ? 'text-white border-bottom border-2 d-inline-block' : 'agro-header-link' ?>"
                               style="<?= ($current_page ?? '') === 'products' ? 'border-color: var(--agro-accent) !important;' : '' ?>">
                                Products
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="orders.php"
                               class="nav-link px-0 px-lg-2 <?= ($current_page ?? '') === 'orders' ? 'text-white border-bottom border-2 d-inline-block' : 'agro-header-link' ?>"
                               style="<?= ($current_page ?? '') === 'orders' ? 'border-color: var(--agro-accent) !important;' : '' ?>">
                                Orders
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="messages.php"
                               class="nav-link px-0 px-lg-2 <?= ($current_page ?? '') === 'messages' ? 'text-white border-bottom border-2 d-inline-block' : 'agro-header-link' ?>"
                               style="<?= ($current_page ?? '') === 'messages' ? 'border-color: var(--agro-accent) !important;' : '' ?>">
                                Messages
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="reports.php"
                               class="nav-link px-0 px-lg-2 <?= ($current_page ?? '') === 'reports' ? 'text-white border-bottom border-2 d-inline-block' : 'agro-header-link' ?>"
                               style="<?= ($current_page ?? '') === 'reports' ? 'border-color: var(--agro-accent) !important;' : '' ?>">
                                Reports
                            </a>
                        </li>
                        <?php if (($_SESSION['role'] ?? '') === 'owner'): ?>
                            <li class="nav-item">
                                <a href="users.php"
                                   class="nav-link px-0 px-lg-2 <?= ($current_page ?? '') === 'users' ? 'text-white border-bottom border-2 d-inline-block' : 'agro-header-link' ?>"
                                   style="<?= ($current_page ?? '') === 'users' ? 'border-color: var(--agro-accent) !important;' : '' ?>">
                                    Manage Staff
                                </a>
                            </li>
                        <?php endif; ?>
                   </ul>

                    <div class="d-flex flex-column flex-lg-row align-items-stretch align-items-lg-center gap-3 pt-3 pt-lg-0 small">
                        <div class="text-lg-end">
                            <div class="fw-semibold text-white"><?= htmlspecialchars($_SESSION['full_name'] ?? 'Staff') ?></div>
                            <span class="badge rounded-pill text-uppercase" style="background-color: var(--agro-accent); color: var(--agro-primary); font-size: 0.7rem;">
                                <?= htmlspecialchars($_SESSION['role'] ?? '') ?>
                            </span>
                        </div>
                        <a href="../logout.php" class="btn btn-sm btn-outline-light px-3 text-nowrap">Logout</a>
                    </div>
                </div>
            </div>
        </nav>
    </header>

    <!-- Main Page Container -->
    <main class="container my-5 flex-grow-1">