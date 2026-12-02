<?php
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

$examFilter = $_GET['exam_id'] ?? '';

$sql = "SELECT u.full_name, u.student_id, u.email, e.title, a.attempt_number, a.score, a.max_score, a.submitted_at
        FROM attempts a
        JOIN users u ON u.id = a.student_id
        JOIN exams e ON e.id = a.exam_id
        WHERE a.status = 'submitted'";
$params = [];

if ($examFilter !== '') {
    $sql .= " AND a.exam_id = ?";
    $params[] = (int)$examFilter;
}

$sql .= " ORDER BY e.title, u.full_name, a.attempt_number";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$name = 'all-exams';
if ($examFilter !== '') {
    $titleStmt = $pdo->prepare("SELECT title FROM exams WHERE id = ?");
    $titleStmt->execute([(int)$examFilter]);
    $title = $titleStmt->fetchColumn();
    if ($title) {
        $name = trim(preg_replace('/[^A-Za-z0-9]+/', '-', $title), '-') ?: 'exam';
    }
}

function csv_safe($value) {
    $value = (string)$value;
    if ($value !== '' && preg_match('/^[=+\-@\t\r]/', $value)) {
        return "'" . $value;
    }
    return $value;
}

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="results-' . $name . '-' . date('Y-m-d') . '.csv"');

$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF");
fputcsv($out, ['Student Name', 'Student ID', 'Email', 'Exam', 'Attempt', 'Score', 'Max Score', 'Percentage', 'Submitted At']);

foreach ($rows as $row) {
    $percentage = (float)$row['max_score'] > 0 ? round(((float)$row['score'] / (float)$row['max_score']) * 100, 1) : '';
    fputcsv($out, [
        csv_safe($row['full_name']),
        csv_safe($row['student_id']),
        csv_safe($row['email']),
        csv_safe($row['title']),
        (int)$row['attempt_number'],
        (float)$row['score'],
        (float)$row['max_score'],
        $percentage,
        $row['submitted_at'],
    ]);
}

fclose($out);
