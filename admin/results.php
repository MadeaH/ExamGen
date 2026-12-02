<?php
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

$pageTitle = 'Results';
$activeNav = 'results';

$examFilter = $_GET['exam_id'] ?? '';

$sql = "SELECT a.*, u.full_name, e.title
        FROM attempts a
        JOIN users u ON u.id = a.student_id
        JOIN exams e ON e.id = a.exam_id
        WHERE a.status = 'submitted'";
$params = [];

if ($examFilter !== '') {
    $sql .= " AND a.exam_id = ?";
    $params[] = $examFilter;
}

$sql .= " ORDER BY a.submitted_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$attempts = $stmt->fetchAll();

$exams = $pdo->query("SELECT id, title FROM exams ORDER BY title")->fetchAll();

require __DIR__ . '/_layout_top.php';
?>

<div class="dash-panel">
    <div class="dash-panel-header">
        <h2>Submitted attempts</h2>
        <div style="display:flex; gap:12px; align-items:center; flex-wrap:wrap;">
        <a href="<?= $examFilter !== '' ? 'exam_stats.php?id=' . (int)$examFilter : 'exam_stats.php' ?>" class="btn btn-outline" style="padding:8px 16px;font-size:13px;">Statistics</a>
        <a href="results_export.php?exam_id=<?= urlencode($examFilter) ?>" class="btn btn-outline" style="padding:8px 16px;font-size:13px;">Export CSV</a>
        <form method="GET">
            <select name="exam_id" class="filter-select" onchange="this.form.submit()">
                <option value="">All Exams</option>
                <?php foreach ($exams as $e): ?>
                    <option value="<?= $e['id'] ?>" <?= $examFilter == $e['id'] ? 'selected' : '' ?>><?= htmlspecialchars($e['title']) ?></option>
                <?php endforeach; ?>
            </select>
        </form>
        </div>
    </div>

    <?php if (empty($attempts)): ?>
        <div class="empty-state">No submitted attempts match this filter.</div>
    <?php else: ?>
        <table class="dash-table">
            <thead>
                <tr>
                    <th>Student</th>
                    <th>Exam</th>
                    <th>Score</th>
                    <th>Submitted</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($attempts as $a):
                    $percent = $a['max_score'] > 0 ? round(($a['score'] / $a['max_score']) * 100) : 0;
                ?>
                    <tr>
                        <td><?= htmlspecialchars($a['full_name']) ?></td>
                        <td><?= htmlspecialchars($a['title']) ?></td>
                        <td><?= $a['score'] ?> / <?= $a['max_score'] ?> (<?= $percent ?>%)</td>
                        <td><?= date('M j, Y g:i A', strtotime($a['submitted_at'])) ?></td>
                        <td style="text-align:right;">
                            <a href="result_detail.php?attempt=<?= $a['id'] ?>" style="font-weight:600; color:var(--green);">Review</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/_layout_bottom.php'; ?>
