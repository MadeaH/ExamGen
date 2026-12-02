<?php
session_start();
require_once __DIR__ . '/includes/db.php';

$token = $_GET['token'] ?? '';

if ($token === '') {
    die('Invalid exam link.');
}

$stmt = $pdo->prepare(
    "SELECT e.* FROM exams e JOIN exam_links l ON l.exam_id = e.id WHERE l.token = ?"
);
$stmt->execute([$token]);
$exam = $stmt->fetch();

if (!$exam) {
    die('This exam link is invalid or no longer exists.');
}

if (empty($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
    header('Location: login.php');
    exit;
}

$studentId = $_SESSION['user_id'];
$now = new DateTime();

if ($exam['opens_at'] && $now < new DateTime($exam['opens_at'])) {
    $pageTitle = 'Not Yet Available';
    $activeNav = '';
    require_once __DIR__ . '/student/_layout_top.php';
    ?>
    <div class="dash-panel" style="text-align:center; padding:60px 20px;">
        <h2 style="margin-top:0;"><?= htmlspecialchars($exam['title']) ?> isn't open yet</h2>
        <p style="color:var(--text-body);">This exam becomes available on <?= date('M j, Y g:i A', strtotime($exam['opens_at'])) ?>.</p>
        <a href="student/dashboard.php" class="btn btn-primary">Back to dashboard</a>
    </div>
    <?php
    require __DIR__ . '/student/_layout_bottom.php';
    exit;
}

if ($exam['closes_at'] && $now > new DateTime($exam['closes_at'])) {
    $pageTitle = 'Exam Closed';
    $activeNav = '';
    require_once __DIR__ . '/student/_layout_top.php';
    ?>
    <div class="dash-panel" style="text-align:center; padding:60px 20px;">
        <h2 style="margin-top:0;"><?= htmlspecialchars($exam['title']) ?> is now closed</h2>
        <p style="color:var(--text-body);">This exam closed on <?= date('M j, Y g:i A', strtotime($exam['closes_at'])) ?>. Contact your teacher if you believe this is a mistake.</p>
        <a href="student/dashboard.php" class="btn btn-primary">Back to dashboard</a>
    </div>
    <?php
    require __DIR__ . '/student/_layout_bottom.php';
    exit;
}

$existingStmt = $pdo->prepare(
    "SELECT * FROM attempts WHERE exam_id = ? AND student_id = ? AND status = 'in_progress' ORDER BY started_at DESC LIMIT 1"
);
$existingStmt->execute([$exam['id'], $studentId]);
$inProgress = $existingStmt->fetch();

if ($inProgress) {
    header('Location: take.php?attempt=' . $inProgress['id']);
    exit;
}

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM attempts WHERE exam_id = ? AND student_id = ?");
$countStmt->execute([$exam['id'], $studentId]);
$attemptNumber = (int)$countStmt->fetchColumn() + 1;

if ($attemptNumber > 1) {
    $approvedStmt = $pdo->prepare(
        "SELECT COUNT(*) FROM retake_requests WHERE exam_id = ? AND student_id = ? AND status = 'approved'"
    );
    $approvedStmt->execute([$exam['id'], $studentId]);
    $approvedRetakes = (int)$approvedStmt->fetchColumn();

    if ($approvedRetakes < ($attemptNumber - 1)) {
        $pageTitle = 'Retake Needed';
        $activeNav = '';
        require_once __DIR__ . '/student/_layout_top.php';
        ?>
        <div class="dash-panel" style="text-align:center; padding:60px 20px;">
            <h2 style="margin-top:0;">You've already taken this exam</h2>
            <p style="color:var(--text-body);">Request a retake from your results page and wait for your teacher's approval before trying again.</p>
            <a href="student/dashboard.php" class="btn btn-primary">Back to dashboard</a>
        </div>
        <?php
        require __DIR__ . '/student/_layout_bottom.php';
        exit;
    }
}

$questionsStmt = $pdo->prepare(
    "SELECT eq.id AS exam_question_id, eq.question_id
     FROM exam_questions eq WHERE eq.exam_id = ? ORDER BY eq.position"
);
$questionsStmt->execute([$exam['id']]);
$examQuestionIds = $questionsStmt->fetchAll();

$orderedIds = array_column($examQuestionIds, 'exam_question_id');
if ($exam['shuffle_questions']) {
    shuffle($orderedIds);
}

$insertStmt = $pdo->prepare(
    "INSERT INTO attempts (exam_id, student_id, attempt_number, status, question_order)
     VALUES (?, ?, ?, 'in_progress', ?)"
);
$insertStmt->execute([$exam['id'], $studentId, $attemptNumber, json_encode($orderedIds)]);
$attemptId = $pdo->lastInsertId();

header('Location: take.php?attempt=' . $attemptId);
exit;
