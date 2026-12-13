<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';

require_role(['owner']);

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $full_name = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $password = $_POST['password'] ?? '';
        $role = trim($_POST['role'] ?? '');

        if ($full_name === '' || $email === '' || $phone === '' || $password === '' || $role === '') {
            $error = 'All fields are required!';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Invalid email address.';
        } elseif (strlen($password) < 6) {
            $error = 'Password must be at least 6 characters.';
        } elseif (!in_array($role, ['owner', 'employee'], true)) {
            $error = 'Invalid staff role.';
        } else {
            $hash_password = password_hash($password, PASSWORD_DEFAULT);
            $sql = "INSERT INTO users (full_name, email, phone, password_hash, role, is_active)
                    VALUES (:full_name, :email, :phone, :hash_password, :role, 1)";
            try {
                $stmt = $conn->prepare($sql);
                $stmt->execute([
                    'full_name'     => $full_name,
                    'email'         => $email,
                    'phone'         => $phone,
                    'hash_password' => $hash_password,
                    'role'          => $role
                ]);
                $success = 'Staff member registered successfully!';
            } catch (\PDOException $e) {
                if (($e->errorInfo[1] ?? null) === 1062) {
                    $error = 'This email is already registered.';
                } else {
                    error_log($e->getMessage());
                    $error = 'Failed to register staff member.';
                }
            }
        }
    }

    if ($action === 'update_role') {
        $id = $_POST['user_id'] ?? '';
        $role = $_POST['role'] ?? '';

        if ($id === '' || $role === '') {
            $error = 'Failed to update role.';
        } elseif (!in_array($role, ['owner', 'employee'], true)) {
            $error = 'Invalid role selected.';
        } elseif ((int)$id === (int)$_SESSION['user_id']) {
            $error = 'You cannot modify your own role or status!';
        } else {
            try {
                $sql = "UPDATE users SET role = :role WHERE user_id = :id AND role IN ('owner', 'employee')";
                $stmt = $conn->prepare($sql);
                $stmt->execute([
                    'id'   => (int)$id,
                    'role' => $role
                ]);
                $success = 'Staff role updated successfully.';
            } catch (\PDOException $e) {
                error_log($e->getMessage());
                $error = 'Failed to update role.';
            }
        }
    }

    if ($action === 'toggle_status') {
        $id = $_POST['user_id'] ?? '';
        $is_active = $_POST['is_active'] ?? '';

        if ($id === '' || $is_active === '') {
            $error = 'Failed to update status.';
        } elseif (!in_array((string)$is_active, ['0', '1'], true)) {
            $error = 'Invalid status value.';
        } elseif ((int)$id === (int)$_SESSION['user_id']) {
            $error = 'You cannot modify your own role or status!';
        } else {
            try {
                $sql = "UPDATE users SET is_active = :is_active WHERE user_id = :id AND role IN ('owner', 'employee')";
                $stmt = $conn->prepare($sql);
                $stmt->execute([
                    'id'        => (int)$id,
                    'is_active' => (int)$is_active
                ]);
                $success = 'Staff account status updated.';
            } catch (\PDOException $e) {
                error_log($e->getMessage());
                $error = 'Failed to update status.';
            }
        }
    }
}

$stmt = $conn->query("SELECT * FROM users WHERE role IN ('owner', 'employee') ORDER BY created_at DESC");
$staff_list = $stmt->fetchAll();

$page_title = 'Manage Staff';
$current_page = 'users';
require_once '../includes/admin_header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h1 class="h3 fw-bold text-agro-primary mb-1">Staff & Access Management</h1>
        <p class="text-muted small mb-0">Add staff accounts, assign roles, or activate/deactivate access.</p>
    </div>
</div>

<?php if (!empty($success)): ?>
    <div class="alert alert-success py-2 small" role="alert">
        <?= htmlspecialchars($success) ?>
    </div>
<?php endif; ?>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger py-2 small" role="alert">
        <?= htmlspecialchars($error) ?>
    </div>
<?php endif; ?>

<div class="row g-4">
    <!-- Add New Staff Form -->
    <div class="col-12 col-lg-4">
        <div class="agro-card p-4">
            <h2 class="h5 fw-bold text-agro-primary mb-3">Add New Staff</h2>

            <form method="POST" action="users.php" data-validate="staff" novalidate>
                <input type="hidden" name="action" value="create">

                <div class="mb-3">
                    <label for="full_name" class="form-label small fw-semibold">Full Name</label>
                    <input type="text" class="form-control" id="full_name" name="full_name" placeholder="e.g., Selamawit Tadesse" required>
                    <div class="invalid-feedback">Full name is required.</div>
                </div>

                <div class="mb-3">
                    <label for="email" class="form-label small fw-semibold">Email Address</label>
                    <input type="email" class="form-control" id="email" name="email" placeholder="staff@dryilmaagro.com" required>
                    <div class="invalid-feedback">Please enter a valid email address.</div>
                </div>

                <div class="mb-3">
                    <label for="phone" class="form-label small fw-semibold">Phone Number</label>
                    <input type="tel" class="form-control" id="phone" name="phone" placeholder="+251 9XX XXX XXX" required>
                    <div class="invalid-feedback">Phone number is required.</div>
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label small fw-semibold">Temporary Password</label>
                    <input type="password" class="form-control" id="password" name="password" placeholder="Min. 6 characters" minlength="6" required>
                    <div class="invalid-feedback">Password must be at least 6 characters.</div>
                </div>

                <div class="mb-4">
                    <label for="role" class="form-label small fw-semibold">Role</label>
                    <select class="form-select" id="role" name="role" required>
                        <option value="employee">Employee (Manage products & orders)</option>
                        <option value="owner">Owner (Full administrative access)</option>
                    </select>
                </div>

                <button type="submit" class="btn btn-agro w-100">Create Staff Account</button>
            </form>
        </div>
    </div>

    <!-- Staff Directory Table -->
    <div class="col-12 col-lg-8">
        <div class="agro-card p-4">
            <h2 class="h5 fw-bold text-agro-primary mb-3">Staff Accounts</h2>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th>Staff Member</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th class="text-end">Account Access</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($staff_list as $staff): ?>
                            <?php $is_self = ((int)$staff['user_id'] === (int)$_SESSION['user_id']); ?>
                            <tr>
                                <td>
                                    <div class="fw-semibold text-agro-primary">
                                        <?= htmlspecialchars($staff['full_name']) ?>
                                        <?php if ($is_self): ?>
                                            <span class="badge bg-light text-dark border ms-1">You</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="text-muted"><?= htmlspecialchars($staff['email']) ?> &middot; <?= htmlspecialchars($staff['phone']) ?></div>
                                </td>

                                <td>
                                    <?php if ($is_self): ?>
                                        <span class="badge text-uppercase" style="background-color: var(--agro-primary);">
                                            <?= htmlspecialchars($staff['role']) ?>
                                        </span>
                                    <?php else: ?>
                                        <form method="POST" action="users.php" class="d-flex gap-1">
                                            <input type="hidden" name="action" value="update_role">
                                            <input type="hidden" name="user_id" value="<?= (int)$staff['user_id'] ?>">
                                            <select name="role" class="form-select form-select-sm" style="width: auto;">
                                                <option value="owner" <?= $staff['role'] === 'owner' ? 'selected' : '' ?>>Owner</option>
                                                <option value="employee" <?= $staff['role'] === 'employee' ? 'selected' : '' ?>>Employee</option>
                                            </select>
                                            <button type="submit" class="btn btn-sm btn-outline-secondary">Save</button>
                                        </form>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <?php if ((int)$staff['is_active'] === 1): ?>
                                        <span class="badge bg-success">Active</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger">Inactive</span>
                                    <?php endif; ?>
                                </td>

                                <td class="text-end">
                                    <?php if (!$is_self): ?>
                                        <form method="POST" action="users.php" class="d-inline">
                                            <input type="hidden" name="action" value="toggle_status">
                                            <input type="hidden" name="user_id" value="<?= (int)$staff['user_id'] ?>">
                                            <input type="hidden" name="is_active" value="<?= (int)$staff['is_active'] === 1 ? 0 : 1 ?>">
                                            <button type="submit"
                                                    data-confirm="Are you sure you want to <?= (int)$staff['is_active'] === 1 ? 'deactivate' : 'activate' ?> this staff account?"
                                                    class="btn btn-sm <?= (int)$staff['is_active'] === 1 ? 'btn-outline-danger' : 'btn-outline-success' ?>">
                                                <?= (int)$staff['is_active'] === 1 ? 'Deactivate' : 'Activate' ?>
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <span class="text-muted fst-italic">Protected</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/admin_footer.php'; ?>