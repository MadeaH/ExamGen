<?php
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_role('student');

$pageTitle = 'Dashboard';
$activeNav = 'dashboard';

$studentId = $_SESSION['user_id'];

$totalAttempts = $pdo->prepare("SELECT COUNT(*) FROM attempts WHERE student_id = ? AND status = 'submitted'");
$totalAttempts->execute([$studentId]);
$totalAttempts = $totalAttempts->fetchColumn();

$avgScore = $pdo->prepare(
    "SELECT AVG(score / max_score) * 100 FROM attempts WHERE student_id = ? AND status = 'submitted' AND max_score > 0"
);
$avgScore->execute([$studentId]);
$avgScore = $avgScore->fetchColumn();

$pendingRetakes = $pdo->prepare("SELECT COUNT(*) FROM retake_requests WHERE student_id = ? AND status = 'pending'");
$pendingRetakes->execute([$studentId]);
$pendingRetakes = $pendingRetakes->fetchColumn();

$inProgress = $pdo->prepare("SELECT COUNT(*) FROM attempts WHERE student_id = ? AND status = 'in_progress'");
$inProgress->execute([$studentId]);
$inProgress = $inProgress->fetchColumn();

$recent = $pdo->prepare(
    "SELECT a.id, a.score, a.max_score, a.submitted_at, a.status, e.title
     FROM attempts a
     JOIN exams e ON e.id = a.exam_id
     WHERE a.student_id = ?
     ORDER BY a.started_at DESC
     LIMIT 5"
);
$recent->execute([$studentId]);
$recentAttempts = $recent->fetchAll();

$retakes = $pdo->prepare(
    "SELECT r.status, r.requested_at, e.title
     FROM retake_requests r
     JOIN exams e ON e.id = r.exam_id
     WHERE r.student_id = ?
     ORDER BY r.requested_at DESC
     LIMIT 5"
);
$retakes->execute([$studentId]);
$retakeRequests = $retakes->fetchAll();

require __DIR__ . '/_layout_top.php';
?>

<div class="stat-grid">
    <div class="stat-card">
        <div class="stat-label">Exams completed</div>
        <div class="stat-value"><?= (int)$totalAttempts ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Average score</div>
        <div class="stat-value"><?= $avgScore !== null ? round($avgScore) . '%' : '—' ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">In progress</div>
        <div class="stat-value"><?= (int)$inProgress ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Pending retakes</div>
        <div class="stat-value"><?= (int)$pendingRetakes ?></div>
    </div>
</div>

<div class="dash-panel">
    <div class="dash-panel-header">
        <h2>Recent activity</h2>
        <a href="history.php" class="btn btn-outline" style="padding:8px 16px;font-size:13px;">View all results</a>
    </div>

    <?php if (empty($recentAttempts)): ?>
        <div class="empty-state">You haven't taken any exams yet. Open an exam link from your teacher to get started.</div>
    <?php else: ?>
        <table class="dash-table">
            <thead>
                <tr>
                    <th>Exam</th>
                    <th>Status</th>
                    <th>Score</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($recentAttempts as $row): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['title']) ?></td>
                        <td>
                            <?php if ($row['status'] === 'in_progress'): ?>
                                <span class="badge badge-yellow">In progress</span>
                            <?php else: ?>
                                <span class="badge badge-green">Submitted</span>
                            <?php endif; ?>
                        </td>
                        <td><?= $row['score'] !== null ? $row['score'] . ' / ' . $row['max_score'] : '—' ?></td>
                        <td><?= $row['submitted_at'] ? date('M j, Y g:i A', strtotime($row['submitted_at'])) : '—' ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<div class="dash-panel">
    <div class="dash-panel-header">
        <h2>Retake requests</h2>
    </div>

    <?php if (empty($retakeRequests)): ?>
        <div class="empty-state">No retake requests yet.</div>
    <?php else: ?>
        <table class="dash-table">
            <thead>
                <tr>
                    <th>Exam</th>
                    <th>Requested</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($retakeRequests as $row): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['title']) ?></td>
                        <td><?= date('M j, Y g:i A', strtotime($row['requested_at'])) ?></td>
                        <td>
                            <?php
                                $badgeClass = $row['status'] === 'approved' ? 'badge-green' : ($row['status'] === 'denied' ? 'badge-red' : 'badge-yellow');
                            ?>
                            <span class="badge <?= $badgeClass ?>"><?= ucfirst($row['status']) ?></span>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/_layout_bottom.php'; ?>
