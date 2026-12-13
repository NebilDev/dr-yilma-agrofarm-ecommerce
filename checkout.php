<?php
require_once 'includes/auth_check.php';
require_once 'config/database.php';

require_role(['customer']);

if (empty($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    header('Location: cart.php');
    exit;
}

$user_id = (int)$_SESSION['user_id'];

// Fetch customer contact info
$u_stmt = $conn->prepare("SELECT full_name, email, phone FROM users WHERE user_id = :id LIMIT 1");
$u_stmt->execute(['id' => $user_id]);
$customer = $u_stmt->fetch();

// Load current product prices & availability from DB
$ids = array_map('intval', array_keys($_SESSION['cart']));
$placeholders = implode(',', array_fill(0, count($ids), '?'));
$p_stmt = $conn->prepare("SELECT product_id, name, price, unit, stock_status FROM products WHERE product_id IN ($placeholders)");
$p_stmt->execute($ids);

$checkout_items = [];
$grand_total = 0.00;
foreach ($p_stmt->fetchAll() as $row) {
    $pid = (int)$row['product_id'];
    if ($row['stock_status'] === 'out_of_stock') {
        continue;
    }
    $qty = max(1, (int)($_SESSION['cart'][$pid] ?? 1));
    $unit_price = (float)$row['price'];
    $subtotal = $unit_price * $qty;
    $grand_total += $subtotal;

    $checkout_items[] = [
        'product_id' => $pid,
        'name'       => $row['name'],
        'unit'       => $row['unit'],
        'quantity'   => $qty,
        'unit_price' => $unit_price,
        'subtotal'   => $subtotal,
    ];
}

if (empty($checkout_items)) {
    $_SESSION['cart'] = [];
    header('Location: cart.php');
    exit;
}

$error = '';
$delivery_address = '';
$order_notes = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $delivery_address = trim($_POST['delivery_address'] ?? '');
    $order_notes = trim($_POST['order_notes'] ?? '');

    if ($delivery_address === '' || mb_strlen($delivery_address) < 5) {
        $error = 'Please provide a complete delivery address (at least 5 characters).';
    } else {
        try {
            $conn->beginTransaction();

            $order_reference = 'ORD-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(3)));

            $order_sql = "INSERT INTO orders (user_id, order_reference, delivery_address, order_notes, total_amount, status, is_notified)
                          VALUES (:user_id, :order_reference, :delivery_address, :order_notes, :total_amount, 'received', 0)";
            $order_stmt = $conn->prepare($order_sql);
            $order_stmt->execute([
                'user_id'          => $user_id,
                'order_reference'  => $order_reference,
                'delivery_address' => $delivery_address,
                'order_notes'      => $order_notes !== '' ? $order_notes : null,
                'total_amount'     => round($grand_total, 2),
            ]);

            $order_id = (int)$conn->lastInsertId();

            $item_sql = "INSERT INTO order_items (order_id, product_id, quantity, unit_price)
                         VALUES (:order_id, :product_id, :quantity, :unit_price)";
            $item_stmt = $conn->prepare($item_sql);

            foreach ($checkout_items as $ci) {
                $item_stmt->execute([
                    'order_id'   => $order_id,
                    'product_id' => $ci['product_id'],
                    'quantity'   => $ci['quantity'],
                    'unit_price' => $ci['unit_price'],
                ]);
            }

            $conn->commit();

            // Clear cart after successful commit
            $_SESSION['cart'] = [];

            header('Location: customer_dashboard.php?order_placed=' . urlencode($order_reference));
            exit;
        } catch (\Throwable $e) {
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }
            error_log($e->getMessage());
            $error = 'Unable to process your order right now. Please try again.';
        }
    }
}

$page_title = 'Checkout';
$current_page = 'cart';
require_once 'includes/public_header.php';
?>

<div class="mb-4">
    <h1 class="h3 fw-bold text-agro-primary mb-1">Complete Your Order</h1>
    <p class="text-muted small mb-0">Confirm your delivery location and submit your farm order.</p>
</div>

<?php if ($error !== ''): ?>
    <div class="alert alert-danger py-2 small" role="alert">
        <?= htmlspecialchars($error) ?>
    </div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-12 col-lg-7">
        <div class="agro-card p-4">
            <h2 class="h5 fw-bold text-agro-primary mb-3">Delivery Information</h2>

            <div class="bg-light rounded p-3 mb-4 small">
                <div class="fw-semibold text-agro-primary"><?= htmlspecialchars($customer['full_name'] ?? '') ?></div>
                <div class="text-muted">Phone: <?= htmlspecialchars($customer['phone'] ?? '') ?> &middot; Email: <?= htmlspecialchars($customer['email'] ?? '') ?></div>
            </div>

            <form method="POST" action="checkout.php" data-validate="checkout" novalidate>
                <div class="mb-3">
                    <label for="delivery_address" class="form-label small fw-semibold">Delivery Address</label>
                    <textarea class="form-control" id="delivery_address" name="delivery_address" rows="3"
                              placeholder="Sub-city, Woreda, Kebele, and nearby landmark..." minlength="5" required><?= htmlspecialchars($delivery_address) ?></textarea>
                    <div class="invalid-feedback">Please enter your full delivery address.</div>
                </div>

                <div class="mb-4">
                    <label for="order_notes" class="form-label small fw-semibold">Delivery Notes (Optional)</label>
                    <textarea class="form-control" id="order_notes" name="order_notes" rows="2"
                              placeholder="Preferred delivery time or gate instructions..."><?= htmlspecialchars($order_notes) ?></textarea>
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-agro px-4 py-2">Place Order (<?= number_format($grand_total, 2) ?> ETB)</button>
                    <a href="cart.php" class="btn btn-outline-secondary px-3 py-2">Back to Cart</a>
                </div>
            </form>
        </div>
    </div>

    <div class="col-12 col-lg-5">
        <div class="agro-card p-4">
            <h2 class="h5 fw-bold text-agro-primary mb-3">Order Items</h2>
            <ul class="list-group list-group-flush small mb-3">
                <?php foreach ($checkout_items as $item): ?>
                    <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
                        <div>
                            <div class="fw-semibold"><?= htmlspecialchars($item['name']) ?></div>
                            <span class="text-muted"><?= (int)$item['quantity'] ?> &times; <?= number_format($item['unit_price'], 2) ?> ETB</span>
                        </div>
                        <span class="fw-semibold"><?= number_format($item['subtotal'], 2) ?> ETB</span>
                    </li>
                <?php endforeach; ?>
            </ul>
            <div class="d-flex justify-content-between pt-2 border-top">
                <span class="fw-bold">Total Amount</span>
                <span class="h5 fw-bold text-agro-primary mb-0"><?= number_format($grand_total, 2) ?> ETB</span>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/public_footer.php'; ?>