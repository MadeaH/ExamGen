<?php
session_start();
require_once __DIR__ . '/includes/db.php';

function post_login_target($role) {
    $target = $role === 'admin' ? 'admin/dashboard.php' : 'student/dashboard.php';
    $saved = $_SESSION['redirect_after_login'] ?? '';
    unset($_SESSION['redirect_after_login']);
    if ($role === 'student' && preg_match('#^/[^/].*exam\.php\?token=[a-f0-9]+$#', $saved)) {
        $target = $saved;
    }
    return $target;
}

$error = '';
$old = ['full_name' => '', 'student_id' => '', 'email' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['full_name']  = trim($_POST['full_name'] ?? '');
    $old['student_id'] = trim($_POST['student_id'] ?? '');
    $old['email']      = trim($_POST['email'] ?? '');
    $password          = $_POST['password'] ?? '';
    $confirm           = $_POST['confirm_password'] ?? '';

    if ($old['full_name'] === '' || $old['student_id'] === '' || $old['email'] === '' || $password === '') {
        $error = 'Please fill in every field.';
    } elseif (!ctype_digit($old['student_id']) || strlen($old['student_id']) > 20) {
        $error = 'Student ID must contain numbers only.';
    } elseif (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        $check = $pdo->prepare("SELECT id FROM users WHERE email = :email");
        $check->execute(['email' => $old['email']]);

        if ($check->fetch()) {
            $error = 'An account with that email already exists.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare(
                "INSERT INTO users (role, full_name, student_id, email, password_hash)
                 VALUES ('student', :full_name, :student_id, :email, :hash)"
            );
            $stmt->execute([
                'full_name'  => $old['full_name'],
                'student_id' => $old['student_id'],
                'email'      => $old['email'],
                'hash'       => $hash,
            ]);

            session_regenerate_id(true);
            $_SESSION['user_id']   = $pdo->lastInsertId();
            $_SESSION['role']      = 'student';
            $_SESSION['full_name'] = $old['full_name'];

            header('Location: ' . post_login_target('student'));
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Register | ExamGen</title>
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

        <h1>Create your account</h1>
        <p class="subtitle">Set up your account to start taking exams.</p>

        <?php if ($error): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="register.php">
            <div class="form-group">
                <label for="full_name">Full name</label>
                <input type="text" id="full_name" name="full_name" placeholder="Enter your full name" value="<?= htmlspecialchars($old['full_name']) ?>" required>
            </div>

            <div class="form-group">
                <label for="student_id">Student ID</label>
                <input type="text" id="student_id" name="student_id" inputmode="numeric" pattern="[0-9]+" maxlength="20" title="Numbers only" placeholder="Enter your student ID" value="<?= htmlspecialchars($old['student_id']) ?>" required>
            </div>

            <div class="form-group">
                <label for="email">Email address</label>
                <input type="email" id="email" name="email" placeholder="you@example.com" value="<?= htmlspecialchars($old['email']) ?>" required>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" placeholder="Create a password" required>
            </div>

            <div class="form-group">
                <label for="confirm_password">Confirm password</label>
                <input type="password" id="confirm_password" name="confirm_password" placeholder="Re-enter your password" required>
            </div>

            <button type="submit" class="btn btn-primary btn-block">Create account</button>
        </form>

        <div class="auth-footer">
            Already have an account? <a href="login.php">Log in</a>
            <a href="index.php" class="back-home">&larr; Back to home</a>
        </div>
    </div>
</div>

</body>
</html>
