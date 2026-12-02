<?php
session_start();
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/answer_format.php';
require_role('student');

$attemptId = (int)($_GET['attempt'] ?? 0);

$attemptStmt = $pdo->prepare("SELECT * FROM attempts WHERE id = ? AND student_id = ?");
$attemptStmt->execute([$attemptId, $_SESSION['user_id']]);
$attempt = $attemptStmt->fetch();

if (!$attempt) {
    die('Attempt not found.');
}

if ($attempt['status'] !== 'submitted') {
    header('Location: take.php?attempt=' . $attemptId);
    exit;
}

$examStmt = $pdo->prepare("SELECT * FROM exams WHERE id = ?");
$examStmt->execute([$attempt['exam_id']]);
$exam = $examStmt->fetch();

if (isset($_POST['request_retake'])) {
    $pendingStmt = $pdo->prepare(
        "SELECT COUNT(*) FROM retake_requests WHERE attempt_id = ? AND status = 'pending'"
    );
    $pendingStmt->execute([$attemptId]);

    if ((int)$pendingStmt->fetchColumn() === 0) {
        $insertStmt = $pdo->prepare(
            "INSERT INTO retake_requests (attempt_id, student_id, exam_id, status) VALUES (?, ?, ?, 'pending')"
        );
        $insertStmt->execute([$attemptId, $_SESSION['user_id'], $exam['id']]);
    }

    header('Location: result.php?attempt=' . $attemptId);
    exit;
}

$retakeStmt = $pdo->prepare(
    "SELECT status FROM retake_requests WHERE attempt_id = ? ORDER BY requested_at DESC LIMIT 1"
);
$retakeStmt->execute([$attemptId]);
$retakeStatus = $retakeStmt->fetchColumn();

$answersStmt = $pdo->prepare(
    "SELECT aa.*, eq.points, q.id AS question_id, q.image_path, q.prompt, q.type, q.explanation
     FROM attempt_answers aa
     JOIN exam_questions eq ON eq.id = aa.exam_question_id
     JOIN questions q ON q.id = eq.question_id
     WHERE aa.attempt_id = ?
     ORDER BY eq.position"
);
$answersStmt->execute([$attemptId]);
$answers = $answersStmt->fetchAll();

$wasLate = false;
foreach ($answers as $a) {
    if (!$a['manually_overridden'] && strpos((string)$a['override_note'], 'Submitted after the time limit') === 0) {
        $wasLate = true;
        break;
    }
}

$pageTitle = 'Exam Result';
$activeNav = '';
require __DIR__ . '/student/_layout_top.php';

$percent = $attempt['max_score'] > 0 ? round(($attempt['score'] / $attempt['max_score']) * 100) : 0;
?>

<div class="dash-panel" style="text-align:center; padding:44px 20px;">
    <div style="font-size:13px; font-weight:700; color:var(--green); margin-bottom:8px;">RESULT</div>
    <h2 style="margin:0 0 8px;"><?= htmlspecialchars($exam['title']) ?></h2>
    <div style="font-size:44px; font-weight:800; color:var(--green-dark); margin:16px 0;">
        <?= $attempt['score'] ?> / <?= $attempt['max_score'] ?>
        <span style="font-size:20px; color:var(--text-muted);">(<?= $percent ?>%)</span>
    </div>

    <?php if ($retakeStatus === 'pending'): ?>
        <span class="badge badge-yellow">Retake request pending</span>
    <?php elseif ($retakeStatus === 'approved'): ?>
        <span class="badge badge-green">Retake approved — open the exam link again</span>
    <?php elseif ($retakeStatus === 'denied'): ?>
        <span class="badge badge-red">Retake request denied</span>
    <?php else: ?>
        <form method="POST" style="display:inline;">
            <button type="submit" name="request_retake" value="1" class="btn btn-outline">Request a Retake</button>
        </form>
    <?php endif; ?>
</div>

<?php if ($wasLate): ?>
    <div class="alert alert-error">This attempt was submitted after the time limit, so it was scored 0 for now. Your teacher can review your answers and adjust the score.</div>
<?php endif; ?>

<div class="dash-panel">
    <div class="dash-panel-header">
        <h2>Question review</h2>
    </div>

    <?php foreach ($answers as $i => $a): $opts = load_question_options($pdo, $a['question_id']); ?>
        <div class="review-row">
            <div class="review-row-header">
                <span class="review-number">Question <?= $i + 1 ?></span>
                <?php if ($a['is_correct'] === null): ?>
                    <span class="badge badge-gray">Not auto-graded</span>
                <?php elseif ($a['is_correct']): ?>
                    <span class="badge badge-green">Correct</span>
                <?php else: ?>
                    <span class="badge badge-red">Incorrect</span>
                <?php endif; ?>
                <span class="review-points"><?= $a['points_awarded'] ?> / <?= $a['points'] ?> pts</span>
                <?php if ($a['manually_overridden']): ?>
                    <span class="badge badge-yellow">Adjusted by teacher</span>
                <?php endif; ?>
            </div>
            <div class="review-prompt"><?= nl2br(htmlspecialchars($a['prompt'])) ?></div>
            <?php if ($a['image_path']): ?><img class="question-image" src="<?= APP_URL ?>/<?= htmlspecialchars($a['image_path']) ?>" alt=""><?php endif; ?>
            <div class="review-answer"><strong>Your answer:</strong> <?= htmlspecialchars(format_student_answer($a['type'], $opts, $a['response'])) ?></div>
            <?php if (!$a['is_correct']): ?>
                <div class="review-answer review-answer-correct"><strong>Correct answer:</strong> <?= htmlspecialchars(format_correct_answer($a['type'], $opts)) ?></div>
            <?php endif; ?>
            <?php if ($a['explanation']): ?>
                <div class="review-explanation"><?= htmlspecialchars($a['explanation']) ?></div>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</div>

<style>
.review-row {
    padding: 18px 0;
    border-bottom: 1px solid var(--border);
}
.review-row:last-child { border-bottom: none; }
.review-row-header {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 10px;
}
.review-number {
    font-size: 13px;
    font-weight: 700;
    color: var(--text-muted);
}
.review-points {
    margin-left: auto;
    font-size: 13px;
    font-weight: 600;
    color: var(--text-body);
}
.review-prompt {
    font-size: 14px;
    color: var(--text-dark);
    margin-bottom: 6px;
}
.review-explanation {
    font-size: 13px;
    color: var(--text-body);
    background: var(--bg-soft);
    padding: 10px 12px;
    border-radius: var(--radius-sm);
}
.review-answer {
    font-size: 13px;
    color: var(--text-body);
    margin-bottom: 6px;
}
.review-answer-correct { color: var(--green-dark); }
</style>

<?php require __DIR__ . '/student/_layout_bottom.php'; ?>
