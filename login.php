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

function redirect_by_role(string $role): void {
    if (in_array($role, ['owner', 'employee'], true)) {
        header('Location: admin/index.php');
    } else {
        header('Location: customer_dashboard.php');
    }
    exit;
}

if (isset($_SESSION['user_id'], $_SESSION['role'])) {
    redirect_by_role($_SESSION['role']);
}

$error = '';
$info = '';
$email = '';

if (isset($_GET['registered'])) {
    $info = 'Account created successfully! Please sign in below.';
} elseif (isset($_GET['logged_out'])) {
    $info = 'You have been signed out safely.';
} elseif (isset($_GET['timeout'])) {
    $info = 'Your session expired due to inactivity. Please sign in again.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '') {
        $error = 'Email address is required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif ($password === '') {
        $error = 'Password is required.';
    } else {
        $sql = "SELECT user_id, full_name, password_hash, role, is_active FROM users WHERE email = :email LIMIT 1";
        $stmt = $conn->prepare($sql);
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch();

        if ($user && (int)$user['is_active'] === 1 && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int)$user['user_id'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['last_activity'] = time();

            redirect_by_role($user['role']);
        } else {
            $error = 'Invalid email or password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In | Dr. Yilma Agro-farm</title>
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

    <!-- Centered Login Card -->
    <main class="container my-auto py-5">
        <div class="row justify-content-center">
            <div class="col-12 col-sm-10 col-md-7 col-lg-5 col-xl-4">
                <div class="agro-card p-4 p-md-5">
                    <div class="text-center mb-4">
                        <span class="badge rounded-pill px-3 py-2 mb-2" style="background-color: var(--agro-primary);">
                            Account Portal
                        </span>
                        <h1 class="h4 fw-bold text-agro-primary mb-1">Welcome Back</h1>
                        <p class="text-muted small mb-0">Sign in to your Dr. Yilma Agro-farm account.</p>
                    </div>

                    <?php if ($info !== ''): ?>
                        <div class="alert alert-success py-2 small" role="alert">
                            <?= htmlspecialchars($info) ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($error !== ''): ?>
                        <div class="alert alert-danger py-2 small" role="alert">
                            <?= htmlspecialchars($error) ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="login.php" data-validate="login" novalidate>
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
                                autofocus
                            >
                            <div class="invalid-feedback">Please enter a valid email address.</div>
                        </div>

                        <div class="mb-4">
                            <label for="password" class="form-label small fw-semibold">Password</label>
                            <input
                                type="password"
                                class="form-control"
                                id="password"
                                name="password"
                                placeholder="••••••••"
                                required
                            >
                            <div class="invalid-feedback">Password is required.</div>
                        </div>

                        <button type="submit" class="btn btn-agro w-100 py-2">
                            Sign In
                        </button>
                    </form>

                    <div class="text-center mt-4 pt-3 border-top">
                        <p class="text-muted small mb-0">
                            New customer?
                            <a href="register.php" class="fw-semibold text-agro-primary text-decoration-none">Create an account</a>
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