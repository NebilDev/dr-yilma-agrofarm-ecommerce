<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';

require_role(['owner', 'employee']);

$categories = $conn->query("SELECT category_id, name FROM categories ORDER BY name ASC")->fetchAll();

$edit_id = (int)($_GET['id'] ?? $_POST['product_id'] ?? 0);
$is_edit = ($edit_id > 0);

$product = [
    'category_id'  => '',
    'name'         => '',
    'description'  => '',
    'price'        => '',
    'unit'         => '',
    'stock_status' => 'in_stock',
    'image_path'   => '',
];

if ($is_edit) {
    $stmt = $conn->prepare("SELECT * FROM products WHERE product_id = :id LIMIT 1");
    $stmt->execute(['id' => $edit_id]);
    $existing = $stmt->fetch();
    if (!$existing) {
        header('Location: products.php');
        exit;
    }
    $product = $existing;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $category_id = (int)($_POST['category_id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price_raw = trim($_POST['price'] ?? '');
    $unit = trim($_POST['unit'] ?? '');
    $stock_status = trim($_POST['stock_status'] ?? 'in_stock');

    if ($category_id <= 0) {
        $errors[] = 'Please select a valid category.';
    }
    if ($name === '') {
        $errors[] = 'Product name is required.';
    }
    if ($price_raw === '' || !is_numeric($price_raw) || (float)$price_raw < 0) {
        $errors[] = 'Price must be a valid non-negative number.';
    }
    if ($unit === '') {
        $errors[] = 'Unit of measurement is required (e.g., per kg, per liter).';
    }
    if (!in_array($stock_status, ['in_stock', 'low_stock', 'out_of_stock'], true)) {
        $errors[] = 'Invalid stock status.';
    }

    $new_image_path = $product['image_path'];

    // Secure Image Upload Validation
    if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] !== UPLOAD_ERR_NO_FILE) {
        $file = $_FILES['product_image'];

        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'Image upload failed. Please try again.';
        } elseif ($file['size'] > 3 * 1024 * 1024) {
            $errors[] = 'Image size must not exceed 3 MB.';
        } else {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);

            $allowed_mimes = [
                'image/jpeg' => 'jpg',
                'image/png'  => 'png',
                'image/webp' => 'webp',
            ];

            if (!isset($allowed_mimes[$mime])) {
                $errors[] = 'Only JPG, PNG, and WEBP images are allowed.';
            } elseif (empty($errors)) {
                $upload_dir = __DIR__ . '/../uploads/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }

                $filename = 'prod_' . bin2hex(random_bytes(8)) . '.' . $allowed_mimes[$mime];
                $destination = $upload_dir . $filename;

                if (move_uploaded_file($file['tmp_name'], $destination)) {
                    // Delete previous image file if replacing on edit
                    if (!empty($product['image_path']) && str_starts_with($product['image_path'], 'uploads/')) {
                        $old_file = __DIR__ . '/../' . $product['image_path'];
                        if (is_file($old_file)) {
                            unlink($old_file);
                        }
                    }
                    $new_image_path = 'uploads/' . $filename;
                } else {
                    $errors[] = 'Unable to save uploaded image to server.';
                }
            }
        }
    }

    if (empty($errors)) {
        if ($is_edit) {
            $sql = "UPDATE products
                    SET category_id = :category_id,
                        name = :name,
                        description = :description,
                        price = :price,
                        unit = :unit,
                        stock_status = :stock_status,
                        image_path = :image_path
                    WHERE product_id = :id";
            $stmt = $conn->prepare($sql);
            $stmt->execute([
                'category_id'  => $category_id,
                'name'         => $name,
                'description'  => $description !== '' ? $description : null,
                'price'        => round((float)$price_raw, 2),
                'unit'         => $unit,
                'stock_status' => $stock_status,
                'image_path'   => $new_image_path !== '' ? $new_image_path : null,
                'id'           => $edit_id,
            ]);
        } else {
            $sql = "INSERT INTO products (category_id, name, description, price, unit, stock_status, image_path)
                    VALUES (:category_id, :name, :description, :price, :unit, :stock_status, :image_path)";
            $stmt = $conn->prepare($sql);
            $stmt->execute([
                'category_id'  => $category_id,
                'name'         => $name,
                'description'  => $description !== '' ? $description : null,
                'price'        => round((float)$price_raw, 2),
                'unit'         => $unit,
                'stock_status' => $stock_status,
                'image_path'   => $new_image_path !== '' ? $new_image_path : null,
            ]);
        }

        header('Location: products.php?saved=1');
        exit;
    }

    // Preserve submitted values on error
    $product = [
        'category_id'  => $category_id,
        'name'         => $name,
        'description'  => $description,
        'price'        => $price_raw,
        'unit'         => $unit,
        'stock_status' => $stock_status,
        'image_path'   => $new_image_path,
    ];
}

$page_title = $is_edit ? 'Edit Product' : 'Add Product';
$current_page = 'products';
require_once '../includes/admin_header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 fw-bold text-agro-primary mb-1"><?= $is_edit ? 'Edit Farm Product' : 'Add New Farm Product' ?></h1>
        <p class="text-muted small mb-0">Enter product pricing, unit details, availability, and photo.</p>
    </div>
    <a href="products.php" class="btn btn-sm btn-outline-secondary">&larr; Back to Products</a>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger py-2 small" role="alert">
        <ul class="mb-0 ps-3">
            <?php foreach ($errors as $err): ?>
                <li><?= htmlspecialchars($err) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="row justify-content-center">
    <div class="col-12 col-lg-8">
        <div class="agro-card p-4 p-md-5">
            <?php if (empty($categories)): ?>
                <div class="alert alert-warning small">
                    You must create at least one category on the <a href="products.php" class="fw-semibold">Products & Categories</a> page before adding a product.
                </div>
            <?php else: ?>
                <form method="POST" action="product_form.php<?= $is_edit ? '?id=' . $edit_id : '' ?>" enctype="multipart/form-data" data-validate="product" novalidate>
                    <?php if ($is_edit): ?>
                        <input type="hidden" name="product_id" value="<?= $edit_id ?>">
                    <?php endif; ?>

                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <label for="name" class="form-label small fw-semibold">Product Name</label>
                            <input type="text" class="form-control" id="name" name="name"
                                   value="<?= htmlspecialchars((string)$product['name']) ?>"
                                   placeholder="e.g., Fresh Raw Cow Milk" required>
                            <div class="invalid-feedback">Product name is required.</div>
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="category_id" class="form-label small fw-semibold">Category</label>
                            <select class="form-select" id="category_id" name="category_id" required>
                                <option value="">-- Select Category --</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= (int)$cat['category_id'] ?>"
                                        <?= (int)$product['category_id'] === (int)$cat['category_id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($cat['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="invalid-feedback">Please select a category.</div>
                        </div>

                        <div class="col-12 col-md-4">
                            <label for="price" class="form-label small fw-semibold">Price (ETB)</label>
                            <input type="number" step="0.01" min="0" class="form-control" id="price" name="price"
                                   value="<?= htmlspecialchars((string)$product['price']) ?>"
                                   placeholder="120.00" required>
                            <div class="invalid-feedback">Enter a valid price (0 or higher).</div>
                        </div>

                        <div class="col-12 col-md-4">
                            <label for="unit" class="form-label small fw-semibold">Unit</label>
                            <input type="text" class="form-control" id="unit" name="unit"
                                   value="<?= htmlspecialchars((string)$product['unit']) ?>"
                                   placeholder="e.g., per liter, per kg, per tray" required>
                            <div class="invalid-feedback">Unit is required.</div>
                        </div>

                        <div class="col-12 col-md-4">
                            <label for="stock_status" class="form-label small fw-semibold">Stock Status</label>
                            <select class="form-select" id="stock_status" name="stock_status" required>
                                <option value="in_stock" <?= $product['stock_status'] === 'in_stock' ? 'selected' : '' ?>>In Stock</option>
                                <option value="low_stock" <?= $product['stock_status'] === 'low_stock' ? 'selected' : '' ?>>Low Stock</option>
                                <option value="out_of_stock" <?= $product['stock_status'] === 'out_of_stock' ? 'selected' : '' ?>>Out of Stock</option>
                            </select>
                        </div>

                        <div class="col-12">
                            <label for="description" class="form-label small fw-semibold">Description (Optional)</label>
                            <textarea class="form-control" id="description" name="description" rows="3"
                                      placeholder="Describe freshness, packaging, or farm source..."><?= htmlspecialchars((string)($product['description'] ?? '')) ?></textarea>
                        </div>

                        <div class="col-12">
                            <label for="product_image" class="form-label small fw-semibold">
                                Product Image (JPG, PNG, or WEBP, max 3 MB)
                            </label>
                            <input type="file" class="form-control" id="product_image" name="product_image" accept=".jpg,.jpeg,.png,.webp">
                            <?php if (!empty($product['image_path'])): ?>
                                <div class="mt-2 d-flex align-items-center gap-2">
                                    <img src="../<?= htmlspecialchars($product['image_path']) ?>" alt="Current image"
                                         width="60" height="60" class="rounded border object-fit-cover">
                                    <span class="text-muted small">Current uploaded image (leave blank to keep)</span>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="mt-4 d-flex gap-2">
                        <button type="submit" class="btn btn-agro px-4">
                            <?= $is_edit ? 'Update Product' : 'Save Product' ?>
                        </button>
                        <a href="products.php" class="btn btn-outline-secondary px-4">Cancel</a>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once '../includes/admin_footer.php'; ?>