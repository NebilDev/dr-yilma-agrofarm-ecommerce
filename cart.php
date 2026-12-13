<?php
require_once 'config/database.php';

$page_title = 'Shopping Cart';
$current_page = 'cart';
require_once 'includes/public_header.php';

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$notice = isset($_GET['added']) ? 'Item added to your cart.' : '';

// Handle Cart Updates & Removals
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'update_cart' && isset($_POST['quantities']) && is_array($_POST['quantities'])) {
        foreach ($_POST['quantities'] as $pid => $qty) {
            $pid = (int)$pid;
            $qty = (int)$qty;
            if ($qty <= 0) {
                unset($_SESSION['cart'][$pid]);
            } else {
                $_SESSION['cart'][$pid] = min(100, $qty);
            }
        }
        header('Location: cart.php?updated=1');
        exit;
    }

    if ($action === 'remove_item') {
        $pid = (int)($_POST['product_id'] ?? 0);
        unset($_SESSION['cart'][$pid]);
        header('Location: cart.php?removed=1');
        exit;
    }

    if ($action === 'clear_cart') {
        $_SESSION['cart'] = [];
        header('Location: cart.php');
        exit;
    }
}

if (isset($_GET['updated'])) {
    $notice = 'Shopping cart quantities updated.';
} elseif (isset($_GET['removed'])) {
    $notice = 'Item removed from your cart.';
}

$cart_items = [];
$grand_total = 0.00;

if (!empty($_SESSION['cart'])) {
    $ids = array_map('intval', array_keys($_SESSION['cart']));
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $conn->prepare("SELECT product_id, name, price, unit, stock_status, image_path FROM products WHERE product_id IN ($placeholders)");
    $stmt->execute($ids);

    foreach ($stmt->fetchAll() as $row) {
        $pid = (int)$row['product_id'];
        if ($row['stock_status'] === 'out_of_stock') {
            unset($_SESSION['cart'][$pid]);
            continue;
        }
        $qty = (int)($_SESSION['cart'][$pid] ?? 1);
        $subtotal = (float)$row['price'] * $qty;
        $grand_total += $subtotal;

        $row['quantity'] = $qty;
        $row['subtotal'] = $subtotal;
        $cart_items[] = $row;
    }
}
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 fw-bold text-agro-primary mb-1">Your Shopping Cart</h1>
        <p class="text-muted small mb-0">Review selected farm products before checkout.</p>
    </div>
    <a href="index.php" class="btn btn-sm btn-outline-secondary">&larr; Continue Shopping</a>
</div>

<?php if ($notice !== ''): ?>
    <div class="alert alert-success py-2 small" role="alert">
        <?= htmlspecialchars($notice) ?>
    </div>
<?php endif; ?>

<?php if (empty($cart_items)): ?>
    <div class="agro-card p-5 text-center">
        <p class="text-muted mb-3">Your shopping cart is currently empty.</p>
        <a href="index.php" class="btn btn-agro px-4">Browse Farm Products</a>
    </div>
<?php else: ?>
    <div class="row g-4">
        <div class="col-12 col-lg-8">
            <div class="agro-card p-4">
                <form method="POST" action="cart.php">
                    <input type="hidden" name="action" value="update_cart">
                    <div class="table-responsive">
                        <table class="table align-middle mb-3 small">
                            <thead class="table-light">
                                <tr>
                                    <th>Product</th>
                                    <th>Unit Price</th>
                                    <th style="width: 110px;">Quantity</th>
                                    <th>Subtotal</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($cart_items as $item): ?>
                                    <tr>
                                        <td>
                                            <div class="fw-semibold text-agro-primary"><?= htmlspecialchars($item['name']) ?></div>
                                            <div class="text-muted"><?= htmlspecialchars($item['unit']) ?></div>
                                        </td>
                                        <td><?= number_format((float)$item['price'], 2) ?> ETB</td>
                                        <td>
                                            <input type="number" name="quantities[<?= (int)$item['product_id'] ?>]"
                                                   value="<?= (int)$item['quantity'] ?>" min="1" max="100"
                                                   class="form-control form-control-sm">
                                        </td>
                                        <td class="fw-semibold"><?= number_format((float)$item['subtotal'], 2) ?> ETB</td>
                                        <td class="text-end">
                                            <button type="submit" name="action" value="remove_item"
                                                    onclick="this.form.insertAdjacentHTML('beforeend', '<input type=\'hidden\' name=\'product_id\' value=\'<?= (int)$item['product_id'] ?>\'>')"
                                                    class="btn btn-sm btn-outline-danger py-0 px-2">
                                                &times;
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="d-flex justify-content-between">
                        <button type="submit" name="action" value="clear_cart" class="btn btn-sm btn-outline-danger">Clear Cart</button>
                        <button type="submit" class="btn btn-sm btn-outline-secondary">Update Quantities</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="col-12 col-lg-4">
            <div class="agro-card p-4">
                <h2 class="h5 fw-bold text-agro-primary mb-3">Order Summary</h2>
                <div class="d-flex justify-content-between mb-2 small">
                    <span class="text-muted">Items (<?= (int)array_sum($_SESSION['cart']) ?>)</span>
                    <span><?= number_format($grand_total, 2) ?> ETB</span>
                </div>
                <div class="d-flex justify-content-between mb-3 small">
                    <span class="text-muted">Local Delivery</span>
                    <span class="text-success fw-semibold">Pay on Delivery</span>
                </div>
                <hr>
                <div class="d-flex justify-content-between mb-4">
                    <span class="fw-bold">Estimated Total</span>
                    <span class="h5 fw-bold text-agro-primary mb-0"><?= number_format($grand_total, 2) ?> ETB</span>
                </div>

                <?php if (isset($_SESSION['user_id']) && ($_SESSION['role'] ?? '') === 'customer'): ?>
                    <a href="checkout.php" class="btn btn-agro w-100 py-2">Proceed to Checkout &rarr;</a>
                <?php elseif (isset($_SESSION['user_id'])): ?>
                    <div class="alert alert-warning small mb-0">
                        Staff accounts cannot place customer orders. Please sign in with a customer account.
                    </div>
                <?php else: ?>
                    <a href="login.php" class="btn btn-agro w-100 py-2 mb-2">Sign In to Checkout</a>
                    <p class="text-muted small text-center mb-0">
                        New customer? <a href="register.php" class="text-agro-primary fw-semibold">Create an account</a>
                    </p>
                <?php endif; ?>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php require_once 'includes/public_footer.php'; ?>