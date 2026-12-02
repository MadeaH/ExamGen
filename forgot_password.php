<?php
session_start();
require_once __DIR__ . '/includes/db.php';

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $studentId = trim($_POST['student_id'] ?? '');

    if ($email === '' || $studentId === '') {
        $error = 'Please enter both your email and your student ID.';
    } else {
        $pdo->prepare("UPDATE users SET reset_requested_at = NOW() WHERE email = ? AND student_id = ? AND role = 'student'")
            ->execute([$email, $studentId]);

        $message = 'If those details match a student account, your teacher has been notified. Ask them for a temporary password, then log in and choose a new one.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Forgot password | ExamGen</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<div class="auth-wrapper">
    <div class="auth-card">
        <div class="brand">
            <div class="brand-mark">E</div>
            <div class="brand-text">
                <div class="brand-name">ExamGen</div>
                <div class="brand-tagline">Random Exam Generator</div>
            </div>
        </div>

        <h1>Forgot your password?</h1>
        <p class="subtitle">Enter your email and student ID. Your teacher will be asked to give you a temporary password.</p>

        <?php if ($error): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if ($message): ?>
            <div class="alert alert-success"><?= htmlspecialchars($message) ?></div>
        <?php else: ?>
            <form method="POST" action="forgot_password.php">
                <div class="form-group">
                    <label for="email">Email address</label>
                    <input type="email" id="email" name="email" placeholder="you@example.com" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
                </div>

                <div class="form-group">
                    <label for="student_id">Student ID</label>
                    <input type="text" id="student_id" name="student_id" placeholder="Enter your student ID" value="<?= htmlspecialchars($_POST['student_id'] ?? '') ?>" required>
                </div>

                <button type="submit" class="btn btn-primary btn-block">Request password reset</button>
            </form>
        <?php endif; ?>

        <div class="auth-footer">
            <a href="login.php" class="back-home">&larr; Back to login</a>
        </div>
    </div>
</div>

</body>
</html>
