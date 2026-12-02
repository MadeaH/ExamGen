<?php
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/images.php';
require_role('admin');

$pageTitle = 'Question Bank';
$activeNav = 'questions';

if (isset($_GET['delete'])) {
    try {
        $imageStmt = $pdo->prepare("SELECT image_path FROM questions WHERE id = ?");
        $imageStmt->execute([(int)$_GET['delete']]);
        $imagePath = $imageStmt->fetchColumn();

        $stmt = $pdo->prepare("DELETE FROM questions WHERE id = ?");
        $stmt->execute([(int)$_GET['delete']]);
        delete_question_image($imagePath);
        header('Location: questions.php');
    } catch (PDOException $e) {
        header('Location: questions.php?error=in_use');
    }
    exit;
}

$subject = $_GET['subject'] ?? '';
$type = $_GET['type'] ?? '';

$sql = "SELECT * FROM questions WHERE 1=1";
$params = [];

if ($subject !== '') { $sql .= " AND subject = ?"; $params[] = $subject; }
if ($type !== '') { $sql .= " AND type = ?"; $params[] = $type; }

$sql .= " ORDER BY created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$questions = $stmt->fetchAll();

$subjects = $pdo->query("SELECT DISTINCT subject FROM questions ORDER BY subject")->fetchAll(PDO::FETCH_COLUMN);

$typeLabels = [
    'multiple_choice' => 'Multiple Choice',
    'multi_select'    => 'Multi-Select',
    'true_false'      => 'True/False',
    'matching'        => 'Matching',
    'ordering'        => 'Ordering',
    'fill_blank'      => 'Fill in the Blank',
    'categorization'  => 'Categorization',
];

require __DIR__ . '/_layout_top.php';
?>

<?php if (($_GET['error'] ?? '') === 'in_use'): ?>
    <div class="alert alert-error">That question is used in an exam, so it can't be deleted. Remove it from the exam first (only possible if no student has answered it).</div>
<?php endif; ?>

<div class="dash-panel">
    <div class="dash-panel-header">
        <h2>Filter questions</h2>
        <div style="display:flex; gap:10px;">
            <a href="question_import.php" class="btn btn-outline" style="padding:8px 16px;font-size:13px;">Bulk Import</a>
            <a href="question_new.php" class="btn btn-primary" style="padding:8px 16px;font-size:13px;">New Question</a>
        </div>
    </div>

    <form method="GET" style="display:flex; gap:12px;">
        <select name="subject" class="filter-select" onchange="this.form.submit()">
            <option value="">All Subjects</option>
            <?php foreach ($subjects as $s): ?>
                <option value="<?= htmlspecialchars($s) ?>" <?= $subject === $s ? 'selected' : '' ?>><?= htmlspecialchars($s) ?></option>
            <?php endforeach; ?>
        </select>

        <select name="type" class="filter-select" onchange="this.form.submit()">
            <option value="">All Types</option>
            <?php foreach ($typeLabels as $key => $label): ?>
                <option value="<?= $key ?>" <?= $type === $key ? 'selected' : '' ?>><?= $label ?></option>
            <?php endforeach; ?>
        </select>
    </form>
</div>

<div class="dash-panel">
    <div class="dash-panel-header">
        <h2>All questions (<?= count($questions) ?>)</h2>
    </div>

    <?php if (empty($questions)): ?>
        <div class="empty-state">No questions match these filters yet.</div>
    <?php else: ?>
        <table class="dash-table">
            <thead>
                <tr>
                    <th>Prompt</th>
                    <th>Type</th>
                    <th>Subject</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($questions as $q): ?>
                    <tr>
                        <td><?= htmlspecialchars(mb_strimwidth($q['prompt'], 0, 70, '...')) ?><?php if ($q['image_path']): ?> <span class="badge badge-gray">Image</span><?php endif; ?></td>
                        <td><?= $typeLabels[$q['type']] ?? $q['type'] ?></td>
                        <td><?= htmlspecialchars($q['subject']) ?></td>
                        <td style="text-align:right;">
                            <a href="question_edit.php?id=<?= $q['id'] ?>" style="margin-right:14px; font-weight:600; color:var(--green);">Edit</a>
                            <a href="questions.php?delete=<?= $q['id'] ?>" style="font-weight:600; color:#9b2c2c;" onclick="return confirm('Delete this question?')">Delete</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<style>
.filter-select {
    padding: 10px 14px;
    border: 1px solid var(--border);
    border-radius: var(--radius-sm);
    font-size: 14px;
    font-family: inherit;
    color: var(--text-dark);
    background: #fff;
}
</style>

<?php require __DIR__ . '/_layout_bottom.php'; ?>
