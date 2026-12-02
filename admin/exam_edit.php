<?php
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

$pageTitle = 'Edit Exam';
$activeNav = 'exams';
$error = '';

$examId = (int)($_GET['id'] ?? 0);

$examStmt = $pdo->prepare("SELECT * FROM exams WHERE id = ?");
$examStmt->execute([$examId]);
$exam = $examStmt->fetch();

if (!$exam) {
    die('Exam not found.');
}

if (isset($_POST['regenerate_link'])) {
    $newToken = bin2hex(random_bytes(16));
    $pdo->prepare("UPDATE exam_links SET token = ? WHERE exam_id = ?")->execute([$newToken, $examId]);
    header('Location: exam_edit.php?id=' . $examId);
    exit;
}

$subject = $_GET['subject'] ?? '';

$sql = "SELECT * FROM questions WHERE 1=1";
$params = [];
if ($subject !== '') { $sql .= " AND subject = ?"; $params[] = $subject; }
$sql .= " ORDER BY subject, created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$questions = $stmt->fetchAll();

$subjects = $pdo->query("SELECT DISTINCT subject FROM questions ORDER BY subject")->fetchAll(PDO::FETCH_COLUMN);

$selectedStmt = $pdo->prepare("SELECT question_id FROM exam_questions WHERE exam_id = ?");
$selectedStmt->execute([$examId]);
$selectedQuestionIds = array_map('intval', $selectedStmt->fetchAll(PDO::FETCH_COLUMN));

$pointsStmt = $pdo->prepare("SELECT question_id, points FROM exam_questions WHERE exam_id = ?");
$pointsStmt->execute([$examId]);
$pointsByQuestion = [];
foreach ($pointsStmt->fetchAll() as $pointsRow) {
    $pointsByQuestion[(int)$pointsRow['question_id']] = (int)$pointsRow['points'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['regenerate_link'])) {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $timeLimit = $_POST['time_limit_min'] !== '' ? (int)$_POST['time_limit_min'] : null;
    $shuffleQ = isset($_POST['shuffle_questions']) ? 1 : 0;
    $shuffleO = isset($_POST['shuffle_options']) ? 1 : 0;
    $opensAt = $_POST['opens_at'] !== '' ? $_POST['opens_at'] : null;
    $closesAt = $_POST['closes_at'] !== '' ? $_POST['closes_at'] : null;
    $newSelection = array_map('intval', $_POST['question_ids'] ?? []);

    $restoreForm = function () use (&$exam, &$selectedQuestionIds, $title, $description, $timeLimit, $shuffleQ, $shuffleO, $opensAt, $closesAt, $newSelection) {
        $exam['title'] = $title;
        $exam['description'] = $description;
        $exam['time_limit_min'] = $timeLimit;
        $exam['shuffle_questions'] = $shuffleQ;
        $exam['shuffle_options'] = $shuffleO;
        $exam['opens_at'] = $opensAt;
        $exam['closes_at'] = $closesAt;
        $selectedQuestionIds = $newSelection;
    };

    if ($title === '' || empty($newSelection)) {
        $error = 'Please give the exam a title and select at least one question.';
        $restoreForm();
    } else {
        $currentStmt = $pdo->prepare("SELECT id, question_id FROM exam_questions WHERE exam_id = ?");
        $currentStmt->execute([$examId]);
        $currentMap = [];
        foreach ($currentStmt->fetchAll() as $row) {
            $currentMap[(int)$row['question_id']] = (int)$row['id'];
        }

        $removedQuestionIds = array_diff(array_keys($currentMap), $newSelection);
        $answeredRemoved = 0;

        if (!empty($removedQuestionIds)) {
            $removedRowIds = array_values(array_map(fn($qid) => $currentMap[$qid], $removedQuestionIds));
            $placeholders = implode(',', array_fill(0, count($removedRowIds), '?'));
            $usedStmt = $pdo->prepare("SELECT COUNT(DISTINCT exam_question_id) FROM attempt_answers WHERE exam_question_id IN ($placeholders)");
            $usedStmt->execute($removedRowIds);
            $answeredRemoved = (int)$usedStmt->fetchColumn();
        }

        if ($answeredRemoved > 0) {
            $error = $answeredRemoved . ' question' . ($answeredRemoved === 1 ? '' : 's') . ' you unticked ' . ($answeredRemoved === 1 ? 'has' : 'have') . ' already been answered by students, so removing ' . ($answeredRemoved === 1 ? 'it' : 'them') . ' would erase part of their results. Tick ' . ($answeredRemoved === 1 ? 'it' : 'them') . ' again, or create a new exam instead. Nothing was saved.';
            $restoreForm();
        } else {
            $pdo->beginTransaction();

            $updateStmt = $pdo->prepare(
                "UPDATE exams SET title = ?, description = ?, time_limit_min = ?, shuffle_questions = ?, shuffle_options = ?, opens_at = ?, closes_at = ? WHERE id = ?"
            );
            $updateStmt->execute([$title, $description ?: null, $timeLimit, $shuffleQ, $shuffleO, $opensAt, $closesAt, $examId]);

            if (!empty($removedQuestionIds)) {
                $deleteStmt = $pdo->prepare("DELETE FROM exam_questions WHERE id = ?");
                foreach ($removedQuestionIds as $qid) {
                    $deleteStmt->execute([$currentMap[$qid]]);
                }
            }

            $insertStmt = $pdo->prepare("INSERT INTO exam_questions (exam_id, question_id, position, points) VALUES (?, ?, ?, ?)");
            $positionStmt = $pdo->prepare("UPDATE exam_questions SET position = ?, points = ? WHERE id = ?");
            $pointsInput = $_POST['points'] ?? [];

            foreach (array_values($newSelection) as $i => $qid) {
                $pts = max(1, min(100, (int)($pointsInput[$qid] ?? 1)));
                if (isset($currentMap[$qid])) {
                    $positionStmt->execute([$i + 1, $pts, $currentMap[$qid]]);
                } else {
                    $insertStmt->execute([$examId, $qid, $i + 1, $pts]);
                }
            }

            $pdo->commit();
            header('Location: exams.php');
            exit;
        }
    }
}

require __DIR__ . '/_layout_top.php';

function fmtDatetimeLocal($value) {
    if (!$value) return '';
    return date('Y-m-d\TH:i', strtotime($value));
}
?>

<div class="dash-panel">
    <div class="dash-panel-header">
        <h2>Filter question picker</h2>
    </div>
    <form method="GET" style="display:flex; gap:12px;">
        <input type="hidden" name="id" value="<?= $examId ?>">
        <select name="subject" class="filter-select" onchange="this.form.submit()">
            <option value="">All Subjects</option>
            <?php foreach ($subjects as $s): ?>
                <option value="<?= htmlspecialchars($s) ?>" <?= $subject === $s ? 'selected' : '' ?>><?= htmlspecialchars($s) ?></option>
            <?php endforeach; ?>
        </select>
    </form>
</div>

<div class="dash-panel">
    <div class="dash-panel-header">
        <h2>Edit exam</h2>
        <div style="display:flex; gap:10px;">
            <form method="POST" onsubmit="return confirm('Generate a new link? The old link will stop working.')">
                <button type="submit" name="regenerate_link" value="1" class="btn btn-outline" style="padding:8px 16px;font-size:13px;">Regenerate Link</button>
            </form>
            <a href="exams.php" class="btn btn-outline" style="padding:8px 16px;font-size:13px;">Back to exams</a>
        </div>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="exam_edit.php?id=<?= $examId ?>&subject=<?= urlencode($subject) ?>">
        <div class="form-group">
            <label>Exam title</label>
            <input type="text" name="title" value="<?= htmlspecialchars($exam['title']) ?>" required>
        </div>

        <div class="form-group">
            <label>Description (optional)</label>
            <textarea name="description" rows="2"><?= htmlspecialchars($exam['description'] ?? '') ?></textarea>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label>Time limit (minutes, optional)</label>
                <input type="number" name="time_limit_min" min="1" value="<?= htmlspecialchars($exam['time_limit_min'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Opens at (optional)</label>
                <input type="datetime-local" name="opens_at" value="<?= fmtDatetimeLocal($exam['opens_at']) ?>">
            </div>
            <div class="form-group">
                <label>Closes at (optional)</label>
                <input type="datetime-local" name="closes_at" value="<?= fmtDatetimeLocal($exam['closes_at']) ?>">
            </div>
        </div>

        <div class="form-row">
            <label class="checkbox-label"><input type="checkbox" name="shuffle_questions" <?= $exam['shuffle_questions'] ? 'checked' : '' ?>> Shuffle question order per student</label>
            <label class="checkbox-label"><input type="checkbox" name="shuffle_options" <?= $exam['shuffle_options'] ? 'checked' : '' ?>> Shuffle answer options per student</label>
        </div>

        <div class="dash-panel" style="background:var(--bg-soft); margin-top:24px;">
            <div class="dash-panel-header">
                <h2>Select questions</h2>
                <span style="font-size:13px; color:var(--text-muted);"><span id="selectedCount">0</span> selected</span>
            </div>

            <?php if (empty($questions)): ?>
                <div class="empty-state">No questions match this filter.</div>
            <?php else: ?>
                <div class="question-picker">
                    <?php foreach ($questions as $q): ?>
                        <label class="picker-row">
                            <input type="checkbox" name="question_ids[]" value="<?= $q['id'] ?>" onchange="updateCount()" <?= in_array((int)$q['id'], $selectedQuestionIds) ? 'checked' : '' ?>>
                            <span class="picker-prompt"><?= htmlspecialchars(mb_strimwidth($q['prompt'], 0, 80, '...')) ?></span>
                            <span class="badge badge-gray"><?= htmlspecialchars($q['subject']) ?></span>
                            <span class="pts-wrap"><input type="number" class="pts-input" name="points[<?= $q['id'] ?>]" min="1" max="100" value="<?= max(1, (int)($_POST['points'][$q['id']] ?? $pointsByQuestion[(int)$q['id']] ?? 1)) ?>" title="Points for this question"> pts</span>
                        </label>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <button type="submit" class="btn btn-primary" style="margin-top:20px;">Save Changes</button>
    </form>
</div>

<script>
function updateCount() {
    const checked = document.querySelectorAll('input[name="question_ids[]"]:checked').length;
    document.getElementById('selectedCount').textContent = checked;
    document.querySelectorAll('.picker-row').forEach(function(row) {
        row.querySelector('.pts-input').disabled = !row.querySelector('input[type="checkbox"]').checked;
    });
}
updateCount();
</script>

<style>
.checkbox-label { display: flex; align-items: center; gap: 8px; font-size: 14px; font-weight: 500; }
.question-picker { max-height: 360px; overflow-y: auto; border: 1px solid var(--border); border-radius: var(--radius-sm); background: #fff; }
.picker-row { display: flex; align-items: center; gap: 12px; padding: 12px 16px; border-bottom: 1px solid var(--border); font-size: 14px; cursor: pointer; }
.picker-row:last-child { border-bottom: none; }
.picker-row:hover { background: var(--bg-soft); }
.picker-prompt { flex: 1; }
.pts-wrap { display: flex; align-items: center; gap: 6px; font-size: 12px; color: var(--text-muted); }
.pts-input { width: 58px; padding: 6px 8px; border: 1px solid var(--border); border-radius: var(--radius-sm); font-size: 13px; }
.form-row { display: flex; gap: 20px; }
.form-row .form-group { flex: 1; }
.filter-select { padding: 10px 14px; border: 1px solid var(--border); border-radius: var(--radius-sm); font-size: 14px; font-family: inherit; color: var(--text-dark); background: #fff; }
</style>

<?php require __DIR__ . '/_layout_bottom.php'; ?>
