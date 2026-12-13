<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';

require_role(['owner', 'employee']);

$error = '';
$success = '';

// Handle Order Status Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_status') {
    $order_id = (int)($_POST['order_id'] ?? 0);
    $status = trim($_POST['status'] ?? '');
    $valid_statuses = ['received', 'confirmed', 'preparing', 'delivered', 'cancelled'];

    if ($order_id <= 0 || !in_array($status, $valid_statuses, true)) {
        $error = 'Invalid order or status selected.';
    } else {
        $stmt = $conn->prepare(
            "UPDATE orders
             SET status = :status, is_notified = 1
             WHERE order_id = :id"
        );
        $stmt->execute([
            'status' => $status,
            'id'     => $order_id,
        ]);
        $success = 'Order status updated to "' . ucfirst($status) . '".';
    }
}

// Filters & Pagination
$search = trim($_GET['q'] ?? '');
$filter_status = trim($_GET['status'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$per_page = 10;

$where = [];
$params = [];

if ($search !== '') {
    $where[] = "(o.order_reference LIKE :search OR u.full_name LIKE :search OR u.phone LIKE :search)";
    $params['search'] = '%' . $search . '%';
}
if (in_array($filter_status, ['received', 'confirmed', 'preparing', 'delivered', 'cancelled'], true)) {
    $where[] = "o.status = :status";
    $params['status'] = $filter_status;
}

$where_sql = !empty($where) ? ('WHERE ' . implode(' AND ', $where)) : '';

$count_stmt = $conn->prepare(
    "SELECT COUNT(*)
     FROM orders o
     INNER JOIN users u ON o.user_id = u.user_id
     $where_sql"
);
$count_stmt->execute($params);
$total_rows = (int)$count_stmt->fetchColumn();
$total_pages = max(1, (int)ceil($total_rows / $per_page));
$page = min($page, $total_pages);
$offset = ($page - 1) * $per_page;

$sql = "SELECT o.*, u.full_name AS customer_name, u.phone AS customer_phone, u.email AS customer_email
        FROM orders o
        INNER JOIN users u ON o.user_id = u.user_id
        $where_sql
        ORDER BY o.created_at DESC
        LIMIT :limit OFFSET :offset";
$stmt = $conn->prepare($sql);
foreach ($params as $key => $val) {
    $stmt->bindValue(':' . $key, $val);
}
$stmt->bindValue(':limit', $per_page, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$orders = $stmt->fetchAll();

// Fetch line items for displayed orders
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
    foreach ($items_stmt->fetchAll() as $it) {
        $order_items_map[(int)$it['order_id']][] = $it;
    }
}

$page_title = 'Manage Orders';
$current_page = 'orders';
require_once '../includes/admin_header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h1 class="h3 fw-bold text-agro-primary mb-1">Customer Orders</h1>
        <p class="text-muted small mb-0">Review incoming orders, delivery details, and update fulfillment stages.</p>
    </div>
</div>

<?php if ($success !== ''): ?>
    <div class="alert alert-success py-2 small" role="alert">
        <?= htmlspecialchars($success) ?>
    </div>
<?php endif; ?>

<?php if ($error !== ''): ?>
    <div class="alert alert-danger py-2 small" role="alert">
        <?= htmlspecialchars($error) ?>
    </div>
<?php endif; ?>

<div class="agro-card p-4">
    <!-- Search & Filter Bar -->
    <form method="GET" action="orders.php" class="row g-2 mb-4">
        <div class="col-12 col-md-5">
            <input type="text" name="q" class="form-control form-control-sm"
                   value="<?= htmlspecialchars($search) ?>" placeholder="Search order ref, customer name, or phone...">
        </div>
        <div class="col-8 col-md-4">
            <select name="status" class="form-select form-select-sm">
                <option value="">All Order Statuses</option>
                <option value="received" <?= $filter_status === 'received' ? 'selected' : '' ?>>Received</option>
                <option value="confirmed" <?= $filter_status === 'confirmed' ? 'selected' : '' ?>>Confirmed</option>
                <option value="preparing" <?= $filter_status === 'preparing' ? 'selected' : '' ?>>Preparing</option>
                <option value="delivered" <?= $filter_status === 'delivered' ? 'selected' : '' ?>>Delivered</option>
                <option value="cancelled" <?= $filter_status === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
            </select>
        </div>
        <div class="col-4 col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-agro btn-sm flex-grow-1">Filter</button>
            <a href="orders.php" class="btn btn-outline-secondary btn-sm">Reset</a>
        </div>
    </form>

    <?php if (empty($orders)): ?>
        <p class="text-muted small text-center py-4 mb-0">No customer orders match your filter.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th>Order Ref &amp; Date</th>
                        <th>Customer &amp; Delivery</th>
                        <th>Items Ordered</th>
                        <th>Total</th>
                        <th>Fulfillment Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $order): ?>
                        <?php $items = $order_items_map[(int)$order['order_id']] ?? []; ?>
                        <tr>
                            <td>
                                <div class="fw-bold text-agro-primary"><?= htmlspecialchars($order['order_reference']) ?></div>
                                <div class="text-muted"><?= htmlspecialchars($order['created_at']) ?></div>
                            </td>
                            <td>
                                <div class="fw-semibold"><?= htmlspecialchars($order['customer_name']) ?></div>
                                <div class="text-muted"><?= htmlspecialchars($order['customer_phone']) ?></div>
                                <div class="mt-1"><strong>Address:</strong> <?= htmlspecialchars($order['delivery_address']) ?></div>
                                <?php if (!empty($order['order_notes'])): ?>
                                    <div class="text-muted fst-italic">Note: <?= htmlspecialchars($order['order_notes']) ?></div>
                                <?php endif; ?>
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
                            <td class="fw-bold text-agro-primary text-nowrap">
                                <?= number_format((float)$order['total_amount'], 2) ?> ETB
                            </td>
                            <td>
                                <form method="POST" action="orders.php?<?= htmlspecialchars(http_build_query($_GET)) ?>" class="d-flex gap-1">
                                    <input type="hidden" name="action" value="update_status">
                                    <input type="hidden" name="order_id" value="<?= (int)$order['order_id'] ?>">
                                    <select name="status" class="form-select form-select-sm" style="width: auto;">
                                        <option value="received" <?= $order['status'] === 'received' ? 'selected' : '' ?>>Received</option>
                                        <option value="confirmed" <?= $order['status'] === 'confirmed' ? 'selected' : '' ?>>Confirmed</option>
                                        <option value="preparing" <?= $order['status'] === 'preparing' ? 'selected' : '' ?>>Preparing</option>
                                        <option value="delivered" <?= $order['status'] === 'delivered' ? 'selected' : '' ?>>Delivered</option>
                                        <option value="cancelled" <?= $order['status'] === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                                    </select>
                                    <button type="submit" class="btn btn-sm btn-agro">Update</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ($total_pages > 1): ?>
            <nav class="mt-4" aria-label="Order pages">
                <ul class="pagination pagination-sm justify-content-center mb-0">
                    <?php for ($p = 1; $p <= $total_pages; $p++): ?>
                        <?php
                        $qp = $_GET;
                        $qp['page'] = $p;
                        ?>
                        <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                            <a class="page-link" href="orders.php?<?= htmlspecialchars(http_build_query($qp)) ?>"><?= $p ?></a>
                        </li>
                    <?php endfor; ?>
                </ul>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php require_once '../includes/admin_footer.php'; ?>