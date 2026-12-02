<?php
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/answer_format.php';
require_role('admin');

$pageTitle = 'Review Attempt';
$activeNav = 'results';

$attemptId = (int)($_GET['attempt'] ?? 0);

$attemptStmt = $pdo->prepare(
    "SELECT a.*, u.full_name, e.title
     FROM attempts a
     JOIN users u ON u.id = a.student_id
     JOIN exams e ON e.id = a.exam_id
     WHERE a.id = ?"
);
$attemptStmt->execute([$attemptId]);
$attempt = $attemptStmt->fetch();

if (!$attempt) {
    die('Attempt not found.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $overrides = $_POST['override'] ?? [];
    $notes = $_POST['note'] ?? [];

    foreach ($overrides as $answerId => $newPoints) {
        $answerId = (int)$answerId;
        $newPoints = (float)$newPoints;
        $note = trim($notes[$answerId] ?? '');

        $stmt = $pdo->prepare(
            "UPDATE attempt_answers
             SET points_awarded = ?, is_correct = (points_awarded >= (SELECT points FROM exam_questions WHERE id = exam_question_id)),
                 manually_overridden = 1, overridden_by = ?, override_note = ?
             WHERE id = ?"
        );
        $stmt->execute([$newPoints, $_SESSION['user_id'], $note ?: null, $answerId]);
    }

    $totalStmt = $pdo->prepare("SELECT SUM(points_awarded) FROM attempt_answers WHERE attempt_id = ?");
    $totalStmt->execute([$attemptId]);
    $newTotal = $totalStmt->fetchColumn();

    $updateStmt = $pdo->prepare("UPDATE attempts SET score = ? WHERE id = ?");
    $updateStmt->execute([$newTotal, $attemptId]);

    header('Location: result_detail.php?attempt=' . $attemptId);
    exit;
}

$answersStmt = $pdo->prepare(
    "SELECT aa.*, eq.points, eq.id AS exam_question_id, q.id AS question_id, q.image_path, q.prompt, q.type, q.explanation
     FROM attempt_answers aa
     JOIN exam_questions eq ON eq.id = aa.exam_question_id
     JOIN questions q ON q.id = eq.question_id
     WHERE aa.attempt_id = ?
     ORDER BY eq.position"
);
$answersStmt->execute([$attemptId]);
$answers = $answersStmt->fetchAll();

require __DIR__ . '/_layout_top.php';

$percent = $attempt['max_score'] > 0 ? round(($attempt['score'] / $attempt['max_score']) * 100) : 0;
?>

<div class="dash-panel">
    <div class="dash-panel-header">
        <h2><?= htmlspecialchars($attempt['full_name']) ?> — <?= htmlspecialchars($attempt['title']) ?></h2>
        <a href="results.php" class="btn btn-outline" style="padding:8px 16px;font-size:13px;">Back to results</a>
    </div>
    <div style="font-size:32px; font-weight:800; color:var(--green-dark);">
        <?= $attempt['score'] ?> / <?= $attempt['max_score'] ?>
        <span style="font-size:16px; color:var(--text-muted);">(<?= $percent ?>%)</span>
    </div>
</div>

<form method="POST">
    <div class="dash-panel">
        <div class="dash-panel-header">
            <h2>Per-question grading</h2>
            <button type="submit" class="btn btn-primary" style="padding:8px 16px;font-size:13px;">Save Overrides</button>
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
                    <?php if ($a['manually_overridden']): ?>
                        <span class="badge badge-yellow">Previously adjusted</span>
                    <?php endif; ?>
                </div>
                <div class="review-prompt"><?= nl2br(htmlspecialchars($a['prompt'])) ?></div>
                <?php if ($a['image_path']): ?><img class="question-image" src="<?= APP_URL ?>/<?= htmlspecialchars($a['image_path']) ?>" alt=""><?php endif; ?>
                <div class="review-response">
                    <strong>Student's answer:</strong> <?= htmlspecialchars(format_student_answer($a['type'], $opts, $a['response'])) ?>
                </div>
                <div class="review-response" style="color:var(--green-dark);">
                    <strong>Correct answer:</strong> <?= htmlspecialchars(format_correct_answer($a['type'], $opts)) ?>
                </div>

                <div class="override-row">
                    <label>Points awarded</label>
                    <input type="number" step="0.5" min="0" max="<?= $a['points'] ?>" name="override[<?= $a['id'] ?>]" value="<?= $a['points_awarded'] ?>">
                    <span style="color:var(--text-muted); font-size:13px;">out of <?= $a['points'] ?></span>
                    <input type="text" name="note[<?= $a['id'] ?>]" placeholder="Note (optional)" value="<?= htmlspecialchars($a['override_note'] ?? '') ?>">
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</form>

<style>
.review-row { padding: 18px 0; border-bottom: 1px solid var(--border); }
.review-row:last-child { border-bottom: none; }
.review-row-header { display: flex; align-items: center; gap: 10px; margin-bottom: 10px; }
.review-number { font-size: 13px; font-weight: 700; color: var(--text-muted); }
.review-prompt { font-size: 14px; color: var(--text-dark); margin-bottom: 8px; }
.review-response { font-size: 13px; color: var(--text-body); margin-bottom: 12px; }
.review-response code { background: var(--bg-soft); padding: 2px 6px; border-radius: 4px; }
.override-row { display: flex; align-items: center; gap: 10px; }
.override-row input[type="number"] { width: 80px; padding: 8px 10px; border: 1px solid var(--border); border-radius: var(--radius-sm); }
.override-row input[type="text"] { flex: 1; padding: 8px 10px; border: 1px solid var(--border); border-radius: var(--radius-sm); }
</style>

<?php require __DIR__ . '/_layout_bottom.php'; ?>
