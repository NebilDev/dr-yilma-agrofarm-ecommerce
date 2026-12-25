<?php
require_once 'config/database.php';

$page_title = 'Fresh Farm Products';
$current_page = 'store';
require_once 'includes/public_header.php';

// Handle Add-to-Cart POST from storefront cards
$cart_notice = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_to_cart') {
    $prod_id = (int)($_POST['product_id'] ?? 0);
    $qty = max(1, (int)($_POST['quantity'] ?? 1));

    if ($prod_id > 0) {
        $chk = $conn->prepare("SELECT product_id, name, stock_status FROM products WHERE product_id = :id LIMIT 1");
        $chk->execute(['id' => $prod_id]);
        $item = $chk->fetch();

        if ($item && $item['stock_status'] !== 'out_of_stock') {
            $_SESSION['cart'][$prod_id] = ($_SESSION['cart'][$prod_id] ?? 0) + $qty;
            header('Location: index.php?added=1');
            exit;
        }
    }
}

if (isset($_GET['added'])) {
    $cart_notice = 'Item added to your shopping cart.';
}

// Fetch categories for filter dropdown
$categories = $conn->query("SELECT category_id, name FROM categories ORDER BY name ASC")->fetchAll();

// Search, Filter, Sort & Pagination
$search = trim($_GET['q'] ?? '');
$filter_cat = (int)($_GET['category'] ?? 0);
$in_stock_only = isset($_GET['available']) && $_GET['available'] === '1';
$sort = trim($_GET['sort'] ?? 'newest');
$page = max(1, (int)($_GET['page'] ?? 1));
$per_page = 12;

$where = [];
$params = [];

if ($search !== '') {
    $where[] = "(p.name LIKE :search OR p.description LIKE :search)";
    $params['search'] = '%' . $search . '%';
}
if ($filter_cat > 0) {
    $where[] = "p.category_id = :cat_id";
    $params['cat_id'] = $filter_cat;
}
if ($in_stock_only) {
    $where[] = "p.stock_status IN ('in_stock', 'low_stock')";
}

$where_sql = !empty($where) ? ('WHERE ' . implode(' AND ', $where)) : '';

$order_by = match ($sort) {
    'price_asc'  => 'p.price ASC',
    'price_desc' => 'p.price DESC',
    'name_asc'   => 'p.name ASC',
    default      => 'p.created_at DESC',
};

$count_stmt = $conn->prepare("SELECT COUNT(*) FROM products p $where_sql");
$count_stmt->execute($params);
$total_rows = (int)$count_stmt->fetchColumn();
$total_pages = max(1, (int)ceil($total_rows / $per_page));
$page = min($page, $total_pages);
$offset = ($page - 1) * $per_page;

$sql = "SELECT p.*, c.name AS category_name
        FROM products p
        INNER JOIN categories c ON p.category_id = c.category_id
        $where_sql
        ORDER BY $order_by
        LIMIT :limit OFFSET :offset";
$stmt = $conn->prepare($sql);
foreach ($params as $key => $val) {
    $stmt->bindValue(':' . $key, $val);
}
$stmt->bindValue(':limit', $per_page, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$products = $stmt->fetchAll();
?>

<!-- Hero Banner -->
<section class="agro-card p-4 p-md-5 mb-4 bg-white">
    <div class="row align-items-center g-4">
        <div class="col-12 col-lg-8">
            <span class="badge rounded-pill px-3 py-2 mb-2" style="background-color: var(--agro-primary);">
                Farm-to-Table Quality
            </span>
            <h1 class="h2 fw-bold text-agro-primary mb-2">Fresh Harvest from Dr. Yilma Agro-farm</h1>
            <p class="text-muted mb-0">
                Browse daily fresh raw milk, traditional farm butter, free-range eggs, organic produce, and highland honey.
                Order online for direct local delivery.
            </p>
        </div>
        <div class="col-12 col-lg-4 text-lg-end">
            <a href="cart.php" class="btn btn-agro px-4 py-2">
                View Cart (<?= (int)array_sum($_SESSION['cart'] ?? []) ?>)
            </a>
        </div>
    </div>
</section>

<?php if ($cart_notice !== ''): ?>
    <div class="alert alert-success py-2 small d-flex justify-content-between align-items-center" role="alert">
        <span><?= htmlspecialchars($cart_notice) ?></span>
        <a href="cart.php" class="fw-semibold text-success text-decoration-none">Go to Cart &rarr;</a>
    </div>
<?php endif; ?>

<!-- Search, Filter & Sort Toolbar -->
<form method="GET" action="index.php" class="agro-card p-3 mb-4">
    <div class="row g-2 align-items-center">
        <div class="col-12 col-md-4">
            <input type="text" name="q" class="form-control form-control-sm"
                   value="<?= htmlspecialchars($search) ?>" placeholder="Search milk, eggs, honey, produce...">
        </div>
        <div class="col-6 col-md-3">
            <select name="category" class="form-select form-select-sm">
                <option value="0">All Categories</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= (int)$cat['category_id'] ?>" <?= $filter_cat === (int)$cat['category_id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($cat['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-6 col-md-2">
            <select name="sort" class="form-select form-select-sm">
                <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest First</option>
                <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Price: Low to High</option>
                <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Price: High to Low</option>
                <option value="name_asc" <?= $sort === 'name_asc' ? 'selected' : '' ?>>Name: A - Z</option>
            </select>
        </div>
        <div class="col-7 col-md-2">
            <div class="form-check small mb-0">
                <input class="form-check-input" type="checkbox" id="available" name="available" value="1" <?= $in_stock_only ? 'checked' : '' ?>>
                <label class="form-check-label" for="available">In Stock Only</label>
            </div>
        </div>
        <div class="col-5 col-md-1 d-flex gap-1">
            <button type="submit" class="btn btn-agro btn-sm flex-grow-1">Filter</button>
            <a href="index.php" class="btn btn-outline-secondary btn-sm" title="Clear filters">clear</a>
        </div>
    </div>
</form>

<!-- Product Grid -->
<?php if (empty($products)): ?>
    <div class="agro-card p-5 text-center">
        <p class="text-muted mb-3">No farm products found matching your search criteria.</p>
        <a href="index.php" class="btn btn-outline-secondary btn-sm">Reset Filters</a>
    </div>
<?php else: ?>
    <div class="row g-4">
        <?php foreach ($products as $prod): ?>
            <?php
            $is_out = ($prod['stock_status'] === 'out_of_stock');
            $badge = match ($prod['stock_status']) {
                'in_stock'  => ['bg-success', 'In Stock'],
                'low_stock' => ['bg-warning text-dark', 'Low Stock'],
                default     => ['bg-danger', 'Out of Stock'],
            };
            ?>
            <div class="col-12 col-sm-6 col-lg-4">
                <div class="agro-card h-100 d-flex flex-column overflow-hidden">
                    <a href="product_detail.php?id=<?= (int)$prod['product_id'] ?>" class="text-decoration-none">
                        <?php if (!empty($prod['image_path'])): ?>
                            <img src="<?= htmlspecialchars($prod['image_path']) ?>"
                                 alt="<?= htmlspecialchars($prod['name']) ?>"
                                 class="w-100 object-fit-cover" style="height: 200px;">
                        <?php else: ?>
                            <div class="bg-light d-flex align-items-center justify-content-center text-muted" style="height: 200px;">
                                No Product Image
                            </div>
                        <?php endif; ?>
                    </a>

                    <div class="p-4 d-flex flex-column flex-grow-1">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="text-muted small fw-semibold"><?= htmlspecialchars($prod['category_name']) ?></span>
                            <span class="badge <?= $badge[0] ?>"><?= $badge[1] ?></span>
                        </div>

                        <h2 class="h5 fw-bold mb-1">
                            <a href="product_detail.php?id=<?= (int)$prod['product_id'] ?>" class="text-agro-primary text-decoration-none">
                                <?= htmlspecialchars($prod['name']) ?>
                            </a>
                        </h2>

                        <p class="text-muted small mb-3 flex-grow-1">
                            <?= htmlspecialchars(mb_strimwidth((string)($prod['description'] ?? 'Fresh farm product from Dr. Yilma Agro-farm.'), 0, 95, '...')) ?>
                        </p>

                        <div class="d-flex justify-content-between align-items-baseline mb-3 pt-2 border-top">
                            <span class="h5 fw-bold text-agro-primary mb-0">
                                <?= number_format((float)$prod['price'], 2) ?> ETB
                            </span>
                            <span class="text-muted small"><?= htmlspecialchars($prod['unit']) ?></span>
                        </div>

                        <div class="d-flex gap-2">
                            <a href="product_detail.php?id=<?= (int)$prod['product_id'] ?>" class="btn btn-outline-secondary btn-sm flex-grow-1">
                                Details
                            </a>
                            <?php if (!$is_out): ?>
                                <form method="POST" action="index.php" class="flex-grow-1">
                                    <input type="hidden" name="action" value="add_to_cart">
                                    <input type="hidden" name="product_id" value="<?= (int)$prod['product_id'] ?>">
                                    <input type="hidden" name="quantity" value="1">
                                    <button type="submit" class="btn btn-agro btn-sm w-100">+ Add to Cart</button>
                                </form>
                            <?php else: ?>
                                <button type="button" class="btn btn-secondary btn-sm flex-grow-1" disabled>Unavailable</button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Pagination -->
    <?php if ($total_pages > 1): ?>
        <nav class="mt-5" aria-label="Storefront pages">
            <ul class="pagination justify-content-center mb-0">
                <?php for ($p = 1; $p <= $total_pages; $p++): ?>
                    <?php
                    $qp = $_GET;
                    $qp['page'] = $p;
                    ?>
                    <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                        <a class="page-link" href="index.php?<?= htmlspecialchars(http_build_query($qp)) ?>"><?= $p ?></a>
                    </li>
                <?php endfor; ?>
            </ul>
        </nav>
    <?php endif; ?>
<?php endif; ?>

<?php require_once 'includes/public_footer.php'; ?>