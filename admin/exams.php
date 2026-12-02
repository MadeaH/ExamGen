<?php
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

$pageTitle = 'Exam Manager';
$activeNav = 'exams';

if (isset($_GET['delete'])) {
    try {
        $stmt = $pdo->prepare("DELETE FROM exams WHERE id = ?");
        $stmt->execute([(int)$_GET['delete']]);
        header('Location: exams.php');
    } catch (PDOException $e) {
        header('Location: exams.php?error=has_attempts');
    }
    exit;
}

$baseUrl = (isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . dirname(dirname($_SERVER['SCRIPT_NAME']));

$exams = $pdo->query(
    "SELECT e.*, l.token,
        (SELECT COUNT(*) FROM exam_questions eq WHERE eq.exam_id = e.id) AS question_count
     FROM exams e
     LEFT JOIN exam_links l ON l.exam_id = e.id
     ORDER BY e.created_at DESC"
)->fetchAll();

require __DIR__ . '/_layout_top.php';
?>

<?php if (($_GET['error'] ?? '') === 'has_attempts'): ?>
    <div class="alert alert-error">That exam has student attempts, so it can't be deleted without erasing their results.</div>
<?php endif; ?>

<div class="dash-panel">
    <div class="dash-panel-header">
        <h2>All exams (<?= count($exams) ?>)</h2>
        <a href="exam_new.php" class="btn btn-primary" style="padding:8px 16px;font-size:13px;">New Exam</a>
    </div>

    <?php if (empty($exams)): ?>
        <div class="empty-state">No exams created yet.</div>
    <?php else: ?>
        <table class="dash-table">
            <thead>
                <tr>
                    <th>Title</th>
                    <th>Questions</th>
                    <th>Opens</th>
                    <th>Closes</th>
                    <th>Shareable link</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($exams as $exam): ?>
                    <tr>
                        <td><?= htmlspecialchars($exam['title']) ?></td>
                        <td><?= (int)$exam['question_count'] ?></td>
                        <td><?= $exam['opens_at'] ? date('M j, Y g:i A', strtotime($exam['opens_at'])) : '—' ?></td>
                        <td><?= $exam['closes_at'] ? date('M j, Y g:i A', strtotime($exam['closes_at'])) : '—' ?></td>
                        <td>
                            <?php if ($exam['token']): ?>
                                <input type="text" readonly value="<?= htmlspecialchars($baseUrl) ?>/exam.php?token=<?= htmlspecialchars($exam['token']) ?>" onclick="this.select()" class="link-field">
                            <?php else: ?>
                                <span class="badge badge-gray">Not generated</span>
                            <?php endif; ?>
                        </td>
                        <td style="text-align:right; white-space:nowrap;">
                            <a href="exam_edit.php?id=<?= $exam['id'] ?>" style="margin-right:14px; font-weight:600; color:var(--green);">Edit</a>
                            <a href="exam_stats.php?id=<?= $exam['id'] ?>" style="margin-right:14px; font-weight:600; color:var(--green);">Stats</a>
                            <a href="exam_print.php?id=<?= $exam['id'] ?>" style="margin-right:14px; font-weight:600; color:var(--green);">Print</a>
                            <a href="exams.php?delete=<?= $exam['id'] ?>" style="font-weight:600; color:#9b2c2c;" onclick="return confirm('Delete this exam?')">Delete</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<style>
.link-field {
    width: 220px;
    padding: 8px 10px;
    border: 1px solid var(--border);
    border-radius: var(--radius-sm);
    font-size: 12px;
    color: var(--text-muted);
    background: var(--bg-soft);
}
</style>

<?php require __DIR__ . '/_layout_bottom.php'; ?>
