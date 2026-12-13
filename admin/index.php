<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';

/* 

required variables for the front end

$total_products (int) — count from products
$pending_orders (int) — count of new/pending orders from orders
$total_messages (int) — count from contact_messages
$recent_orders (array) — associative array of recent orders (order_reference, customer_name, total_amount, status, created_at)

*/
require_role(['owner', 'employee']);
// total products
$sql = "SELECT COUNT(*) FROM products";
$stmt = $conn->query($sql);
$total_products = $stmt->fetchColumn();
//pending orders
$sql = "SELECT COUNT(*) FROM orders WHERE status = 'received' OR  is_notified = 0";
$stmt = $conn->query($sql);
$pending_orders = $stmt->fetchColumn();
//total messages
$sql = "SELECT COUNT(*) FROM contact_messages";
$stmt = $conn->query($sql);
$total_messages = $stmt->fetchColumn();
//recent_orders
// $sql = "SELECT order_id, order_reference, customer_name, total_amount, status, created_at FROM orders ORDER BY created_at DESC LIMIT 5";
$stmt = $conn->query($sql);
$recent_orders = $stmt->fetchAll();



//title
$page_title = 'Admin Dashboard | Dr. Yilma Agro-farm';

//(valid values: 'dashboard', 'products', 'orders', 'messages', 'users')
$current_page = 'dashboard'; 

//header nav
require_once '../includes/admin_header.php';

?>

    <!-- Welcome Banner -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <h1 class="h3 fw-bold text-agro-primary mb-1">Farm Operations Dashboard</h1>
            <p class="text-muted small mb-0">
                Welcome back, <?= htmlspecialchars($_SESSION['full_name'] ?? 'Staff') ?>. Here is today's overview.
            </p>
        </div>
        <a href="../index.php" target="_blank" class="btn btn-sm btn-outline-secondary">
            View Public Storefront &nearr;
        </a>
    </div>

    <!-- Summary Stat Cards -->
    <div class="row g-4 mb-5">
        <div class="col-12 col-md-4">
            <div class="agro-card p-4 h-100 d-flex flex-column justify-content-between">
                <div>
                    <span class="text-muted small fw-semibold text-uppercase">Catalogue</span>
                    <div class="display-6 fw-bold text-agro-primary my-2">
                        <?= (int)($total_products ?? 0) ?>
                    </div>
                    <p class="text-muted small mb-3">Total listed farm products</p>
                </div>
                <a href="products.php" class="btn btn-agro btn-sm align-self-start">Manage Products &rarr;</a>
            </div>
        </div>

        <div class="col-12 col-md-4">
            <div class="agro-card p-4 h-100 d-flex flex-column justify-content-between">
                <div>
                    <span class="text-muted small fw-semibold text-uppercase">Customer Orders</span>
                    <div class="display-6 fw-bold text-agro-primary my-2">
                        <?= (int)($pending_orders ?? 0) ?>
                    </div>
                    <p class="text-muted small mb-3">New / pending orders awaiting action</p>
                </div>
                <a href="orders.php" class="btn btn-agro btn-sm align-self-start">View Orders &rarr;</a>
            </div>
        </div>

        <div class="col-12 col-md-4">
            <div class="agro-card p-4 h-100 d-flex flex-column justify-content-between">
                <div>
                    <span class="text-muted small fw-semibold text-uppercase">Inquiries</span>
                    <div class="display-6 fw-bold text-agro-primary my-2">
                        <?= (int)($total_messages ?? 0) ?>
                    </div>
                    <p class="text-muted small mb-3">Customer contact messages received</p>
                </div>
                <a href="messages.php" class="btn btn-agro btn-sm align-self-start">Read Messages &rarr;</a>
            </div>
        </div>
    </div>

    <!-- Recent Orders Preview Table -->
    <div class="agro-card p-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h2 class="h5 fw-bold text-agro-primary mb-0">Recent Orders</h2>
            <a href="orders.php" class="small text-decoration-none fw-semibold text-agro-primary">View All &rarr;</a>
        </div>

        <?php if (empty($recent_orders)): ?>
            <p class="text-muted small mb-0 py-3 text-center">No customer orders placed yet.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th>Order Ref</th>
                            <th>Customer</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_orders as $order): ?>
                            <tr>
                                <td class="fw-semibold text-agro-primary">
                                    <?= htmlspecialchars($order['order_reference']) ?>
                                </td>
                                <td><?= htmlspecialchars($order['customer_name']) ?></td>
                                <td><?= number_format((float)$order['total_amount'], 2) ?> ETB</td>
                                <td>
                                    <span class="badge bg-secondary text-uppercase">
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
<?php require_once '../includes/admin_footer.php'; ?>