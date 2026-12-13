<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';

require_role(['owner', 'employee']);

$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $msg_id = (int)($_POST['message_id'] ?? 0);

    if ($msg_id > 0) {
        if ($action === 'toggle_read') {
            $new_state = (int)($_POST['is_read'] ?? 1) === 1 ? 1 : 0;
            $stmt = $conn->prepare("UPDATE contact_messages SET is_read = :is_read WHERE message_id = :id");
            $stmt->execute(['is_read' => $new_state, 'id' => $msg_id]);
            $success = $new_state === 1 ? 'Message marked as read.' : 'Message marked as unread.';
        } elseif ($action === 'delete_message') {
            $stmt = $conn->prepare("DELETE FROM contact_messages WHERE message_id = :id");
            $stmt->execute(['id' => $msg_id]);
            $success = 'Message deleted.';
        }
    }
}

$filter = trim($_GET['filter'] ?? 'all');
$where_sql = match ($filter) {
    'unread' => 'WHERE m.is_read = 0',
    'read'   => 'WHERE m.is_read = 1',
    default  => '',
};

$sql = "SELECT m.*, u.role AS account_role
        FROM contact_messages m
        LEFT JOIN users u ON m.user_id = u.user_id
        $where_sql
        ORDER BY m.is_read ASC, m.created_at DESC";
$messages = $conn->query($sql)->fetchAll();

$page_title = 'Customer Inquiries';
$current_page = 'messages';
require_once '../includes/admin_header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h1 class="h3 fw-bold text-agro-primary mb-1">Customer Inquiries</h1>
        <p class="text-muted small mb-0">Review and manage messages submitted through the public Contact Us form.</p>
    </div>

    <div class="btn-group btn-group-sm" role="group" aria-label="Filter messages">
        <a href="messages.php?filter=all" class="btn <?= $filter === 'all' ? 'btn-agro' : 'btn-outline-secondary' ?>">All</a>
        <a href="messages.php?filter=unread" class="btn <?= $filter === 'unread' ? 'btn-agro' : 'btn-outline-secondary' ?>">Unread</a>
        <a href="messages.php?filter=read" class="btn <?= $filter === 'read' ? 'btn-agro' : 'btn-outline-secondary' ?>">Read</a>
    </div>
</div>

<?php if ($success !== ''): ?>
    <div class="alert alert-success py-2 small" role="alert">
        <?= htmlspecialchars($success) ?>
    </div>
<?php endif; ?>

<?php if (empty($messages)): ?>
    <div class="agro-card p-5 text-center">
        <p class="text-muted small mb-0">No customer messages found in this view.</p>
    </div>
<?php else: ?>
    <div class="d-flex flex-column gap-3">
        <?php foreach ($messages as $msg): ?>
            <?php $is_unread = ((int)$msg['is_read'] === 0); ?>
            <div class="agro-card p-4 <?= $is_unread ? 'border-start border-4' : '' ?>"
                 style="<?= $is_unread ? 'border-color: var(--agro-accent) !important;' : '' ?>">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                    <div>
                        <div class="d-flex align-items-center gap-2">
                            <h2 class="h6 fw-bold text-agro-primary mb-0"><?= htmlspecialchars($msg['subject']) ?></h2>
                            <?php if ($is_unread): ?>
                                <span class="badge bg-warning text-dark">Unread</span>
                            <?php else: ?>
                                <span class="badge bg-light text-muted border">Read</span>
                            <?php endif; ?>
                            <?php if (!empty($msg['user_id'])): ?>
                                <span class="badge bg-success-subtle text-success border">Registered Account</span>
                            <?php endif; ?>
                        </div>
                        <div class="text-muted small mt-1">
                            From: <strong><?= htmlspecialchars($msg['sender_name']) ?></strong>
                            (<a href="mailto:<?= htmlspecialchars($msg['sender_email']) ?>" class="text-decoration-none"><?= htmlspecialchars($msg['sender_email']) ?></a>)
                            &middot; <?= htmlspecialchars($msg['created_at']) ?>
                        </div>
                    </div>

                    <div class="d-flex gap-2">
                        <form method="POST" action="messages.php?filter=<?= urlencode($filter) ?>" class="d-inline">
                            <input type="hidden" name="action" value="toggle_read">
                            <input type="hidden" name="message_id" value="<?= (int)$msg['message_id'] ?>">
                            <input type="hidden" name="is_read" value="<?= $is_unread ? 1 : 0 ?>">
                            <button type="submit" class="btn btn-sm btn-outline-secondary">
                                <?= $is_unread ? 'Mark as Read' : 'Mark Unread' ?>
                            </button>
                        </form>
                        <form method="POST" action="messages.php?filter=<?= urlencode($filter) ?>" class="d-inline">
                            <input type="hidden" name="action" value="delete_message">
                            <input type="hidden" name="message_id" value="<?= (int)$msg['message_id'] ?>">
                            <button type="submit"
                                    data-confirm="Delete this message permanently?"
                                    class="btn btn-sm btn-outline-danger">
                                Delete
                            </button>
                        </form>
                    </div>
                </div>

                <p class="mb-0 small text-dark pt-2 border-top">
                    <?= nl2br(htmlspecialchars($msg['message'])) ?>
                </p>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require_once '../includes/admin_footer.php'; ?>