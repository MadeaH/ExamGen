<?php
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_role('student');

$pageTitle = 'My Results';
$activeNav = 'history';

$studentId = $_SESSION['user_id'];

$attemptsStmt = $pdo->prepare(
    "SELECT a.id, a.attempt_number, a.status, a.score, a.max_score, a.started_at, a.submitted_at, e.title
     FROM attempts a
     JOIN exams e ON e.id = a.exam_id
     WHERE a.student_id = ?
     ORDER BY a.started_at DESC"
);
$attemptsStmt->execute([$studentId]);
$attempts = $attemptsStmt->fetchAll();

require __DIR__ . '/_layout_top.php';
?>

<div class="dash-panel">
    <div class="dash-panel-header">
        <h2>All attempts (<?= count($attempts) ?>)</h2>
    </div>

    <?php if (empty($attempts)): ?>
        <div class="empty-state">You haven't taken any exams yet. Open an exam link from your teacher to get started.</div>
    <?php else: ?>
        <table class="dash-table">
            <thead>
                <tr>
                    <th>Exam</th>
                    <th>Attempt</th>
                    <th>Status</th>
                    <th>Score</th>
                    <th>Date</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($attempts as $a):
                    $percent = ($a['max_score'] ?? 0) > 0 ? round(($a['score'] / $a['max_score']) * 100) : null;
                ?>
                    <tr>
                        <td><?= htmlspecialchars($a['title']) ?></td>
                        <td>#<?= (int)$a['attempt_number'] ?></td>
                        <td>
                            <?php if ($a['status'] === 'in_progress'): ?>
                                <span class="badge badge-yellow">In progress</span>
                            <?php else: ?>
                                <span class="badge badge-green">Submitted</span>
                            <?php endif; ?>
                        </td>
                        <td><?= $a['score'] !== null ? $a['score'] . ' / ' . $a['max_score'] . ' (' . $percent . '%)' : '—' ?></td>
                        <td><?= $a['submitted_at'] ? date('M j, Y g:i A', strtotime($a['submitted_at'])) : date('M j, Y g:i A', strtotime($a['started_at'])) ?></td>
                        <td style="text-align:right;">
                            <?php if ($a['status'] === 'submitted'): ?>
                                <a href="<?= APP_URL ?>/result.php?attempt=<?= $a['id'] ?>" style="font-weight:600; color:var(--green);">View</a>
                            <?php else: ?>
                                <a href="<?= APP_URL ?>/take.php?attempt=<?= $a['id'] ?>" style="font-weight:600; color:var(--green);">Continue</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/_layout_bottom.php'; ?>
