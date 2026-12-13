<?php
$home_url = str_contains($_SERVER['SCRIPT_NAME'], '/admin/') ? '../index.php' : 'index.php';
$dash_url = (($_SESSION['role'] ?? '') === 'customer')
    ? (str_contains($_SERVER['SCRIPT_NAME'], '/admin/') ? '../customer_dashboard.php' : 'customer_dashboard.php')
    : (str_contains($_SERVER['SCRIPT_NAME'], '/admin/') ? 'index.php' : 'admin/index.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>403 Access Denied | Dr. Yilma Agro-farm</title>
    <link rel="stylesheet" href="<?= str_contains($_SERVER['SCRIPT_NAME'], '/admin/') ? '../' : '' ?>assets/bootstrap.min.css">
    <link rel="stylesheet" href="<?= str_contains($_SERVER['SCRIPT_NAME'], '/admin/') ? '../' : '' ?>assets/style.css">
</head>
<body class="d-flex flex-column min-vh-100 bg-light">
    <main class="container my-auto py-5">
        <div class="row justify-content-center">
            <div class="col-12 col-md-7 col-lg-5">
                <div class="agro-card p-4 p-md-5 text-center">
                    <span class="badge bg-danger rounded-pill px-3 py-2 mb-3">Error 403</span>
                    <h1 class="h4 fw-bold text-agro-primary mb-2">Access Denied</h1>
                    <p class="text-muted small mb-4">
                        Your current account role (<strong><?= htmlspecialchars($_SESSION['role'] ?? 'guest') ?></strong>)
                        does not have permission to view this page.
                    </p>
                    <div class="d-flex justify-content-center gap-2">
                        <a href="<?= htmlspecialchars($dash_url) ?>" class="btn btn-agro btn-sm px-3">My Dashboard</a>
                        <a href="<?= htmlspecialchars($home_url) ?>" class="btn btn-outline-secondary btn-sm px-3">Storefront</a>
                    </div>
                </div>
            </div>
        </div>
    </main>
</body>
</html>