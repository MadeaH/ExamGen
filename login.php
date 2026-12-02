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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = 'Please enter both your email and password.';
    } else {
        $stmt = $pdo->prepare("SELECT id, role, full_name, password_hash, must_change_password FROM users WHERE email = :email");
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['role']      = $user['role'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['must_change'] = (bool)$user['must_change_password'];

            header('Location: ' . ($_SESSION['must_change'] ? 'account.php' : post_login_target($user['role'])));
            exit;
        } else {
            $error = 'Incorrect email or password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login | ExamGen</title>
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

        <h1>Welcome back</h1>
        <p class="subtitle">Sign in to continue to your dashboard.</p>

        <?php if ($error): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="login.php">
            <div class="form-group">
                <label for="email">Email address</label>
                <input type="email" id="email" name="email" placeholder="you@example.com" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" placeholder="Enter your password" required>
            </div>

            <button type="submit" class="btn btn-primary btn-block">Log in</button>
        </form>

        <div class="auth-footer">
            Don't have an account? <a href="register.php">Create an account</a>
            <a href="forgot_password.php" class="back-home">Forgot password?</a>
            <a href="index.php" class="back-home">&larr; Back to home</a>
        </div>
    </div>
</div>

</body>
</html>
