<?php
session_start();
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_role('student');

$attemptId = (int)($_GET['attempt'] ?? 0);

$attemptStmt = $pdo->prepare("SELECT * FROM attempts WHERE id = ? AND student_id = ?");
$attemptStmt->execute([$attemptId, $_SESSION['user_id']]);
$attempt = $attemptStmt->fetch();

if (!$attempt) {
    die('Attempt not found.');
}

if ($attempt['status'] === 'submitted') {
    header('Location: result.php?attempt=' . $attemptId);
    exit;
}

$examStmt = $pdo->prepare("SELECT * FROM exams WHERE id = ?");
$examStmt->execute([$attempt['exam_id']]);
$exam = $examStmt->fetch();

$orderedExamQuestionIds = json_decode($attempt['question_order'], true) ?: [];
mt_srand($attemptId);
$draft = !empty($attempt['draft']) ? (json_decode($attempt['draft'], true) ?: []) : [];

$questions = [];
foreach ($orderedExamQuestionIds as $eqId) {
    $qStmt = $pdo->prepare(
        "SELECT eq.id AS exam_question_id, eq.points, q.*
         FROM exam_questions eq JOIN questions q ON q.id = eq.question_id
         WHERE eq.id = ?"
    );
    $qStmt->execute([$eqId]);
    $q = $qStmt->fetch();
    if (!$q) continue;

    $optStmt = $pdo->prepare("SELECT * FROM question_options WHERE question_id = ? ORDER BY sort_order IS NULL, sort_order, id");
    $optStmt->execute([$q['id']]);
    $q['options'] = $optStmt->fetchAll();

    if ($exam['shuffle_options'] && in_array($q['type'], ['multiple_choice', 'multi_select', 'true_false'])) {
        shuffle($q['options']);
    }

    $questions[] = $q;
}

$pageTitle = $exam['title'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($exam['title']) ?> | ExamGen</title>
<link rel="stylesheet" href="assets/css/style.css">
<link rel="stylesheet" href="assets/css/exam.css">
<script src="assets/js/Sortable.min.js"></script>
</head>
<body>

<header class="exam-topbar">
    <div class="exam-topbar-title"><?= htmlspecialchars($exam['title']) ?></div>
    <span class="save-status" id="saveStatus"></span>
    <?php if ($exam['time_limit_min']): ?>
        <div class="exam-timer" id="examTimer">--:--</div>
    <?php endif; ?>
</header>

<form id="examForm" method="POST" action="submit.php">
    <input type="hidden" name="attempt_id" value="<?= $attemptId ?>">

    <div class="exam-body">
        <?php foreach ($questions as $i => $q): ?>
            <div class="exam-question" data-eqid="<?= $q['exam_question_id'] ?>">
                <div class="exam-question-number">Question <?= $i + 1 ?> of <?= count($questions) ?> &middot; <?= (int)$q['points'] ?> pt<?= (int)$q['points'] === 1 ? '' : 's' ?></div>
                <div class="exam-question-prompt"><?= nl2br(htmlspecialchars($q['prompt'])) ?></div>
                <?php if ($q['image_path']): ?><img class="question-image" src="<?= APP_URL ?>/<?= htmlspecialchars($q['image_path']) ?>" alt=""><?php endif; ?>

                <?php if ($q['type'] === 'multiple_choice' || $q['type'] === 'true_false'): ?>
                    <div class="option-list">
                        <?php foreach ($q['options'] as $opt): ?>
                            <label class="option-row">
                                <input type="radio" name="response[<?= $q['exam_question_id'] ?>]" value="<?= $opt['id'] ?>">
                                <?= htmlspecialchars($opt['label']) ?>
                            </label>
                        <?php endforeach; ?>
                    </div>

                <?php elseif ($q['type'] === 'multi_select'): ?>
                    <div class="option-list">
                        <?php foreach ($q['options'] as $opt): ?>
                            <label class="option-row">
                                <input type="checkbox" name="response[<?= $q['exam_question_id'] ?>][]" value="<?= $opt['id'] ?>">
                                <?= htmlspecialchars($opt['label']) ?>
                            </label>
                        <?php endforeach; ?>
                    </div>

                <?php elseif ($q['type'] === 'ordering'):
                    $orderOpts = $q['options'];
                    if ($exam['shuffle_options']) shuffle($orderOpts);
                ?>
                    <ul class="sortable-list" data-role="ordering">
                        <?php foreach ($orderOpts as $opt): ?>
                            <li class="sortable-item" data-id="<?= $opt['id'] ?>">
                                <span class="drag-handle">&#9776;</span> <?= htmlspecialchars($opt['label']) ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <input type="hidden" name="response[<?= $q['exam_question_id'] ?>]" class="ordering-value">

                <?php elseif ($q['type'] === 'matching'):
                    $left = array_values(array_filter($q['options'], fn($o) => json_decode($o['meta'], true)['side'] === 'left'));
                    $right = array_values(array_filter($q['options'], fn($o) => json_decode($o['meta'], true)['side'] === 'right'));
                    if ($exam['shuffle_options']) shuffle($right);
                ?>
                    <div class="matching-grid">
                        <div class="matching-col">
                            <?php foreach ($left as $l): ?>
                                <div class="matching-term"><?= htmlspecialchars($l['label']) ?></div>
                            <?php endforeach; ?>
                        </div>
                        <ul class="sortable-list matching-col" data-role="matching-pool">
                            <?php foreach ($right as $r): ?>
                                <li class="sortable-item" data-id="<?= $r['id'] ?>">
                                    <span class="drag-handle">&#9776;</span> <?= htmlspecialchars($r['label']) ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <input type="hidden" name="response[<?= $q['exam_question_id'] ?>]" class="matching-value">
                    <p class="hint-text">Drag the right-hand items so each lines up with its matching term on the left.</p>

                <?php elseif ($q['type'] === 'categorization'):
                    $buckets = [];
                    foreach ($q['options'] as $opt) {
                        $meta = json_decode($opt['meta'], true);
                        $buckets[$meta['bucket']][] = $opt;
                    }
                    $allItems = $q['options'];
                    if ($exam['shuffle_options']) shuffle($allItems);
                ?>
                    <div class="category-pool">
                        <div class="category-pool-label">Items</div>
                        <ul class="sortable-list" data-role="category-pool">
                            <?php foreach ($allItems as $opt): ?>
                                <li class="sortable-item" data-id="<?= $opt['id'] ?>">
                                    <span class="drag-handle">&#9776;</span> <?= htmlspecialchars($opt['label']) ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <div class="category-buckets">
                        <?php foreach (array_keys($buckets) as $bucketName): ?>
                            <div class="category-bucket">
                                <div class="category-bucket-label"><?= htmlspecialchars($bucketName) ?></div>
                                <ul class="sortable-list bucket-list" data-role="category-bucket" data-bucket="<?= htmlspecialchars($bucketName) ?>"></ul>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <input type="hidden" name="response[<?= $q['exam_question_id'] ?>]" class="category-value">

                <?php elseif ($q['type'] === 'fill_blank'):
                    $blankCount = count($q['options']);
                ?>
                    <div class="blank-list">
                        <?php for ($b = 1; $b <= $blankCount; $b++): ?>
                            <div class="form-group">
                                <label>Blank <?= $b ?></label>
                                <input type="text" name="response[<?= $q['exam_question_id'] ?>][]" placeholder="Your answer">
                            </div>
                        <?php endfor; ?>
                    </div>

                <?php elseif ($q['type'] === 'hotspot'):
                    $meta = json_decode($q['options'][0]['meta'], true);
                ?>
                    <div class="hotspot-note">This question type needs an image and isn't fully supported yet — skip if it appears blank.</div>
                    <input type="hidden" name="response[<?= $q['exam_question_id'] ?>]" value="">
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="exam-footer">
        <button type="submit" class="btn btn-primary" onclick="return confirm('Submit your answers? You cannot change them after this.')">Submit Exam</button>
    </div>
</form>

<script>
document.querySelectorAll('.sortable-list[data-role="ordering"]').forEach(function(list) {
    new Sortable(list, { handle: '.drag-handle', animation: 150 });
});

document.querySelectorAll('.sortable-list[data-role="matching-pool"]').forEach(function(list) {
    new Sortable(list, { handle: '.drag-handle', animation: 150 });
});

document.querySelectorAll('.sortable-list[data-role="category-pool"], .sortable-list[data-role="category-bucket"]').forEach(function(list) {
    new Sortable(list, {
        group: 'categorization-' + list.closest('.exam-question').dataset.eqid,
        handle: '.drag-handle',
        animation: 150
    });
});

function syncHiddenInputs() {
    document.querySelectorAll('.exam-question').forEach(function(qEl) {
        const orderingList = qEl.querySelector('.sortable-list[data-role="ordering"]');
        if (orderingList) {
            const ids = Array.from(orderingList.children).map(li => li.dataset.id);
            qEl.querySelector('.ordering-value').value = JSON.stringify(ids);
        }

        const matchingList = qEl.querySelector('.sortable-list[data-role="matching-pool"]');
        if (matchingList) {
            const ids = Array.from(matchingList.children).map(li => li.dataset.id);
            qEl.querySelector('.matching-value').value = JSON.stringify(ids);
        }

        const bucketLists = qEl.querySelectorAll('.sortable-list[data-role="category-bucket"]');
        if (bucketLists.length) {
            const result = {};
            bucketLists.forEach(function(bl) {
                result[bl.dataset.bucket] = Array.from(bl.children).map(li => li.dataset.id);
            });
            qEl.querySelector('.category-value').value = JSON.stringify(result);
        }
    });
}

const examForm = document.getElementById('examForm');
const saveStatus = document.getElementById('saveStatus');
const draft = <?= json_encode($draft) ?>;
let saveTimer = null;
let lastPayload = '';

examForm.addEventListener('submit', syncHiddenInputs);

function reorderList(list, ids) {
    ids.forEach(function(id) {
        const li = list.querySelector('li[data-id="' + id + '"]');
        if (li) list.appendChild(li);
    });
}

function restoreDraft() {
    document.querySelectorAll('.exam-question').forEach(function(qEl) {
        const eqid = qEl.dataset.eqid;
        if (!Object.prototype.hasOwnProperty.call(draft, eqid)) return;
        const value = draft[eqid];

        qEl.querySelectorAll('input[type="radio"]').forEach(function(r) {
            r.checked = String(r.value) === String(value);
        });

        const checks = qEl.querySelectorAll('input[type="checkbox"]');
        if (checks.length && value && typeof value === 'object') {
            const chosen = Object.values(value).map(String);
            checks.forEach(function(c) {
                c.checked = chosen.indexOf(String(c.value)) !== -1;
            });
        }

        const textInputs = qEl.querySelectorAll('.blank-list input[type="text"]');
        if (textInputs.length && value && typeof value === 'object') {
            const vals = Object.values(value);
            textInputs.forEach(function(t, i) {
                t.value = vals[i] || '';
            });
        }

        const range = qEl.querySelector('input[type="range"]');
        if (range && value !== '' && value !== null) {
            range.value = value;
            range.nextElementSibling.textContent = range.value;
        }

        const orderList = qEl.querySelector('.sortable-list[data-role="ordering"], .sortable-list[data-role="matching-pool"]');
        if (orderList && typeof value === 'string' && value) {
            try { reorderList(orderList, JSON.parse(value)); } catch (e) {}
        }

        const bucketLists = qEl.querySelectorAll('.sortable-list[data-role="category-bucket"]');
        const pool = qEl.querySelector('.sortable-list[data-role="category-pool"]');
        if (bucketLists.length && pool && typeof value === 'string' && value) {
            try {
                const map = JSON.parse(value);
                bucketLists.forEach(function(bl) {
                    (map[bl.dataset.bucket] || []).forEach(function(id) {
                        const li = pool.querySelector('li[data-id="' + id + '"]');
                        if (li) bl.appendChild(li);
                    });
                });
            } catch (e) {}
        }
    });
}

function saveDraft() {
    syncHiddenInputs();
    const data = new FormData(examForm);
    const payload = new URLSearchParams(data).toString();
    if (payload === lastPayload) return;
    lastPayload = payload;

    fetch('autosave.php', { method: 'POST', body: data, credentials: 'same-origin' })
        .then(function(response) {
            if (response.ok) {
                const now = new Date();
                saveStatus.textContent = 'Progress saved ' + now.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
            } else {
                saveStatus.textContent = 'Autosave unavailable';
            }
        })
        .catch(function() {
            saveStatus.textContent = 'Autosave unavailable';
        });
}

function queueSave() {
    clearTimeout(saveTimer);
    saveTimer = setTimeout(saveDraft, 1200);
}

restoreDraft();
examForm.addEventListener('input', queueSave);
examForm.addEventListener('change', queueSave);
new MutationObserver(queueSave).observe(examForm, { childList: true, subtree: true });
setInterval(saveDraft, 20000);

<?php if ($exam['time_limit_min']): ?>
(function() {
    const startedAt = new Date('<?= date('c', strtotime($attempt['started_at'])) ?>').getTime();
    const limitMs = <?= (int)$exam['time_limit_min'] ?> * 60 * 1000;
    const timerEl = document.getElementById('examTimer');

    function tick() {
        const remaining = startedAt + limitMs - Date.now();
        if (remaining <= 0) {
            timerEl.textContent = '0:00';
            syncHiddenInputs();
            document.getElementById('examForm').submit();
            return;
        }
        const mins = Math.floor(remaining / 60000);
        const secs = Math.floor((remaining % 60000) / 1000);
        timerEl.textContent = mins + ':' + String(secs).padStart(2, '0');
        setTimeout(tick, 1000);
    }
    tick();
})();
<?php endif; ?>
</script>

<script id="sessionSync" src="<?= APP_URL ?>/assets/js/session_sync.js" data-user="<?= htmlspecialchars((string)$_SESSION['user_id']) ?>" data-base="<?= APP_URL ?>"></script>
</body>
</html>
