<?php
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

$pageTitle = 'New Exam';
$activeNav = 'exams';
$error = '';

$questions = $pdo->query("SELECT * FROM questions ORDER BY subject, created_at DESC")->fetchAll();
$subjects = array_values(array_unique(array_column($questions, 'subject')));
sort($subjects);

$typeLabels = [
    'multiple_choice' => 'Multiple Choice',
    'multi_select'    => 'Multi-Select',
    'true_false'      => 'True/False',
    'matching'        => 'Matching',
    'ordering'        => 'Ordering',
    'fill_blank'      => 'Fill in the Blank',
    'categorization'  => 'Categorization',
];

$old = [
    'title' => '',
    'description' => '',
    'time_limit_min' => '',
    'opens_at' => '',
    'closes_at' => '',
    'shuffle_questions' => true,
    'shuffle_options' => true,
    'question_ids' => [],
    'points' => [],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['title'] = trim($_POST['title'] ?? '');
    $old['description'] = trim($_POST['description'] ?? '');
    $old['time_limit_min'] = $_POST['time_limit_min'] ?? '';
    $old['opens_at'] = $_POST['opens_at'] ?? '';
    $old['closes_at'] = $_POST['closes_at'] ?? '';
    $old['shuffle_questions'] = isset($_POST['shuffle_questions']);
    $old['shuffle_options'] = isset($_POST['shuffle_options']);
    $old['question_ids'] = array_map('intval', $_POST['question_ids'] ?? []);
    $old['points'] = $_POST['points'] ?? [];

    $title = $old['title'];
    $description = $old['description'];
    $timeLimit = $old['time_limit_min'] !== '' ? (int)$old['time_limit_min'] : null;
    $shuffleQ = $old['shuffle_questions'] ? 1 : 0;
    $shuffleO = $old['shuffle_options'] ? 1 : 0;
    $opensAt = $old['opens_at'] !== '' ? $old['opens_at'] : null;
    $closesAt = $old['closes_at'] !== '' ? $old['closes_at'] : null;
    $selectedQuestions = $old['question_ids'];

    if ($title === '' || empty($selectedQuestions)) {
        $error = 'Please give the exam a title and select at least one question.';
    } else {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare(
            "INSERT INTO exams (created_by, title, description, time_limit_min, shuffle_questions, shuffle_options, opens_at, closes_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([$_SESSION['user_id'], $title, $description ?: null, $timeLimit, $shuffleQ, $shuffleO, $opensAt, $closesAt]);
        $examId = $pdo->lastInsertId();

        $eqStmt = $pdo->prepare("INSERT INTO exam_questions (exam_id, question_id, position, points) VALUES (?, ?, ?, ?)");
        foreach (array_values($selectedQuestions) as $i => $qid) {
            $pts = max(1, min(100, (int)($old['points'][$qid] ?? 1)));
            $eqStmt->execute([$examId, (int)$qid, $i + 1, $pts]);
        }

        $token = bin2hex(random_bytes(16));
        $linkStmt = $pdo->prepare("INSERT INTO exam_links (exam_id, token) VALUES (?, ?)");
        $linkStmt->execute([$examId, $token]);

        $pdo->commit();
        header('Location: exams.php');
        exit;
    }
}

require __DIR__ . '/_layout_top.php';
?>

<div class="dash-panel">
    <div class="dash-panel-header">
        <h2>Create a new exam</h2>
        <a href="exams.php" class="btn btn-outline" style="padding:8px 16px;font-size:13px;">Back to exams</a>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="exam_new.php">
        <div class="form-group">
            <label>Exam title</label>
            <input type="text" name="title" placeholder="e.g. Midterm Exam - Biology" value="<?= htmlspecialchars($old['title']) ?>" required>
        </div>

        <div class="form-group">
            <label>Description (optional)</label>
            <textarea name="description" rows="2" placeholder="Instructions shown to students before starting"><?= htmlspecialchars($old['description']) ?></textarea>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label>Time limit (minutes, optional)</label>
                <input type="number" name="time_limit_min" placeholder="e.g. 60" min="1" value="<?= htmlspecialchars($old['time_limit_min']) ?>">
            </div>
            <div class="form-group">
                <label>Opens at (optional)</label>
                <input type="datetime-local" name="opens_at" value="<?= htmlspecialchars($old['opens_at']) ?>">
            </div>
            <div class="form-group">
                <label>Closes at (optional)</label>
                <input type="datetime-local" name="closes_at" value="<?= htmlspecialchars($old['closes_at']) ?>">
            </div>
        </div>

        <div class="form-row">
            <label class="checkbox-label"><input type="checkbox" name="shuffle_questions" <?= $old['shuffle_questions'] ? 'checked' : '' ?>> Shuffle question order per student</label>
            <label class="checkbox-label"><input type="checkbox" name="shuffle_options" <?= $old['shuffle_options'] ? 'checked' : '' ?>> Shuffle answer options per student</label>
        </div>

        <div class="dash-panel" style="background:var(--bg-soft); margin-top:24px;">
            <div class="dash-panel-header">
                <h2>Select questions</h2>
                <span style="font-size:13px; color:var(--text-muted);"><span id="selectedCount">0</span> selected</span>
            </div>

            <?php if (empty($questions)): ?>
                <div class="empty-state">Your question bank is empty. Add questions first.</div>
            <?php else: ?>
                <div class="picker-filters">
                    <select id="subjectFilter" class="filter-select">
                        <option value="">All Subjects</option>
                        <?php foreach ($subjects as $s): ?>
                            <option value="<?= htmlspecialchars($s) ?>"><?= htmlspecialchars($s) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="autopick">
                    <div class="autopick-title">Auto-pick random questions</div>
                    <p class="autopick-help">Picks from the subject chosen above. Enter how many questions you want, then press the button. You can still tick or untick questions afterwards.</p>
                    <div class="autopick-row">
                        <div class="autopick-field">
                            <label for="pickCount">Number of questions</label>
                            <input type="number" id="pickCount" min="1" value="10">
                            <span class="avail" id="availCount"></span>
                        </div>
                        <div class="autopick-actions">
                            <button type="button" class="btn btn-primary" id="autoPickBtn" style="padding:10px 16px;font-size:13px;">Pick randomly</button>
                            <button type="button" class="btn btn-outline" id="clearBtn" style="padding:10px 16px;font-size:13px;">Clear</button>
                        </div>
                    </div>
                    <div id="autopickMessage" class="autopick-message"></div>
                </div>

                <div class="question-picker">
                    <?php foreach ($questions as $q): ?>
                        <label class="picker-row" data-subject="<?= htmlspecialchars($q['subject']) ?>">
                            <input type="checkbox" name="question_ids[]" value="<?= $q['id'] ?>" onchange="updateCount()" <?= in_array((int)$q['id'], $old['question_ids']) ? 'checked' : '' ?>>
                            <span class="picker-prompt"><?= htmlspecialchars(mb_strimwidth($q['prompt'], 0, 80, '...')) ?></span>
                            <span class="badge badge-gray"><?= $typeLabels[$q['type']] ?? $q['type'] ?></span>
                            <span class="badge badge-gray"><?= htmlspecialchars($q['subject']) ?></span>
                            <span class="pts-wrap"><input type="number" class="pts-input" name="points[<?= $q['id'] ?>]" min="1" max="100" value="<?= max(1, (int)($old['points'][$q['id']] ?? 1)) ?>" title="Points for this question"> pts</span>
                        </label>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <button type="submit" class="btn btn-primary" style="margin-top:20px;">Create Exam</button>
    </form>
</div>

<script>
const rows = Array.from(document.querySelectorAll('.picker-row'));
const subjectFilter = document.getElementById('subjectFilter');

function updateCount() {
    const checked = document.querySelectorAll('input[name="question_ids[]"]:checked').length;
    document.getElementById('selectedCount').textContent = checked;
    rows.forEach(function(row) {
        row.querySelector('.pts-input').disabled = !row.querySelector('input[type="checkbox"]').checked;
    });
}

function poolRows() {
    const subject = subjectFilter.value;
    return rows.filter(function(row) {
        return subject === '' || row.dataset.subject === subject;
    });
}

function applyFilter() {
    const pool = poolRows();
    rows.forEach(function(row) {
        row.style.display = pool.indexOf(row) !== -1 ? '' : 'none';
    });
    document.getElementById('availCount').textContent = pool.length + ' available';
}

function shuffleArray(arr) {
    for (let i = arr.length - 1; i > 0; i--) {
        const j = Math.floor(Math.random() * (i + 1));
        const tmp = arr[i];
        arr[i] = arr[j];
        arr[j] = tmp;
    }
    return arr;
}

function setChecked(row, value) {
    row.querySelector('input[type="checkbox"]').checked = value;
}

function autoPick() {
    const message = document.getElementById('autopickMessage');
    const want = Math.max(0, parseInt(document.getElementById('pickCount').value, 10) || 0);
    const pool = shuffleArray(poolRows().slice());
    const take = Math.min(want, pool.length);

    rows.forEach(function(row) { setChecked(row, false); });
    for (let i = 0; i < take; i++) {
        setChecked(pool[i], true);
    }
    updateCount();

    if (take === 0) {
        message.className = 'autopick-message warn';
        message.textContent = 'Nothing was picked. Enter how many questions you want.';
    } else if (want > pool.length) {
        message.className = 'autopick-message warn';
        message.textContent = 'Picked all ' + take + ' available questions (you asked for ' + want + ').';
    } else {
        message.className = 'autopick-message ok';
        message.textContent = 'Picked ' + take + ' random questions. Press Pick randomly again to re-roll.';
    }
}

if (subjectFilter) {
    subjectFilter.addEventListener('change', applyFilter);
    document.getElementById('autoPickBtn').addEventListener('click', autoPick);
    document.getElementById('clearBtn').addEventListener('click', function() {
        rows.forEach(function(row) { setChecked(row, false); });
        document.getElementById('autopickMessage').textContent = '';
        updateCount();
    });
    applyFilter();
}

updateCount();
</script>

<style>
.form-row { display: flex; gap: 20px; }
.form-row .form-group { flex: 1; }
.filter-select { padding: 10px 14px; border: 1px solid var(--border); border-radius: var(--radius-sm); font-size: 14px; font-family: inherit; color: var(--text-dark); background: #fff; }
.checkbox-label { display: flex; align-items: center; gap: 8px; font-size: 14px; font-weight: 500; }
.picker-filters { display: flex; gap: 12px; margin-bottom: 16px; }
.autopick { background: #fff; border: 1px solid var(--border); border-radius: var(--radius-sm); padding: 18px; margin-bottom: 16px; }
.autopick-title { font-size: 14px; font-weight: 700; color: var(--text-dark); }
.autopick-help { font-size: 13px; color: var(--text-muted); margin: 6px 0 14px; }
.autopick-row { display: flex; gap: 16px; align-items: flex-end; flex-wrap: wrap; }
.autopick-field { display: flex; flex-direction: column; gap: 4px; }
.autopick-field label { font-size: 13px; font-weight: 600; }
.autopick-field input { width: 90px; padding: 9px 10px; border: 1px solid var(--border); border-radius: var(--radius-sm); font-size: 14px; }
.avail { font-size: 12px; color: var(--text-muted); }
.autopick-actions { display: flex; gap: 8px; margin-left: auto; }
.autopick-message { font-size: 13px; margin-top: 12px; }
.autopick-message.ok { color: var(--green-dark); }
.autopick-message.warn { color: #8a6d1a; }
.question-picker { max-height: 360px; overflow-y: auto; border: 1px solid var(--border); border-radius: var(--radius-sm); background: #fff; }
.picker-row { display: flex; align-items: center; gap: 12px; padding: 12px 16px; border-bottom: 1px solid var(--border); font-size: 14px; cursor: pointer; }
.picker-row:last-child { border-bottom: none; }
.picker-row:hover { background: var(--bg-soft); }
.picker-prompt { flex: 1; }
.pts-wrap { display: flex; align-items: center; gap: 6px; font-size: 12px; color: var(--text-muted); }
.pts-input { width: 58px; padding: 6px 8px; border: 1px solid var(--border); border-radius: var(--radius-sm); font-size: 13px; }
</style>

<?php require __DIR__ . '/_layout_bottom.php'; ?>
