<?php

function require_role($role) {
    if (empty($_SESSION['user_id']) || $_SESSION['role'] !== $role) {
        $loginPath = (strpos($_SERVER['REQUEST_URI'], '/admin/') !== false || strpos($_SERVER['REQUEST_URI'], '/student/') !== false)
            ? '../login.php'
            : 'login.php';
        header('Location: ' . $loginPath);
        exit;
    }

    if (!empty($_SESSION['must_change'])) {
        header('Location: ' . APP_URL . '/account.php');
        exit;
    }
}
