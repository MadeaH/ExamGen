<?php
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

$pageTitle = 'Exam Statistics';
$activeNav = 'results';

$examId = (int)($_GET['id'] ?? 0);

$typeLabels = [
    'multiple_choice' => 'Multiple Choice',
    'multi_select'    => 'Multi-Select',
    'true_false'      => 'True/False',
    'matching'        => 'Matching',
    'ordering'        => 'Ordering',
    'fill_blank'      => 'Fill in the Blank',
    'categorization'  => 'Categorization',
    'hotspot'         => 'Hotspot',
];

if ($examId === 0) {
    $examList = $pdo->query(
        "SELECT e.id, e.title,
            (SELECT COUNT(*) FROM attempts a WHERE a.exam_id = e.id AND a.status = 'submitted') AS attempts,
            (SELECT AVG(a.score / a.max_score * 100) FROM attempts a WHERE a.exam_id = e.id AND a.status = 'submitted' AND a.max_score > 0) AS avg_pct
         FROM exams e
         ORDER BY e.created_at DESC"
    )->fetchAll();

    require __DIR__ . '/_layout_top.php';
    ?>
    <div class="dash-panel">
        <div class="dash-panel-header">
            <h2>Choose an exam</h2>
            <a href="results.php" class="btn btn-outline" style="padding:8px 16px;font-size:13px;">Back to results</a>
        </div>

        <?php if (empty($examList)): ?>
            <div class="empty-state">No exams have been created yet.</div>
        <?php else: ?>
            <table class="dash-table">
                <thead>
                    <tr>
                        <th>Exam</th>
                        <th>Submitted attempts</th>
                        <th>Average score</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($examList as $item): ?>
                        <tr>
                            <td><?= htmlspecialchars($item['title']) ?></td>
                            <td><?= (int)$item['attempts'] ?></td>
                            <td><?= $item['avg_pct'] !== null ? round($item['avg_pct'], 1) . '%' : '—' ?></td>
                            <td style="text-align:right;"><a href="exam_stats.php?id=<?= $item['id'] ?>" style="font-weight:600; color:var(--green);">View statistics</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
    <?php
    require __DIR__ . '/_layout_bottom.php';
    exit;
}

$examStmt = $pdo->prepare("SELECT * FROM exams WHERE id = ?");
$examStmt->execute([$examId]);
$exam = $examStmt->fetch();

if (!$exam) {
    die('Exam not found.');
}

$passMark = max(0, min(100, (float)($_GET['pass'] ?? 60)));
$bestOnly = isset($_GET['best']);

$attemptStmt = $pdo->prepare(
    "SELECT id, student_id, score, max_score FROM attempts
     WHERE exam_id = ? AND status = 'submitted' AND max_score > 0
     ORDER BY id"
);
$attemptStmt->execute([$examId]);

$kept = [];
foreach ($attemptStmt->fetchAll() as $row) {
    $row['pct'] = ((float)$row['score'] / (float)$row['max_score']) * 100;
    $studentId = (int)$row['student_id'];
    if ($bestOnly) {
        if (!isset($kept[$studentId]) || $row['pct'] > $kept[$studentId]['pct']) {
            $kept[$studentId] = $row;
        }
    } else {
        $kept[] = $row;
    }
}
$kept = array_values($kept);

$count = count($kept);
$students = count(array_unique(array_column($kept, 'student_id')));
$percents = array_column($kept, 'pct');
sort($percents);

$average = $count ? array_sum($percents) / $count : 0;
$median = 0;
if ($count) {
    $mid = intdiv($count, 2);
    $median = $count % 2 ? $percents[$mid] : ($percents[$mid - 1] + $percents[$mid]) / 2;
}
$highest = $count ? max($percents) : 0;
$lowest = $count ? min($percents) : 0;
$passed = count(array_filter($percents, fn($p) => $p >= $passMark));

$bands = [
    ['label' => '0 – 19%', 'lo' => 0, 'hi' => 20],
    ['label' => '20 – 39%', 'lo' => 20, 'hi' => 40],
    ['label' => '40 – 59%', 'lo' => 40, 'hi' => 60],
    ['label' => '60 – 79%', 'lo' => 60, 'hi' => 80],
    ['label' => '80 – 100%', 'lo' => 80, 'hi' => 101],
];
foreach ($bands as &$band) {
    $band['count'] = count(array_filter($percents, fn($p) => $p >= $band['lo'] && $p < $band['hi']));
}
unset($band);
$maxBand = max(1, max(array_column($bands, 'count')));

$questions = [];
if ($count) {
    $in = implode(',', array_map('intval', array_column($kept, 'id')));
    $qStmt = $pdo->prepare(
        "SELECT eq.id, eq.position, eq.points, q.prompt, q.type,
            COUNT(aa.id) AS total,
            COALESCE(SUM(aa.is_correct = 1), 0) AS correct,
            COALESCE(AVG(aa.points_awarded / eq.points), 0) AS avg_ratio
         FROM exam_questions eq
         JOIN questions q ON q.id = eq.question_id
         LEFT JOIN attempt_answers aa ON aa.exam_question_id = eq.id AND aa.attempt_id IN ($in)
         WHERE eq.exam_id = ?
         GROUP BY eq.id, eq.position, eq.points, q.prompt, q.type
         ORDER BY eq.position"
    );
    $qStmt->execute([$examId]);
    $questions = $qStmt->fetchAll();

    foreach ($questions as &$q) {
        $q['pct_correct'] = (int)$q['total'] > 0 ? ((int)$q['correct'] / (int)$q['total']) * 100 : null;
    }
    unset($q);

    usort($questions, function ($a, $b) {
        if ($a['pct_correct'] === null) return 1;
        if ($b['pct_correct'] === null) return -1;
        return $a['pct_correct'] <=> $b['pct_correct'];
    });
}

require __DIR__ . '/_layout_top.php';
?>

<div class="dash-panel">
    <div class="dash-panel-header">
        <h2><?= htmlspecialchars($exam['title']) ?></h2>
        <div style="display:flex; gap:10px; flex-wrap:wrap;">
            <a href="results_export.php?exam_id=<?= $examId ?>" class="btn btn-outline" style="padding:8px 16px;font-size:13px;">Export CSV</a>
            <a href="exam_stats.php" class="btn btn-outline" style="padding:8px 16px;font-size:13px;">Other exams</a>
        </div>
    </div>

    <form method="GET" class="stats-options">
        <input type="hidden" name="id" value="<?= $examId ?>">
        <label>Pass mark (%)
            <input type="number" name="pass" min="0" max="100" step="1" value="<?= htmlspecialchars((string)round($passMark, 1)) ?>">
        </label>
        <label class="stats-check">
            <input type="checkbox" name="best" value="1" <?= $bestOnly ? 'checked' : '' ?>>
            Count only each student's best attempt
        </label>
        <button type="submit" class="btn btn-primary" style="padding:9px 18px;font-size:13px;">Update</button>
    </form>
</div>

<?php if (!$count): ?>
    <div class="dash-panel">
        <div class="empty-state">No one has submitted this exam yet, so there are no statistics to show.</div>
    </div>
<?php else: ?>

<div class="stat-grid stat-grid-six">
    <div class="stat-card">
        <div class="stat-label"><?= $bestOnly ? 'Students counted' : 'Submitted attempts' ?></div>
        <div class="stat-value"><?= $count ?></div>
        <div class="stat-note"><?= $students ?> student<?= $students === 1 ? '' : 's' ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Average score</div>
        <div class="stat-value"><?= round($average, 1) ?>%</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Median score</div>
        <div class="stat-value"><?= round($median, 1) ?>%</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Highest score</div>
        <div class="stat-value"><?= round($highest, 1) ?>%</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Lowest score</div>
        <div class="stat-value"><?= round($lowest, 1) ?>%</div>
    </div>
    <div class="stat-card">
        <div class="stat-label">Pass rate (<?= round($passMark, 1) ?>%+)</div>
        <div class="stat-value"><?= round(($passed / $count) * 100, 1) ?>%</div>
        <div class="stat-note"><?= $passed ?> of <?= $count ?> passed</div>
    </div>
</div>

<div class="dash-panel">
    <div class="dash-panel-header"><h2>Score distribution</h2></div>
    <?php foreach ($bands as $band): ?>
        <div class="dist-row">
            <div class="dist-label"><?= $band['label'] ?></div>
            <div class="bar-track"><div class="bar-fill" style="width: <?= round(($band['count'] / $maxBand) * 100) ?>%;"></div></div>
            <div class="dist-count"><?= $band['count'] ?></div>
        </div>
    <?php endforeach; ?>
</div>

<div class="dash-panel">
    <div class="dash-panel-header">
        <h2>Questions, hardest first</h2>
    </div>
    <table class="dash-table">
        <thead>
            <tr>
                <th>Question</th>
                <th>Type</th>
                <th>Answered</th>
                <th>Fully correct</th>
                <th>Average score</th>
                <th>Note</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($questions as $q):
                $pct = $q['pct_correct'];
                $note = null;
                if ($pct !== null) {
                    if ($pct < 40) {
                        $note = ['Most missed', 'badge-red'];
                    } elseif ($pct >= 85) {
                        $note = ['Well understood', 'badge-green'];
                    }
                }
            ?>
                <tr>
                    <td><?= htmlspecialchars(mb_strimwidth($q['prompt'], 0, 60, '...')) ?></td>
                    <td><?= $typeLabels[$q['type']] ?? $q['type'] ?></td>
                    <td><?= (int)$q['total'] ?></td>
                    <td style="min-width:150px;">
                        <?php if ($pct === null): ?>
                            —
                        <?php else: ?>
                            <div class="mini-bar"><div class="bar-track"><div class="bar-fill" style="width: <?= round($pct) ?>%;"></div></div><span><?= round($pct) ?>%</span></div>
                        <?php endif; ?>
                    </td>
                    <td><?= (int)$q['total'] > 0 ? round((float)$q['avg_ratio'] * 100) . '%' : '—' ?></td>
                    <td><?= $note ? '<span class="badge ' . $note[1] . '">' . $note[0] . '</span>' : '' ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <p class="stats-help">"Fully correct" counts students who got the whole question right. "Average score" also counts partial credit on matching, ordering, categorization and fill-in-the-blank. Questions most students missed are flagged, which is a hint to review them.</p>
</div>

<?php endif; ?>

<style>
.stats-options { display: flex; align-items: flex-end; gap: 18px; flex-wrap: wrap; }
.stats-options label { display: flex; flex-direction: column; gap: 6px; font-size: 13px; font-weight: 600; }
.stats-options input[type="number"] { width: 100px; padding: 9px 10px; border: 1px solid var(--border); border-radius: var(--radius-sm); font-size: 14px; }
.stats-options .stats-check { flex-direction: row; align-items: center; gap: 8px; font-weight: 500; padding-bottom: 10px; }
.stat-grid-six { grid-template-columns: repeat(3, 1fr); }
.stat-note { font-size: 12px; color: var(--text-muted); margin-top: 4px; }
.dist-row { display: flex; align-items: center; gap: 14px; margin-bottom: 12px; }
.dist-label { width: 90px; font-size: 13px; color: var(--text-body); flex-shrink: 0; }
.dist-count { width: 30px; font-size: 13px; font-weight: 700; text-align: right; }
.bar-track { flex: 1; height: 12px; background: var(--bg-soft); border-radius: 999px; overflow: hidden; }
.bar-fill { height: 100%; background: var(--green); border-radius: 999px; }
.mini-bar { display: flex; align-items: center; gap: 10px; }
.mini-bar span { font-size: 13px; font-weight: 600; width: 40px; }
.stats-help { font-size: 13px; color: var(--text-muted); margin: 16px 0 0; }
@media (max-width: 700px) {
    .stat-grid-six { grid-template-columns: 1fr 1fr; }
    .dist-label { width: 74px; }
}
</style>

<?php require __DIR__ . '/_layout_bottom.php'; ?>
