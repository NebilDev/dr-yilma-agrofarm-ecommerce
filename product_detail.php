<?php
require_once 'config/database.php';

$product_id = (int)($_GET['id'] ?? $_POST['product_id'] ?? 0);
if ($product_id <= 0) {
    header('Location: index.php');
    exit;
}

$stmt = $conn->prepare(
    "SELECT p.*, c.name AS category_name
     FROM products p
     INNER JOIN categories c ON p.category_id = c.category_id
     WHERE p.product_id = :id LIMIT 1"
);
$stmt->execute(['id' => $product_id]);
$product = $stmt->fetch();

if (!$product) {
    header('Location: index.php');
    exit;
}

$page_title = $product['name'];
$current_page = 'store';
require_once 'includes/public_header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_to_cart') {
    $qty = max(1, min(100, (int)($_POST['quantity'] ?? 1)));
    if ($product['stock_status'] !== 'out_of_stock') {
        $_SESSION['cart'][$product_id] = ($_SESSION['cart'][$product_id] ?? 0) + $qty;
        header('Location: cart.php?added=1');
        exit;
    }
}

$is_out = ($product['stock_status'] === 'out_of_stock');
$badge = match ($product['stock_status']) {
    'in_stock'  => ['bg-success', 'In Stock'],
    'low_stock' => ['bg-warning text-dark', 'Low Stock'],
    default     => ['bg-danger', 'Out of Stock'],
};
?>

<div class="mb-3">
    <a href="index.php" class="small text-decoration-none text-agro-primary fw-semibold">&larr; Back to All Products</a>
</div>

<div class="agro-card p-4 p-md-5">
    <div class="row g-4 align-items-center">
        <div class="col-12 col-md-5">
            <?php if (!empty($product['image_path'])): ?>
                <img src="<?= htmlspecialchars($product['image_path']) ?>"
                     alt="<?= htmlspecialchars($product['name']) ?>"
                     class="img-fluid rounded border w-100 object-fit-cover" style="max-height: 360px;">
            <?php else: ?>
                <div class="bg-light rounded border d-flex align-items-center justify-content-center text-muted" style="height: 300px;">
                    No Product Image
                </div>
            <?php endif; ?>
        </div>

        <div class="col-12 col-md-7">
            <div class="d-flex align-items-center gap-2 mb-2">
                <span class="badge bg-light text-dark border"><?= htmlspecialchars($product['category_name']) ?></span>
                <span class="badge <?= $badge[0] ?>"><?= $badge[1] ?></span>
            </div>

            <h1 class="h2 fw-bold text-agro-primary mb-2"><?= htmlspecialchars($product['name']) ?></h1>

            <div class="h3 fw-bold text-agro-primary mb-3">
                <?= number_format((float)$product['price'], 2) ?> ETB
                <span class="fs-6 fw-normal text-muted">/ <?= htmlspecialchars($product['unit']) ?></span>
            </div>

            <p class="text-muted mb-4">
                <?= nl2br(htmlspecialchars((string)($product['description'] ?? 'Fresh farm product harvested and packed at Dr. Yilma Agro-farm.'))) ?>
            </p>

            <?php if (!$is_out): ?>
                <form method="POST" action="product_detail.php?id=<?= (int)$product['product_id'] ?>" class="row g-2 align-items-end">
                    <input type="hidden" name="action" value="add_to_cart">
                    <input type="hidden" name="product_id" value="<?= (int)$product['product_id'] ?>">

                    <div class="col-4 col-sm-3">
                        <label for="quantity" class="form-label small fw-semibold">Quantity</label>
                        <input type="number" class="form-control" id="quantity" name="quantity" value="1" min="1" max="100" required>
                    </div>

                    <div class="col-8 col-sm-5">
                        <button type="submit" class="btn btn-agro w-100 py-2">Add to Shopping Cart</button>
                    </div>
                </form>
            <?php else: ?>
                <div class="alert alert-warning small mb-0">
                    This product is currently out of stock. Check back soon!
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once 'includes/public_footer.php'; ?>