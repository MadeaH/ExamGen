<?php
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

$pageTitle = 'Dashboard';
$activeNav = 'dashboard';

$totalQuestions = $pdo->query("SELECT COUNT(*) FROM questions")->fetchColumn();
$totalExams     = $pdo->query("SELECT COUNT(*) FROM exams")->fetchColumn();
$pendingRetakes = $pdo->query("SELECT COUNT(*) FROM retake_requests WHERE status = 'pending'")->fetchColumn();
$totalAttempts  = $pdo->query("SELECT COUNT(*) FROM attempts WHERE status = 'submitted'")->fetchColumn();

$recentAttempts = $pdo->query(
    "SELECT a.id, a.score, a.max_score, a.submitted_at, u.full_name, e.title
     FROM attempts a
     JOIN users u ON u.id = a.student_id
     JOIN exams e ON e.id = a.exam_id
     WHERE a.status = 'submitted'
     ORDER BY a.submitted_at DESC
     LIMIT 5"
)->fetchAll();

$activeExams = $pdo->query(
    "SELECT id, title, opens_at, closes_at FROM exams
     ORDER BY created_at DESC
     LIMIT 5"
)->fetchAll();

require __DIR__ . '/_layout_top.php';
?>

<div class="stat-grid">
    <div class="stat-card">
        <div class="stat-label">Questions in bank</div>
        <div class="stat-value"><?= (int)$totalQuestions ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Exams created</div>
        <div class="stat-value"><?= (int)$totalExams ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Submitted attempts</div>
        <div class="stat-value"><?= (int)$totalAttempts ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Pending retakes</div>
        <div class="stat-value"><?= (int)$pendingRetakes ?></div>
    </div>
</div>

<div class="dash-panel">
    <div class="dash-panel-header">
        <h2>Recent attempts</h2>
        <a href="results.php" class="btn btn-outline" style="padding:8px 16px;font-size:13px;">View all</a>
    </div>

    <?php if (empty($recentAttempts)): ?>
        <div class="empty-state">No exams have been submitted yet.</div>
    <?php else: ?>
        <table class="dash-table">
            <thead>
                <tr>
                    <th>Student</th>
                    <th>Exam</th>
                    <th>Score</th>
                    <th>Submitted</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($recentAttempts as $row): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['full_name']) ?></td>
                        <td><?= htmlspecialchars($row['title']) ?></td>
                        <td><?= $row['score'] !== null ? $row['score'] . ' / ' . $row['max_score'] : '—' ?></td>
                        <td><?= date('M j, Y g:i A', strtotime($row['submitted_at'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<div class="dash-panel">
    <div class="dash-panel-header">
        <h2>Exams</h2>
        <a href="exams.php" class="btn btn-outline" style="padding:8px 16px;font-size:13px;">Manage exams</a>
    </div>

    <?php if (empty($activeExams)): ?>
        <div class="empty-state">No exams created yet. Head to Exam Manager to build your first one.</div>
    <?php else: ?>
        <table class="dash-table">
            <thead>
                <tr>
                    <th>Title</th>
                    <th>Opens</th>
                    <th>Closes</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($activeExams as $exam):
                    $now = new DateTime();
                    $opens = $exam['opens_at'] ? new DateTime($exam['opens_at']) : null;
                    $closes = $exam['closes_at'] ? new DateTime($exam['closes_at']) : null;

                    if ($opens && $now < $opens) {
                        $status = ['label' => 'Scheduled', 'class' => 'badge-yellow'];
                    } elseif ($closes && $now > $closes) {
                        $status = ['label' => 'Closed', 'class' => 'badge-gray'];
                    } else {
                        $status = ['label' => 'Open', 'class' => 'badge-green'];
                    }
                ?>
                    <tr>
                        <td><?= htmlspecialchars($exam['title']) ?></td>
                        <td><?= $exam['opens_at'] ? date('M j, Y g:i A', strtotime($exam['opens_at'])) : '—' ?></td>
                        <td><?= $exam['closes_at'] ? date('M j, Y g:i A', strtotime($exam['closes_at'])) : '—' ?></td>
                        <td><span class="badge <?= $status['class'] ?>"><?= $status['label'] ?></span></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/_layout_bottom.php'; ?>
