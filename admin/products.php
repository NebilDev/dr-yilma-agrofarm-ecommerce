<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';

require_role(['owner', 'employee']);

$error = '';
$success = '';

if (isset($_GET['saved'])) {
    $success = 'Product saved successfully.';
}

// Handle Category & Product POST Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create_category') {
        $cat_name = trim($_POST['cat_name'] ?? '');
        $cat_desc = trim($_POST['cat_description'] ?? '');

        if ($cat_name === '') {
            $error = 'Category name is required.';
        } else {
            try {
                $stmt = $conn->prepare("INSERT INTO categories (name, description) VALUES (:name, :description)");
                $stmt->execute([
                    'name'        => $cat_name,
                    'description' => $cat_desc !== '' ? $cat_desc : null,
                ]);
                $success = 'Category added successfully.';
            } catch (\PDOException $e) {
                if (($e->errorInfo[1] ?? null) === 1062) {
                    $error = 'A category with this name already exists.';
                } else {
                    error_log($e->getMessage());
                    $error = 'Failed to add category.';
                }
            }
        }
    }

    if ($action === 'delete_category') {
        $cat_id = (int)($_POST['category_id'] ?? 0);
        if ($cat_id > 0) {
            try {
                $stmt = $conn->prepare("DELETE FROM categories WHERE category_id = :id");
                $stmt->execute(['id' => $cat_id]);
                $success = 'Category deleted.';
            } catch (\PDOException $e) {
                if (($e->errorInfo[1] ?? null) === 1451) {
                    $error = 'Cannot delete this category because products are still assigned to it.';
                } else {
                    error_log($e->getMessage());
                    $error = 'Failed to delete category.';
                }
            }
        }
    }

    if ($action === 'delete_product') {
        $prod_id = (int)($_POST['product_id'] ?? 0);
        if ($prod_id > 0) {
            try {
                $img_stmt = $conn->prepare("SELECT image_path FROM products WHERE product_id = :id LIMIT 1");
                $img_stmt->execute(['id' => $prod_id]);
                $old_image = $img_stmt->fetchColumn();

                $del_stmt = $conn->prepare("DELETE FROM products WHERE product_id = :id");
                $del_stmt->execute(['id' => $prod_id]);

                if ($old_image && str_starts_with($old_image, 'uploads/')) {
                    $full_path = __DIR__ . '/../' . $old_image;
                    if (is_file($full_path)) {
                        unlink($full_path);
                    }
                }
                $success = 'Product deleted successfully.';
            } catch (\PDOException $e) {
                if (($e->errorInfo[1] ?? null) === 1451) {
                    $error = 'Cannot delete this product because it appears in existing customer orders. Set its stock status to "Out of Stock" instead.';
                } else {
                    error_log($e->getMessage());
                    $error = 'Failed to delete product.';
                }
            }
        }
    }
}

// Fetch all categories (for dropdowns & category manager)
$categories = $conn->query(
    "SELECT c.category_id, c.name, c.description, COUNT(p.product_id) AS product_count
     FROM categories c
     LEFT JOIN products p ON c.category_id = p.category_id
     GROUP BY c.category_id, c.name, c.description
     ORDER BY c.name ASC"
)->fetchAll();

// Search, Filter, Sort & Pagination Parameters
$search = trim($_GET['q'] ?? '');
$filter_cat = (int)($_GET['category'] ?? 0);
$filter_stock = trim($_GET['stock'] ?? '');
$sort = trim($_GET['sort'] ?? 'newest');
$page = max(1, (int)($_GET['page'] ?? 1));
$per_page = 8;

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
if (in_array($filter_stock, ['in_stock', 'low_stock', 'out_of_stock'], true)) {
    $where[] = "p.stock_status = :stock";
    $params['stock'] = $filter_stock;
}

$where_sql = !empty($where) ? ('WHERE ' . implode(' AND ', $where)) : '';

$order_by = match ($sort) {
    'price_asc'  => 'p.price ASC',
    'price_desc' => 'p.price DESC',
    'name_asc'   => 'p.name ASC',
    default      => 'p.created_at DESC',
};

// Total matching rows for pagination
$count_stmt = $conn->prepare("SELECT COUNT(*) FROM products p $where_sql");
$count_stmt->execute($params);
$total_rows = (int)$count_stmt->fetchColumn();
$total_pages = max(1, (int)ceil($total_rows / $per_page));
$page = min($page, $total_pages);
$offset = ($page - 1) * $per_page;

$prod_sql = "SELECT p.*, c.name AS category_name
             FROM products p
             INNER JOIN categories c ON p.category_id = c.category_id
             $where_sql
             ORDER BY $order_by
             LIMIT :limit OFFSET :offset";
$prod_stmt = $conn->prepare($prod_sql);
foreach ($params as $key => $val) {
    $prod_stmt->bindValue(':' . $key, $val);
}
$prod_stmt->bindValue(':limit', $per_page, PDO::PARAM_INT);
$prod_stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$prod_stmt->execute();
$products = $prod_stmt->fetchAll();

$page_title = 'Manage Products & Categories';
$current_page = 'products';
require_once '../includes/admin_header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h1 class="h3 fw-bold text-agro-primary mb-1">Products & Categories</h1>
        <p class="text-muted small mb-0">Manage farm product listings, pricing, stock availability, and categories.</p>
    </div>
    <a href="product_form.php" class="btn btn-agro px-3">+ Add New Product</a>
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

<div class="row g-4">
    <!-- Left Column: Category Management -->
    <div class="col-12 col-lg-4">
        <div class="agro-card p-4 mb-4">
            <h2 class="h5 fw-bold text-agro-primary mb-3">Add Category</h2>
            <form method="POST" action="products.php" data-validate="category" novalidate>
                <input type="hidden" name="action" value="create_category">
                <div class="mb-3">
                    <label for="cat_name" class="form-label small fw-semibold">Category Name</label>
                    <input type="text" class="form-control" id="cat_name" name="cat_name" placeholder="e.g., Dairy & Milk" required>
                    <div class="invalid-feedback">Category name is required.</div>
                </div>
                <div class="mb-3">
                    <label for="cat_description" class="form-label small fw-semibold">Description (Optional)</label>
                    <textarea class="form-control" id="cat_description" name="cat_description" rows="2" placeholder="Fresh organic farm dairy products"></textarea>
                </div>
                <button type="submit" class="btn btn-agro w-100 btn-sm py-2">Save Category</button>
            </form>
        </div>

        <div class="agro-card p-4">
            <h2 class="h5 fw-bold text-agro-primary mb-3">Existing Categories</h2>
            <?php if (empty($categories)): ?>
                <p class="text-muted small mb-0">No categories yet. Add one above before adding products.</p>
            <?php else: ?>
                <ul class="list-group list-group-flush small">
                    <?php foreach ($categories as $cat): ?>
                        <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
                            <div>
                                <div class="fw-semibold text-agro-primary"><?= htmlspecialchars($cat['name']) ?></div>
                                <span class="text-muted"><?= (int)$cat['product_count'] ?> product(s)</span>
                            </div>
                            <?php if ((int)$cat['product_count'] === 0): ?>
                                <form method="POST" action="products.php" class="d-inline">
                                    <input type="hidden" name="action" value="delete_category">
                                    <input type="hidden" name="category_id" value="<?= (int)$cat['category_id'] ?>">
                                    <button type="submit"
                                            data-confirm="Delete category '<?= htmlspecialchars($cat['name']) ?>'?"
                                            class="btn btn-sm btn-outline-danger py-0 px-2">
                                        Delete
                                    </button>
                                </form>
                            <?php else: ?>
                                <span class="badge bg-light text-muted border">In Use</span>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>

    <!-- Right Column: Search/Filter/Sort & Products Table -->
    <div class="col-12 col-lg-8">
        <div class="agro-card p-4">
            <!-- Search & Filter Bar -->
            <form method="GET" action="products.php" class="row g-2 mb-4">
                <div class="col-12 col-md-4">
                    <input type="text" name="q" class="form-control form-control-sm"
                           value="<?= htmlspecialchars($search) ?>" placeholder="Search product name...">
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
                    <select name="stock" class="form-select form-select-sm">
                        <option value="">All Stock</option>
                        <option value="in_stock" <?= $filter_stock === 'in_stock' ? 'selected' : '' ?>>In Stock</option>
                        <option value="low_stock" <?= $filter_stock === 'low_stock' ? 'selected' : '' ?>>Low Stock</option>
                        <option value="out_of_stock" <?= $filter_stock === 'out_of_stock' ? 'selected' : '' ?>>Out of Stock</option>
                    </select>
                </div>
                <div class="col-8 col-md-2">
                    <select name="sort" class="form-select form-select-sm">
                        <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest</option>
                        <option value="name_asc" <?= $sort === 'name_asc' ? 'selected' : '' ?>>Name A-Z</option>
                        <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Price Low-High</option>
                        <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Price High-Low</option>
                    </select>
                </div>
                <div class="col-4 col-md-1 d-grid">
                    <button type="submit" class="btn btn-agro btn-sm">Go</button>
                </div>
            </form>

            <?php if (empty($products)): ?>
                <p class="text-muted small text-center py-4 mb-0">No products match your current filter.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead class="table-light">
                            <tr>
                                <th>Product</th>
                                <th>Category</th>
                                <th>Price</th>
                                <th>Stock</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($products as $prod): ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <?php if (!empty($prod['image_path'])): ?>
                                                <img src="../<?= htmlspecialchars($prod['image_path']) ?>"
                                                     alt="<?= htmlspecialchars($prod['name']) ?>"
                                                     width="44" height="44" class="rounded object-fit-cover border">
                                            <?php else: ?>
                                                <div class="rounded border bg-light d-flex align-items-center justify-content-center text-muted"
                                                     style="width:44px;height:44px;font-size:0.7rem;">No Img</div>
                                            <?php endif; ?>
                                            <div>
                                                <div class="fw-semibold text-agro-primary"><?= htmlspecialchars($prod['name']) ?></div>
                                                <div class="text-muted"><?= htmlspecialchars($prod['unit']) ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?= htmlspecialchars($prod['category_name']) ?></td>
                                    <td class="fw-semibold"><?= number_format((float)$prod['price'], 2) ?> ETB</td>
                                    <td>
                                        <?php
                                        $stock_badge = match ($prod['stock_status']) {
                                            'in_stock'  => ['bg-success', 'In Stock'],
                                            'low_stock' => ['bg-warning text-dark', 'Low Stock'],
                                            default     => ['bg-danger', 'Out of Stock'],
                                        };
                                        ?>
                                        <span class="badge <?= $stock_badge[0] ?>"><?= $stock_badge[1] ?></span>
                                    </td>
                                    <td class="text-end text-nowrap">
                                        <a href="product_form.php?id=<?= (int)$prod['product_id'] ?>" class="btn btn-sm btn-outline-secondary">Edit</a>
                                        <form method="POST" action="products.php" class="d-inline">
                                            <input type="hidden" name="action" value="delete_product">
                                            <input type="hidden" name="product_id" value="<?= (int)$prod['product_id'] ?>">
                                            <button type="submit"
                                                    data-confirm="Delete product '<?= htmlspecialchars($prod['name']) ?>'?"
                                                    class="btn btn-sm btn-outline-danger">
                                                Delete
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination Controls -->
                <?php if ($total_pages > 1): ?>
                    <nav class="mt-4" aria-label="Product pages">
                        <ul class="pagination pagination-sm justify-content-center mb-0">
                            <?php for ($p = 1; $p <= $total_pages; $p++): ?>
                                <?php
                                $query_params = $_GET;
                                $query_params['page'] = $p;
                                ?>
                                <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                                    <a class="page-link" href="products.php?<?= htmlspecialchars(http_build_query($query_params)) ?>">
                                        <?= $p ?>
                                    </a>
                                </li>
                            <?php endfor; ?>
                        </ul>
                    </nav>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once '../includes/admin_footer.php'; ?>