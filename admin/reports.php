<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';

require_role(['owner', 'employee']);

$start_date = trim($_GET['start_date'] ?? '');
$end_date = trim($_GET['end_date'] ?? '');

$date_where = ["o.status != 'cancelled'"];
$params = [];

if ($start_date !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $start_date)) {
    $date_where[] = "DATE(o.created_at) >= :start_date";
    $params['start_date'] = $start_date;
}
if ($end_date !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $end_date)) {
    $date_where[] = "DATE(o.created_at) <= :end_date";
    $params['end_date'] = $end_date;
}

$date_sql = 'WHERE ' . implode(' AND ', $date_where);

// 1. Sales Summary by Product Category (GROUP BY)
$cat_sql = "SELECT c.name AS category_name,
                   COUNT(DISTINCT o.order_id) AS order_count,
                   COALESCE(SUM(oi.quantity), 0) AS units_sold,
                   COALESCE(SUM(oi.quantity * oi.unit_price), 0) AS category_revenue
            FROM categories c
            LEFT JOIN products p ON c.category_id = p.category_id
            LEFT JOIN order_items oi ON p.product_id = oi.product_id
            LEFT JOIN orders o ON oi.order_id = o.order_id AND o.status != 'cancelled'
                 " . ($start_date !== '' ? " AND DATE(o.created_at) >= :start_date " : "") . "
                 " . ($end_date !== '' ? " AND DATE(o.created_at) <= :end_date " : "") . "
            GROUP BY c.category_id, c.name
            ORDER BY category_revenue DESC";
$cat_stmt = $conn->prepare($cat_sql);
$cat_stmt->execute($params);
$category_report = $cat_stmt->fetchAll();

// 2. Order Count & Revenue by Fulfillment Status (GROUP BY)
$status_where = [];
$status_params = [];
if ($start_date !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $start_date)) {
    $status_where[] = "DATE(created_at) >= :start_date";
    $status_params['start_date'] = $start_date;
}
if ($end_date !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $end_date)) {
    $status_where[] = "DATE(created_at) <= :end_date";
    $status_params['end_date'] = $end_date;
}
$status_where_sql = !empty($status_where) ? ('WHERE ' . implode(' AND ', $status_where)) : '';

$status_sql = "SELECT status,
                      COUNT(*) AS total_orders,
                      COALESCE(SUM(total_amount), 0) AS status_total
               FROM orders
               $status_where_sql
               GROUP BY status
               ORDER BY total_orders DESC";
$status_stmt = $conn->prepare($status_sql);
$status_stmt->execute($status_params);
$status_report = $status_stmt->fetchAll();

// 3. Top-Selling Farm Products (GROUP BY)
$top_sql = "SELECT p.name AS product_name,
                   p.unit,
                   c.name AS category_name,
                   SUM(oi.quantity) AS total_qty,
                   SUM(oi.quantity * oi.unit_price) AS product_revenue
            FROM order_items oi
            INNER JOIN orders o ON oi.order_id = o.order_id
            INNER JOIN products p ON oi.product_id = p.product_id
            INNER JOIN categories c ON p.category_id = c.category_id
            $date_sql
            GROUP BY p.product_id, p.name, p.unit, c.name
            ORDER BY product_revenue DESC
            LIMIT 10";
$top_stmt = $conn->prepare($top_sql);
$top_stmt->execute($params);
$top_products = $top_stmt->fetchAll();

$grand_revenue = array_sum(array_column($category_report, 'category_revenue'));

$page_title = 'Sales & Inventory Reports';
$current_page = 'reports';
require_once '../includes/admin_header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h1 class="h3 fw-bold text-agro-primary mb-1">Sales &amp; Category Summary Reports</h1>
        <p class="text-muted small mb-0">Grouped revenue performance by category, fulfillment stage, and top products.</p>
    </div>
</div>

<!-- Date Range Filter -->
<form method="GET" action="reports.php" class="agro-card p-3 mb-4">
    <div class="row g-2 align-items-end">
        <div class="col-12 col-sm-4 col-md-3">
            <label for="start_date" class="form-label small fw-semibold mb-1">From Date</label>
            <input type="date" id="start_date" name="start_date" value="<?= htmlspecialchars($start_date) ?>" class="form-control form-control-sm">
        </div>
        <div class="col-12 col-sm-4 col-md-3">
            <label for="end_date" class="form-label small fw-semibold mb-1">To Date</label>
            <input type="date" id="end_date" name="end_date" value="<?= htmlspecialchars($end_date) ?>" class="form-control form-control-sm">
        </div>
        <div class="col-12 col-sm-4 col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-agro btn-sm flex-grow-1">Apply Filter</button>
            <a href="reports.php" class="btn btn-outline-secondary btn-sm">Clear</a>
        </div>
        <div class="col-12 col-md-3 text-md-end">
            <span class="text-muted small d-block">Total Active Revenue</span>
            <span class="h5 fw-bold text-agro-primary mb-0"><?= number_format((float)$grand_revenue, 2) ?> ETB</span>
        </div>
    </div>
</form>

<div class="row g-4 mb-4">
    <!-- Category Revenue Breakdown -->
    <div class="col-12 col-lg-7">
        <div class="agro-card p-4 h-100">
            <h2 class="h5 fw-bold text-agro-primary mb-3">Revenue by Product Category</h2>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th>Category</th>
                            <th class="text-end">Orders</th>
                            <th class="text-end">Units Sold</th>
                            <th class="text-end">Revenue</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($category_report as $row): ?>
                            <tr>
                                <td class="fw-semibold text-agro-primary"><?= htmlspecialchars($row['category_name']) ?></td>
                                <td class="text-end"><?= (int)$row['order_count'] ?></td>
                                <td class="text-end"><?= (int)$row['units_sold'] ?></td>
                                <td class="text-end fw-semibold"><?= number_format((float)$row['category_revenue'], 2) ?> ETB</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Order Status Summary -->
    <div class="col-12 col-lg-5">
        <div class="agro-card p-4 h-100">
            <h2 class="h5 fw-bold text-agro-primary mb-3">Orders by Status</h2>
            <?php if (empty($status_report)): ?>
                <p class="text-muted small mb-0">No orders recorded in this period.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th>Status</th>
                                <th class="text-end">Count</th>
                                <th class="text-end">Total Value</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($status_report as $st): ?>
                                <tr>
                                    <td class="text-uppercase fw-semibold"><?= htmlspecialchars($st['status']) ?></td>
                                    <td class="text-end"><?= (int)$st['total_orders'] ?></td>
                                    <td class="text-end"><?= number_format((float)$st['status_total'], 2) ?> ETB</td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Top-Selling Products Table -->
<div class="agro-card p-4">
    <h2 class="h5 fw-bold text-agro-primary mb-3">Top-Selling Farm Products</h2>
    <?php if (empty($top_products)): ?>
        <p class="text-muted small mb-0 text-center py-3">No product sales recorded yet.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th>Product</th>
                        <th>Category</th>
                        <th class="text-end">Total Quantity</th>
                        <th class="text-end">Gross Sales</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($top_products as $tp): ?>
                        <tr>
                            <td class="fw-semibold text-agro-primary"><?= htmlspecialchars($tp['product_name']) ?></td>
                            <td><?= htmlspecialchars($tp['category_name']) ?></td>
                            <td class="text-end"><?= (int)$tp['total_qty'] ?> (<?= htmlspecialchars($tp['unit']) ?>)</td>
                            <td class="text-end fw-bold"><?= number_format((float)$tp['product_revenue'], 2) ?> ETB</td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require_once '../includes/admin_footer.php'; ?>