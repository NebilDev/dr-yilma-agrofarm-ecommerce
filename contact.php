<?php
require_once 'config/database.php';

$page_title = 'Contact Us';
$current_page = 'contact';
require_once 'includes/public_header.php';

$sender_name = $_SESSION['full_name'] ?? '';
$sender_email = '';
$subject = '';
$message = '';
$errors = [];
$success = '';

if (isset($_SESSION['user_id'])) {
    $u_stmt = $conn->prepare("SELECT full_name, email FROM users WHERE user_id = :id LIMIT 1");
    $u_stmt->execute(['id' => (int)$_SESSION['user_id']]);
    if ($u = $u_stmt->fetch()) {
        $sender_name = $u['full_name'];
        $sender_email = $u['email'];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $sender_name = trim($_POST['sender_name'] ?? '');
    $sender_email = trim($_POST['sender_email'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');

    if ($sender_name === '') {
        $errors[] = 'Your name is required.';
    }
    if ($sender_email === '' || !filter_var($sender_email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if ($subject === '') {
        $errors[] = 'Subject is required.';
    }
    if ($message === '' || mb_strlen($message) < 10) {
        $errors[] = 'Message must be at least 10 characters long.';
    }

    if (empty($errors)) {
        $stmt = $conn->prepare(
            "INSERT INTO contact_messages (user_id, sender_name, sender_email, subject, message, is_read)
             VALUES (:user_id, :sender_name, :sender_email, :subject, :message, 0)"
        );
        $stmt->execute([
            'user_id'      => isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null,
            'sender_name'  => $sender_name,
            'sender_email' => $sender_email,
            'subject'      => $subject,
            'message'      => $message,
        ]);

        $success = 'Thank you! Your message has been sent to Dr. Yilma Agro-farm.';
        $subject = '';
        $message = '';
    }
}
?>

<div class="row justify-content-center">
    <div class="col-12 col-lg-8">
        <div class="agro-card p-4 p-md-5">
            <h1 class="h3 fw-bold text-agro-primary mb-1">Contact Dr. Yilma Agro-farm</h1>
            <p class="text-muted small mb-4">Have questions about bulk orders, daily milk subscriptions, or product availability? Send us a message.</p>

            <?php if ($success !== ''): ?>
                <div class="alert alert-success py-2 small" role="alert">
                    <?= htmlspecialchars($success) ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger py-2 small" role="alert">
                    <ul class="mb-0 ps-3">
                        <?php foreach ($errors as $err): ?>
                            <li><?= htmlspecialchars($err) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="POST" action="contact.php" data-validate="contact" novalidate>
                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <label for="sender_name" class="form-label small fw-semibold">Your Name</label>
                        <input type="text" class="form-control" id="sender_name" name="sender_name"
                               value="<?= htmlspecialchars($sender_name) ?>" required>
                        <div class="invalid-feedback">Please enter your name.</div>
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="sender_email" class="form-label small fw-semibold">Email Address</label>
                        <input type="email" class="form-control" id="sender_email" name="sender_email"
                               value="<?= htmlspecialchars($sender_email) ?>" required>
                        <div class="invalid-feedback">Please enter a valid email address.</div>
                    </div>

                    <div class="col-12">
                        <label for="subject" class="form-label small fw-semibold">Subject</label>
                        <input type="text" class="form-control" id="subject" name="subject"
                               value="<?= htmlspecialchars($subject) ?>" placeholder="e.g., Weekly Dairy Order Inquiry" required>
                        <div class="invalid-feedback">Please enter a subject.</div>
                    </div>

                    <div class="col-12">
                        <label for="message" class="form-label small fw-semibold">Message</label>
                        <textarea class="form-control" id="message" name="message" rows="4"
                                  placeholder="Write your inquiry here..." minlength="10" required><?= htmlspecialchars($message) ?></textarea>
                        <div class="invalid-feedback">Please enter a message (at least 10 characters).</div>
                    </div>
                </div>

                <button type="submit" class="btn btn-agro px-4 py-2 mt-4">Send Message</button>
            </form>
        </div>
    </div>
</div>

<?php require_once 'includes/public_footer.php'; ?>