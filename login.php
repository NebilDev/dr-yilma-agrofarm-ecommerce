<?php
require_once '../config/database.php';

$error = '';

if(session_status() === PHP_SESSION_NONE) {
    session_start();
}
if(isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}
//login form
if($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    if($email === '') {
        $error = 'Email cannot be empty!';
    } elseif($password === '') {
        $error = 'password cannot be empty!';
    } else {
        $sql = "SELECT * FROM users WHERE email = :email LIMIT 1";
        $stmt = $conn->prepare($sql);
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch();

        if($user && (int)$user['is_active'] === 1 && password_verify($password, $user['password_hash'])){
            //if everything went well
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role'] = $user['role'];
            header('Location: index.php');
            exit;
        } else {
            $error = 'Invalid email or password';
        }
    }

}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Login | Dr. Yilma Agro-farm</title>
    <link rel="stylesheet" href="../assets/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body class="d-flex flex-column min-vh-100">

    <!-- Minimal Brand Top Strip -->
    <header class="bg-agro-primary text-white py-3 shadow-sm">
        <div class="container d-flex justify-content-between align-items-center">
            <span class="fw-bold fs-5 tracking-tight"><img src="../assets/logo2.jfif" width="200" alt=""></span>
            <a href="../index.php" class="agro-header-link text-decoration-none small">&larr; Back to Storefront</a>
        </div>
    </header>

    <!-- Centered Login Card -->
    <main class="container my-auto py-5">
        <div class="row justify-content-center">
            <div class="col-12 col-sm-10 col-md-7 col-lg-5 col-xl-4">
                <div class="agro-card p-4 p-md-5">
                    <div class="text-center mb-4">
                        <span class="badge rounded-pill px-3 py-2 mb-2" style="background-color: var(--agro-primary);">
                            Staff Portal
                        </span>
                        <h1 class="h4 fw-bold text-agro-primary mb-1">Welcome Back</h1>
                        <p class="text-muted small mb-0">Sign in to manage products, inventory, and customer orders.</p>
                    </div>

                    <?php if (!empty($error)): ?>
                        <div class="alert alert-danger py-2 small" role="alert">
                            <?= htmlspecialchars($error) ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="login.php" novalidate>
                        <div class="mb-3">
                            <label for="email" class="form-label small fw-semibold">Staff Email</label>
                            <input
                                type="email"
                                class="form-control"
                                id="email"
                                name="email"
                                value="<?= htmlspecialchars($email ?? '') ?>"
                                placeholder="name@dryilmaagro.com"
                                required
                                autofocus
                            >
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
                        </div>

                        <button type="submit" class="btn btn-agro w-100 py-2">
                            Sign In
                        </button>
                    </form>
                </div>

                <p class="text-center text-muted small mt-3 mb-0">
                    Authorized Dr. Yilma Agro-farm personnel only.
                </p>
            </div>
        </div>
    </main>

    <footer class="text-center text-muted small py-3 border-top bg-white">
        &copy; <?= date('Y') ?> Dr. Yilma Agro-farm. All rights reserved.
    </footer>

</body>
</html>