<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';

require_role(['owner', 'employee']);

$is_owner = (($_SESSION['role'] ?? '') === 'owner');

// Operational metrics (shared by Owner and Employee)
$total_products = (int)$conn->query("SELECT COUNT(*) FROM products")->fetchColumn();
$pending_orders = (int)$conn->query("SELECT COUNT(*) FROM orders WHERE status IN ('received', 'confirmed', 'preparing')")->fetchColumn();
$unread_messages = (int)$conn->query("SELECT COUNT(*) FROM contact_messages WHERE is_read = 0")->fetchColumn();

// Recent orders joined with registered customer name
$stmt = $conn->query(
    "SELECT o.order_id, o.order_reference, o.total_amount, o.status, o.created_at, u.full_name AS customer_name
     FROM orders o
     INNER JOIN users u ON o.user_id = u.user_id
     ORDER BY o.created_at DESC
     LIMIT 5"
);
$recent_orders = $stmt->fetchAll();

// Owner-exclusive metrics
$total_revenue = 0.00;
$active_staff = 0;
$total_customers = 0;

if ($is_owner) {
    $total_revenue = (float)$conn->query(
        "SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE status != 'cancelled'"
    )->fetchColumn();

    $active_staff = (int)$conn->query(
        "SELECT COUNT(*) FROM users WHERE role IN ('owner', 'employee') AND is_active = 1"
    )->fetchColumn();

    $total_customers = (int)$conn->query(
        "SELECT COUNT(*) FROM users WHERE role = 'customer'"
    )->fetchColumn();
}

$page_title = $is_owner ? 'Owner Dashboard' : 'Employee Operations Dashboard';
$current_page = 'dashboard';

require_once '../includes/admin_header.php';
?>

    <!-- Welcome Banner -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <h1 class="h3 fw-bold text-agro-primary mb-1">
                <?= $is_owner ? 'Executive & Farm Operations Dashboard' : 'Employee Operations Dashboard' ?>
            </h1>
            <p class="text-muted small mb-0">
                Welcome back, <?= htmlspecialchars($_SESSION['full_name'] ?? 'Staff') ?>.
                <?= $is_owner ? 'Full farm revenue, staff, and daily operations overview.' : 'Daily inventory, order fulfillment, and customer inquiry queue.' ?>
            </p>
        </div>
        <div class="d-flex gap-2">
            <?php if ($is_owner): ?>
                <a href="reports.php" class="btn btn-agro btn-sm">Sales Reports &rarr;</a>
            <?php endif; ?>
            <a href="../index.php" target="_blank" class="btn btn-sm btn-outline-secondary">
                View Public Storefront &nearr;
            </a>
        </div>
    </div>

    <?php if ($is_owner): ?>
        <!-- Owner-Only Executive Metrics -->
        <div class="row g-4 mb-4">
            <div class="col-12 col-md-4">
                <div class="agro-card p-4 h-100 border-start border-4" style="border-color: var(--agro-primary) !important;">
                    <span class="text-muted small fw-semibold text-uppercase">Gross Revenue (Active Orders)</span>
                    <div class="h3 fw-bold text-agro-primary my-2">
                        <?= number_format($total_revenue, 2) ?> ETB
                    </div>
                    <p class="text-muted small mb-0">Excludes cancelled orders</p>
                </div>
            </div>

            <div class="col-12 col-md-4">
                <div class="agro-card p-4 h-100 border-start border-4" style="border-color: var(--agro-accent) !important;">
                    <span class="text-muted small fw-semibold text-uppercase">Active Farm Staff</span>
                    <div class="h3 fw-bold text-agro-primary my-2">
                        <?= $active_staff ?>
                    </div>
                    <a href="users.php" class="small fw-semibold text-agro-primary text-decoration-none">Manage Staff Accounts &rarr;</a>
                </div>
            </div>

            <div class="col-12 col-md-4">
                <div class="agro-card p-4 h-100 border-start border-4" style="border-color: var(--agro-primary) !important;">
                    <span class="text-muted small fw-semibold text-uppercase">Registered Customers</span>
                    <div class="h3 fw-bold text-agro-primary my-2">
                        <?= $total_customers ?>
                    </div>
                    <p class="text-muted small mb-0">Verified storefront accounts</p>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Daily Operations Stat Cards (Owner & Employee) -->
    <div class="row g-4 mb-5">
        <div class="col-12 col-md-4">
            <div class="agro-card p-4 h-100 d-flex flex-column justify-content-between">
                <div>
                    <span class="text-muted small fw-semibold text-uppercase">Catalogue</span>
                    <div class="display-6 fw-bold text-agro-primary my-2">
                        <?= $total_products ?>
                    </div>
                    <p class="text-muted small mb-3">Total listed farm products</p>
                </div>
                <a href="products.php" class="btn btn-agro btn-sm align-self-start">Manage Products &rarr;</a>
            </div>
        </div>

        <div class="col-12 col-md-4">
            <div class="agro-card p-4 h-100 d-flex flex-column justify-content-between">
                <div>
                    <span class="text-muted small fw-semibold text-uppercase">Active Orders</span>
                    <div class="display-6 fw-bold text-agro-primary my-2">
                        <?= $pending_orders ?>
                    </div>
                    <p class="text-muted small mb-3">Orders in received, confirmed, or preparing stage</p>
                </div>
                <a href="orders.php" class="btn btn-agro btn-sm align-self-start">Process Orders &rarr;</a>
            </div>
        </div>

        <div class="col-12 col-md-4">
            <div class="agro-card p-4 h-100 d-flex flex-column justify-content-between">
                <div>
                    <span class="text-muted small fw-semibold text-uppercase">Unread Inquiries</span>
                    <div class="display-6 fw-bold text-agro-primary my-2">
                        <?= $unread_messages ?>
                    </div>
                    <p class="text-muted small mb-3">New customer messages awaiting review</p>
                </div>
                <a href="messages.php" class="btn btn-agro btn-sm align-self-start">Read Messages &rarr;</a>
            </div>
        </div>
    </div>

    <!-- Recent Orders Preview Table -->
    <div class="agro-card p-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h2 class="h5 fw-bold text-agro-primary mb-0">Recent Customer Orders</h2>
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

<?php require_once '../includes/admin_footer.php'; ?>