<?php
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($pageTitle) ?> | ExamGen Admin</title>
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/dashboard.css">
</head>
<body>

<div class="dash-shell">
    <aside class="dash-sidebar">
        <div class="brand" style="padding:24px 20px;">
            <div class="brand-mark">E</div>
            <div class="brand-text">
                <div class="brand-name">ExamGen</div>
                <div class="brand-tagline">Admin</div>
            </div>
        </div>

        <nav class="dash-nav">
            <a href="<?= APP_URL ?>/admin/dashboard.php" class="<?= $activeNav === 'dashboard' ? 'active' : '' ?>">
                <span class="dash-icon">🏠</span> Dashboard
            </a>
            <a href="<?= APP_URL ?>/admin/questions.php" class="<?= $activeNav === 'questions' ? 'active' : '' ?>">
                <span class="dash-icon">📚</span> Question Bank
            </a>
            <a href="<?= APP_URL ?>/admin/exams.php" class="<?= $activeNav === 'exams' ? 'active' : '' ?>">
                <span class="dash-icon">📝</span> Exam Manager
            </a>
            <a href="<?= APP_URL ?>/admin/results.php" class="<?= $activeNav === 'results' ? 'active' : '' ?>">
                <span class="dash-icon">📊</span> Results
            </a>
            <a href="<?= APP_URL ?>/admin/retakes.php" class="<?= $activeNav === 'retakes' ? 'active' : '' ?>">
                <span class="dash-icon">🔁</span> Retake Requests
            </a>
            <a href="<?= APP_URL ?>/admin/students.php" class="<?= $activeNav === 'students' ? 'active' : '' ?>">
                <span class="dash-icon">🎓</span> Students
            </a>
            <a href="<?= APP_URL ?>/account.php" class="<?= $activeNav === 'account' ? 'active' : '' ?>">
                <span class="dash-icon">⚙️</span> Account
            </a>
        </nav>

        <div class="dash-sidebar-footer">
            <a href="<?= APP_URL ?>/logout.php" class="btn btn-outline btn-block">Log out</a>
        </div>
    </aside>

    <main class="dash-main">
        <header class="dash-topbar">
            <h1><?= htmlspecialchars($pageTitle) ?></h1>
            <div class="dash-user">
                <div class="dash-user-avatar"><?= strtoupper(substr($_SESSION['full_name'], 0, 1)) ?></div>
                <span><?= htmlspecialchars($_SESSION['full_name']) ?></span>
            </div>
        </header>

        <div class="dash-content">
