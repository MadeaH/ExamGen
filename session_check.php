<?php
session_start(['read_and_close' => true]);

header('Content-Type: application/json');
header('Cache-Control: no-store');

echo json_encode([
    'user' => $_SESSION['user_id'] ?? null,
    'role' => $_SESSION['role'] ?? null,
]);
