<?php
session_start();
require_once __DIR__ . '/includes/db.php';

header('Content-Type: application/json');

if (empty($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    http_response_code(403);
    echo json_encode(['ok' => false]);
    exit;
}

$attemptId = (int)($_POST['attempt_id'] ?? 0);

$stmt = $pdo->prepare("SELECT id FROM attempts WHERE id = ? AND student_id = ? AND status = 'in_progress'");
$stmt->execute([$attemptId, $_SESSION['user_id']]);

if (!$stmt->fetch()) {
    http_response_code(404);
    echo json_encode(['ok' => false]);
    exit;
}

$responses = $_POST['response'] ?? [];

try {
    $save = $pdo->prepare("UPDATE attempts SET draft = ? WHERE id = ?");
    $save->execute([json_encode($responses), $attemptId]);
    echo json_encode(['ok' => true]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['ok' => false]);
}
