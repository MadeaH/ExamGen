<?php
session_start();
require_once __DIR__ . '/includes/db.php';

if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$role = $_SESSION['role'];
$userId = $_SESSION['user_id'];
$pageTitle = 'Account';
$activeNav = 'account';
$nameMessage = '';
$nameError = '';
$passMessage = '';
$passError = '';

$userStmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$userStmt->execute([$userId]);
$user = $userStmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'name') {
        $fullName = trim($_POST['full_name'] ?? '');
        if ($fullName === '') {
            $nameError = 'Your name cannot be empty.';
        } else {
            $pdo->prepare("UPDATE users SET full_name = ? WHERE id = ?")->execute([$fullName, $userId]);
            $_SESSION['full_name'] = $fullName;
            $user['full_name'] = $fullName;
            $nameMessage = 'Name updated.';
        }
    }

    if ($action === 'password') {
        $current = $_POST['current_password'] ?? '';
        $new = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        if (!password_verify($current, $user['password_hash'])) {
            $passError = 'Your current password is incorrect.';
        } elseif (strlen($new) < 6) {
            $passError = 'The new password must be at least 6 characters.';
        } elseif ($new !== $confirm) {
            $passError = 'The new passwords do not match.';
        } elseif ($new === $current) {
            $passError = 'Choose a password that is different from your current one.';
        } else {
            $hash = password_hash($new, PASSWORD_DEFAULT);
            $pdo->prepare("UPDATE users SET password_hash = ?, must_change_password = 0, reset_requested_at = NULL WHERE id = ?")->execute([$hash, $userId]);
            if (!empty($_SESSION['must_change'])) {
                unset($_SESSION['must_change']);
                header('Location: ' . ($role === 'admin' ? 'admin/dashboard.php' : 'student/dashboard.php'));
                exit;
            }
            $passMessage = 'Password changed.';
        }
    }
}

require __DIR__ . '/' . ($role === 'admin' ? 'admin' : 'student') . '/_layout_top.php';
?>

<?php if (!empty($_SESSION['must_change'])): ?>
    <div class="alert alert-warn">You are using a temporary password. Choose a new password below to continue.</div>
<?php endif; ?>

<div class="dash-panel">
    <div class="dash-panel-header"><h2>Profile</h2></div>

    <?php if ($nameMessage): ?><div class="alert alert-success"><?= htmlspecialchars($nameMessage) ?></div><?php endif; ?>
    <?php if ($nameError): ?><div class="alert alert-error"><?= htmlspecialchars($nameError) ?></div><?php endif; ?>

    <form method="POST" style="max-width:420px;">
        <input type="hidden" name="action" value="name">
        <div class="form-group">
            <label>Email</label>
            <input type="text" value="<?= htmlspecialchars($user['email']) ?>" disabled>
        </div>
        <?php if ($user['student_id']): ?>
            <div class="form-group">
                <label>Student ID</label>
                <input type="text" value="<?= htmlspecialchars($user['student_id']) ?>" disabled>
            </div>
        <?php endif; ?>
        <div class="form-group">
            <label>Full name</label>
            <input type="text" name="full_name" value="<?= htmlspecialchars($user['full_name']) ?>" required>
        </div>
        <button type="submit" class="btn btn-primary">Save name</button>
    </form>
</div>

<div class="dash-panel">
    <div class="dash-panel-header"><h2>Change password</h2></div>

    <?php if ($passMessage): ?><div class="alert alert-success"><?= htmlspecialchars($passMessage) ?></div><?php endif; ?>
    <?php if ($passError): ?><div class="alert alert-error"><?= htmlspecialchars($passError) ?></div><?php endif; ?>

    <form method="POST" style="max-width:420px;">
        <input type="hidden" name="action" value="password">
        <div class="form-group">
            <label>Current password</label>
            <input type="password" name="current_password" required>
        </div>
        <div class="form-group">
            <label>New password</label>
            <input type="password" name="new_password" required>
        </div>
        <div class="form-group">
            <label>Confirm new password</label>
            <input type="password" name="confirm_password" required>
        </div>
        <button type="submit" class="btn btn-primary">Change password</button>
    </form>
</div>

<?php require __DIR__ . '/' . ($role === 'admin' ? 'admin' : 'student') . '/_layout_bottom.php'; ?>
