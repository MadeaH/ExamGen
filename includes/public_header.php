<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($pageTitle) ?> | ExamGen</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<nav class="navbar">
    <a href="index.php" class="brand">
        <div class="brand-mark">E</div>
        <div class="brand-text">
            <div class="brand-name">ExamGen</div>
            <div class="brand-tagline">Random Exam Generator</div>
        </div>
    </a>
    <div class="nav-links">
        <a href="index.php" class="<?= $activePage === 'home' ? 'active' : '' ?>">Home</a>
        <a href="about.php" class="<?= $activePage === 'about' ? 'active' : '' ?>">About</a>
        <a href="tools.php" class="<?= $activePage === 'tools' ? 'active' : '' ?>">Tools</a>
    </div>
    <div class="nav-actions">
        <a href="login.php" class="btn btn-outline">Login</a>
        <a href="register.php" class="btn btn-primary">Register</a>
    </div>
</nav>
