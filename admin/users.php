<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';

require_role(['owner']);

$error = '';
$success = '';

if($_SERVER['REQUEST_METHOD']  === 'POST') {
    $action = $_POST['action'] ?? '';
    if($action === 'create') {
        //add new user
        $full_name = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $role = trim($_POST['role'] ?? '');

        if($full_name === '' || $email === '' || $password === '' || $role === '') {
            $error = 'All fields are required!';
        } elseif(filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $error = 'Invalid email';
        }elseif(!in_array($role, ['owner', 'employee', 'read_only'], true)) {
            $error = 'Invalid role';
        }else {
            $hash_password = password_hash($password, PASSWORD_DEFAULT);
            $sql = "INSERT INTO users(full_name, email, password_hash, role) VALUES(:full_name, :email, :hash_password, :role)";
            try {
                $stmt = $conn->prepare($sql);
                $stmt->execute([
                    'full_name' => $full_name,
                    'email' => $email,
                    'hash_password' => $hash_password,
                    'role' => $role
                ]);
                $success = 'Employee registered successfuly!';
            } catch (\PDOException $e) {
                // errorInfo[1] holds the driver-specific error code (1062 = Duplicate entry in MySQL)
                if (($e->errorInfo[1] ?? null) === 1062) {
                    $error = "This email is already registered.";
                } else {
                    // Rethrow any other database error so it isn't silently swallowed
                    error_log($e->getMessage());
                    exit('Failed to register employee!');
                }
            }
        }
    }
    if($action === 'update_role') {
        //update employee
        $id = $_POST['user_id'] ?? '';
        $role = $_POST['role'] ?? '';
        if($id === '' || $role === '') {
            $error = 'Failed to update role';
        } elseif(!in_array($role, ['owner', 'employee', 'read_only'], true)) {
            $error = 'Invalid role';
        } elseif((int)$id === (int)$_SESSION['user_id']){
            $error = 'You cannot modify your own role or status!';
        }else {
            try {
                $sql = "UPDATE users SET role = :role where user_id = :id";
                $stmt = $conn->prepare($sql);
                $stmt->execute([
                    'id' => $id,
                    'role' => $role
                ]);
                $success = 'Employee role updated';
            } catch (\PDOException $e) {
                error_log($e->getMessage());
                exit('Failed to update role');
            }
        }
    }
    if($action === 'toggle_status') {
        //update status of employee
        $id = $_POST['user_id'] ?? '';
        $is_active = $_POST['is_active'] ?? '';
        if($id === '' || $is_active === '') {
            $error = 'Failed to update status';
        } elseif(!in_array((string)$is_active, ['0', '1'], true)) {
            $error = 'Invalid role';
        } elseif((int)$id === (int)$_SESSION['user_id']){
            $error = 'You cannot modify your own role or status!';
        }else {
            
            try {
                $sql = "UPDATE users SET is_active = :is_active where user_id = :id";
                $stmt = $conn->prepare($sql);
                $stmt->execute([
                    'id' => $id,
                    'is_active' => $is_active
                ]);
                $success = 'Employee status updated';
            } catch (\PDOException $e) {
                error_log($e->getMessage());
                exit('Failed to update status');
            }
        }
    }
}
    //get all lists of employees
    $sql = 'SELECT * FROM users';
    $stmt = $conn->query($sql);
    $staff_list = $stmt->fetchAll();

?>


<?php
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

            <form method="POST" action="users.php">
                <input type="hidden" name="action" value="create">

                <div class="mb-3">
                    <label for="full_name" class="form-label small fw-semibold">Full Name</label>
                    <input type="text" class="form-control" id="full_name" name="full_name" placeholder="e.g., Selamawit Tadesse" required>
                </div>

                <div class="mb-3">
                    <label for="email" class="form-label small fw-semibold">Email Address</label>
                    <input type="email" class="form-control" id="email" name="email" placeholder="staff@dryilmaagro.com" required>
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label small fw-semibold">Temporary Password</label>
                    <input type="password" class="form-control" id="password" name="password" placeholder="Min. 6 characters" required>
                </div>

                <div class="mb-4">
                    <label for="role" class="form-label small fw-semibold">Role</label>
                    <select class="form-select" id="role" name="role" required>
                        <option value="employee">Employee (Manage products & orders)</option>
                        <option value="read_only">Read Only (View only)</option>
                        <option value="owner">Owner (Full access)</option>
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
                                    <div class="text-muted"><?= htmlspecialchars($staff['email']) ?></div>
                                </td>

                                <td>
                                    <?php if ($is_self): ?>
                                        <span class="badge text-uppercase" style="background-color: var(--agro-primary);">
                                            <?= htmlspecialchars($staff['role']) ?>
                                        </span>
                                    <?php else: ?>
                                        <!-- update role -->
                                        <form method="POST" action="users.php" class="d-flex gap-1">
                                            <input type="hidden" name="action" value="update_role">
                                            <input type="hidden" name="user_id" value="<?= (int)$staff['user_id'] ?>">
                                            <select name="role" class="form-select form-select-sm" style="width: auto;">
                                                <option value="owner" <?= $staff['role'] === 'owner' ? 'selected' : '' ?>>Owner</option>
                                                <option value="employee" <?= $staff['role'] === 'employee' ? 'selected' : '' ?>>Employee</option>
                                                <option value="read_only" <?= $staff['role'] === 'read_only' ? 'selected' : '' ?>>Read Only</option>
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
                                            <button type="submit" class="btn btn-sm <?= (int)$staff['is_active'] === 1 ? 'btn-outline-danger' : 'btn-outline-success' ?>">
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