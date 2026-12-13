<?php
require_once 'includes/auth_check.php';
require_once 'config/database.php';

require_role(['customer']);

$user_id = (int)$_SESSION['user_id'];

// Fetch customer profile
$user_stmt = $conn->prepare("SELECT full_name, email, phone, created_at FROM users WHERE user_id = :id LIMIT 1");
$user_stmt->execute(['id' => $user_id]);
$customer = $user_stmt->fetch();

// Fetch customer's orders
$orders_stmt = $conn->prepare(
    "SELECT order_id, order_reference, delivery_address, order_notes, total_amount, status, created_at
     FROM orders
     WHERE user_id = :user_id
     ORDER BY created_at DESC"
);
$orders_stmt->execute(['user_id' => $user_id]);
$orders = $orders_stmt->fetchAll();

// Fetch line items for this customer's orders
$order_items_map = [];
if (!empty($orders)) {
    $order_ids = array_column($orders, 'order_id');
    $placeholders = implode(',', array_fill(0, count($order_ids), '?'));
    $items_stmt = $conn->prepare(
        "SELECT oi.order_id, oi.quantity, oi.unit_price, p.name AS product_name, p.unit
         FROM order_items oi
         INNER JOIN products p ON oi.product_id = p.product_id
         WHERE oi.order_id IN ($placeholders)"
    );
    $items_stmt->execute($order_ids);
    foreach ($items_stmt->fetchAll() as $item) {
        $order_items_map[(int)$item['order_id']][] = $item;
    }
}

$total_orders = count($orders);
$active_orders = 0;
$total_spent = 0.00;
foreach ($orders as $o) {
    if (in_array($o['status'], ['received', 'confirmed', 'preparing'], true)) {
        $active_orders++;
    }
    if ($o['status'] !== 'cancelled') {
        $total_spent += (float)$o['total_amount'];
    }
}

$cart_count = array_sum($_SESSION['cart'] ?? []);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Dashboard | Dr. Yilma Agro-farm</title>
    <link rel="stylesheet" href="assets/bootstrap.min.css">
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="d-flex flex-column min-vh-100">

    <!-- Customer Navigation Bar -->
    <header class="bg-agro-primary text-white py-3 shadow-sm">
        <div class="container d-flex flex-wrap justify-content-between align-items-center gap-3">
            <a href="index.php" class="text-decoration-none">
                <img src="assets/logo2.jfif" width="180" alt="Dr. Yilma Agro-farm">
            </a>

            <nav class="d-flex flex-wrap align-items-center gap-3 gap-md-4 small fw-semibold">
                <a href="index.php" class="agro-header-link text-decoration-none">Storefront</a>
                <a href="cart.php" class="agro-header-link text-decoration-none">
                    Cart <?php if ($cart_count > 0): ?><span class="badge bg-warning text-dark"><?= $cart_count ?></span><?php endif; ?>
                </a>
                <a href="customer_dashboard.php" class="text-white border-bottom border-2 pb-1 text-decoration-none" style="border-color: var(--agro-accent) !important;">
                    My Orders
                </a>
                <a href="contact.php" class="agro-header-link text-decoration-none">Contact Us</a>
            </nav>

            <div class="d-flex align-items-center gap-3 small">
                <span class="d-none d-sm-inline fw-semibold"><?= htmlspecialchars($_SESSION['full_name'] ?? 'Customer') ?></span>
                <a href="logout.php" class="btn btn-sm btn-outline-light px-3">Logout</a>
            </div>
        </div>
    </header>

    <main class="container my-5">
        <!-- Welcome Banner -->
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
            <div>
                <h1 class="h3 fw-bold text-agro-primary mb-1">Welcome, <?= htmlspecialchars($customer['full_name'] ?? 'Customer') ?></h1>
                <p class="text-muted small mb-0">
                    <?= htmlspecialchars($customer['email'] ?? '') ?> &middot; <?= htmlspecialchars($customer['phone'] ?? '') ?>
                </p>
            </div>
            <a href="index.php" class="btn btn-agro btn-sm px-3">Browse Farm Products &rarr;</a>
        </div>

        <?php if (isset($_GET['order_placed'])): ?>
            <div class="alert alert-success py-2 small" role="alert">
                Order <strong><?= htmlspecialchars($_GET['order_placed']) ?></strong> has been placed! Our farm team will confirm your delivery shortly.
            </div>
        <?php endif; ?>

        <!-- Customer Summary Cards -->
        <div class="row g-4 mb-5">
            <div class="col-12 col-md-4">
                <div class="agro-card p-4 h-100">
                    <span class="text-muted small fw-semibold text-uppercase">Total Orders</span>
                    <div class="display-6 fw-bold text-agro-primary my-2"><?= $total_orders ?></div>
                    <p class="text-muted small mb-0">All orders placed on your account</p>
                </div>
            </div>

            <div class="col-12 col-md-4">
                <div class="agro-card p-4 h-100">
                    <span class="text-muted small fw-semibold text-uppercase">In Progress</span>
                    <div class="display-6 fw-bold text-agro-primary my-2"><?= $active_orders ?></div>
                    <p class="text-muted small mb-0">Orders currently being prepared or delivered</p>
                </div>
            </div>

            <div class="col-12 col-md-4">
                <div class="agro-card p-4 h-100">
                    <span class="text-muted small fw-semibold text-uppercase">Total Spent</span>
                    <div class="h3 fw-bold text-agro-primary my-2"><?= number_format($total_spent, 2) ?> ETB</div>
                    <p class="text-muted small mb-0">Completed & active farm orders</p>
                </div>
            </div>
        </div>

        <!-- Personal Order History -->
        <div class="agro-card p-4">
            <h2 class="h5 fw-bold text-agro-primary mb-3">My Order History</h2>

            <?php if (empty($orders)): ?>
                <div class="text-center py-4">
                    <p class="text-muted small mb-3">You haven't placed any farm orders yet.</p>
                    <a href="index.php" class="btn btn-agro btn-sm">Start Shopping</a>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th>Order Reference</th>
                                <th>Items Ordered</th>
                                <th>Delivery Address</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orders as $order): ?>
                                <?php $items = $order_items_map[(int)$order['order_id']] ?? []; ?>
                                <tr>
                                    <td class="fw-semibold text-agro-primary">
                                        <?= htmlspecialchars($order['order_reference']) ?>
                                    </td>
                                    <td>
                                        <ul class="list-unstyled mb-0">
                                            <?php foreach ($items as $it): ?>
                                                <li>
                                                    <?= (int)$it['quantity'] ?> &times; <?= htmlspecialchars($it['product_name']) ?>
                                                    <span class="text-muted">(<?= number_format((float)$it['unit_price'], 2) ?> ETB)</span>
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </td>
                                    <td><?= htmlspecialchars($order['delivery_address']) ?></td>
                                    <td class="fw-semibold"><?= number_format((float)$order['total_amount'], 2) ?> ETB</td>
                                    <td>
                                        <?php
                                        $badge = match ($order['status']) {
                                            'delivered' => 'bg-success',
                                            'cancelled' => 'bg-danger',
                                            'preparing', 'confirmed' => 'bg-primary',
                                            default => 'bg-warning text-dark',
                                        };
                                        ?>
                                        <span class="badge <?= $badge ?> text-uppercase">
                                            <?= htmlspecialchars($order['status']) ?>
                                        </span>
                                    </td>
                                    <td class="text-muted"><?= htmlspecialchars($order['created_at']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <footer class="text-center text-muted small py-3 border-top bg-white mt-auto">
        &copy; <?= date('Y') ?> Dr. Yilma Agro-farm. All rights reserved.
    </footer>

    <script src="assets/app.js"></script>
</body>
</html>