<?php
require_once 'config/database.php';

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

if (isset($_SESSION['user_id'], $_SESSION['role'])) {
    if (in_array($_SESSION['role'], ['owner', 'employee'], true)) {
        header('Location: admin/index.php');
    } else {
        header('Location: customer_dashboard.php');
    }
    exit;
}

$errors = [];
$full_name = '';
$email = '';
$phone = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if ($full_name === '' || mb_strlen($full_name) < 2) {
        $errors[] = 'Full name must be at least 2 characters.';
    }
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if ($phone === '' || mb_strlen($phone) < 7) {
        $errors[] = 'Please enter a valid phone number.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters long.';
    }
    if ($password !== $confirm_password) {
        $errors[] = 'Passwords do not match.';
    }

    if (empty($errors)) {
        $stmt = $conn->prepare("SELECT user_id FROM users WHERE email = :email LIMIT 1");
        $stmt->execute(['email' => $email]);
        if ($stmt->fetch()) {
            $errors[] = 'An account with this email address already exists.';
        } else {
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $insert = $conn->prepare(
                "INSERT INTO users (full_name, email, phone, password_hash, role, is_active)
                 VALUES (:full_name, :email, :phone, :password_hash, 'customer', 1)"
            );
            $insert->execute([
                'full_name'     => $full_name,
                'email'         => $email,
                'phone'         => $phone,
                'password_hash' => $password_hash,
            ]);

            header('Location: login.php?registered=1');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Account | Dr. Yilma Agro-farm</title>
    <link rel="stylesheet" href="assets/bootstrap.min.css">
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="d-flex flex-column min-vh-100">

    <!-- Minimal Brand Top Strip -->
    <header class="bg-agro-primary text-white py-3 shadow-sm">
        <div class="container d-flex justify-content-between align-items-center">
            <a href="index.php" class="text-decoration-none">
                <img src="assets/logo2.jfif" width="200" alt="Dr. Yilma Agro-farm">
            </a>
            <a href="index.php" class="agro-header-link text-decoration-none small">&larr; Back to Storefront</a>
        </div>
    </header>

    <!-- Centered Registration Card -->
    <main class="container my-auto py-5">
        <div class="row justify-content-center">
            <div class="col-12 col-sm-10 col-md-8 col-lg-6 col-xl-5">
                <div class="agro-card p-4 p-md-5">
                    <div class="text-center mb-4">
                        <span class="badge rounded-pill px-3 py-2 mb-2" style="background-color: var(--agro-primary);">
                            Customer Registration
                        </span>
                        <h1 class="h4 fw-bold text-agro-primary mb-1">Create Your Account</h1>
                        <p class="text-muted small mb-0">Register to order fresh farm products and track deliveries.</p>
                    </div>

                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger py-2 small" role="alert">
                            <ul class="mb-0 ps-3">
                                <?php foreach ($errors as $err): ?>
                                    <li><?= htmlspecialchars($err) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="register.php" data-validate="register" novalidate>
                        <div class="mb-3">
                            <label for="full_name" class="form-label small fw-semibold">Full Name</label>
                            <input
                                type="text"
                                class="form-control"
                                id="full_name"
                                name="full_name"
                                value="<?= htmlspecialchars($full_name) ?>"
                                placeholder="e.g., Selamawit Tadesse"
                                minlength="2"
                                required
                                autofocus
                            >
                            <div class="invalid-feedback">Please enter your full name (at least 2 characters).</div>
                        </div>

                        <div class="mb-3">
                            <label for="email" class="form-label small fw-semibold">Email Address</label>
                            <input
                                type="email"
                                class="form-control"
                                id="email"
                                name="email"
                                value="<?= htmlspecialchars($email) ?>"
                                placeholder="name@example.com"
                                required
                            >
                            <div class="invalid-feedback">Please enter a valid email address.</div>
                        </div>

                        <div class="mb-3">
                            <label for="phone" class="form-label small fw-semibold">Phone Number</label>
                            <input
                                type="tel"
                                class="form-control"
                                id="phone"
                                name="phone"
                                value="<?= htmlspecialchars($phone) ?>"
                                placeholder="+251 9XX XXX XXX"
                                minlength="7"
                                required
                            >
                            <div class="invalid-feedback">Please enter a valid phone number (at least 7 digits).</div>
                        </div>

                        <div class="mb-3">
                            <label for="password" class="form-label small fw-semibold">Password</label>
                            <input
                                type="password"
                                class="form-control"
                                id="password"
                                name="password"
                                placeholder="Minimum 8 characters"
                                minlength="8"
                                required
                            >
                            <div class="invalid-feedback">Password must be at least 8 characters.</div>
                        </div>

                        <div class="mb-4">
                            <label for="confirm_password" class="form-label small fw-semibold">Confirm Password</label>
                            <input
                                type="password"
                                class="form-control"
                                id="confirm_password"
                                name="confirm_password"
                                placeholder="Re-enter password"
                                minlength="8"
                                required
                            >
                            <div class="invalid-feedback">Passwords must match.</div>
                        </div>

                        <button type="submit" class="btn btn-agro w-100 py-2">
                            Create Account
                        </button>
                    </form>

                    <div class="text-center mt-4 pt-3 border-top">
                        <p class="text-muted small mb-0">
                            Already have an account?
                            <a href="login.php" class="fw-semibold text-agro-primary text-decoration-none">Sign in</a>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <footer class="text-center text-muted small py-3 border-top bg-white">
        &copy; <?= date('Y') ?> Dr. Yilma Agro-farm. All rights reserved.
    </footer>

    <script src="assets/app.js"></script>
</body>
</html>