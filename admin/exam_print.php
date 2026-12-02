<?php
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

$examId = (int)($_GET['id'] ?? 0);
$showKey = isset($_GET['key']);

$examStmt = $pdo->prepare("SELECT * FROM exams WHERE id = ?");
$examStmt->execute([$examId]);
$exam = $examStmt->fetch();

if (!$exam) {
    die('Exam not found.');
}

$qStmt = $pdo->prepare(
    "SELECT eq.id AS exam_question_id, eq.points, q.*
     FROM exam_questions eq JOIN questions q ON q.id = eq.question_id
     WHERE eq.exam_id = ? ORDER BY eq.position"
);
$qStmt->execute([$examId]);
$questions = $qStmt->fetchAll();

foreach ($questions as &$q) {
    $optStmt = $pdo->prepare("SELECT * FROM question_options WHERE question_id = ? ORDER BY sort_order IS NULL, sort_order, id");
    $optStmt->execute([$q['id']]);
    $q['options'] = $optStmt->fetchAll();
}
unset($q);

$typeLabels = [
    'multiple_choice' => 'Multiple Choice',
    'multi_select'    => 'Multi-Select',
    'true_false'      => 'True / False',
    'matching'        => 'Matching',
    'ordering'        => 'Ordering',
    'fill_blank'      => 'Fill in the Blank',
    'categorization'  => 'Categorization',
    'hotspot'         => 'Hotspot',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title><?= htmlspecialchars($exam['title']) ?> — <?= $showKey ? 'Answer Key' : 'Exam' ?></title>
<style>
@media print {
    .no-print { display: none; }
    body { margin: 0; }
}
body {
    font-family: 'Times New Roman', serif;
    color: #111;
    max-width: 800px;
    margin: 0 auto;
    padding: 40px;
    line-height: 1.5;
}
.print-toolbar {
    text-align: center;
    margin-bottom: 24px;
}
.print-toolbar a, .print-toolbar button {
    display: inline-block;
    margin: 0 6px;
    padding: 10px 18px;
    border-radius: 8px;
    border: 1px solid #1b5e3f;
    background: #1b5e3f;
    color: #fff;
    font-family: sans-serif;
    font-size: 14px;
    cursor: pointer;
    text-decoration: none;
}
.exam-header {
    text-align: center;
    border-bottom: 2px solid #111;
    padding-bottom: 16px;
    margin-bottom: 24px;
}
.exam-header h1 {
    font-size: 22px;
    margin: 0 0 6px;
}
.exam-meta {
    font-size: 13px;
    color: #444;
}
.name-line {
    display: flex;
    justify-content: space-between;
    margin: 20px 0;
    font-size: 14px;
}
.name-line span {
    border-bottom: 1px solid #111;
    display: inline-block;
    width: 260px;
}
.print-question {
    margin-bottom: 24px;
    page-break-inside: avoid;
}
.print-question-number {
    font-weight: bold;
    margin-bottom: 6px;
}
.print-question-points {
    font-weight: normal;
    font-size: 12px;
    color: #444;
}
.print-options {
    margin: 8px 0 0 20px;
}
.print-options li {
    margin-bottom: 4px;
}
.blank-answer-line {
    border-bottom: 1px solid #111;
    display: inline-block;
    width: 200px;
    margin: 0 4px;
}
.key-answer {
    font-weight: bold;
    color: #1b5e3f;
}
.question-image { display: block; max-width: 100%; max-height: 280px; margin: 8px 0; }
</style>
</head>
<body>

<div class="print-toolbar no-print">
    <button onclick="window.print()">Print / Save as PDF</button>
    <?php if ($showKey): ?>
        <a href="exam_print.php?id=<?= $examId ?>">View Exam (Student Copy)</a>
    <?php else: ?>
        <a href="exam_print.php?id=<?= $examId ?>&key=1">View Answer Key</a>
    <?php endif; ?>
    <a href="exams.php">Back to Exams</a>
</div>

<div class="exam-header">
    <h1><?= htmlspecialchars($exam['title']) ?></h1>
    <div class="exam-meta">
        <?= $showKey ? 'ANSWER KEY' : 'Student Copy' ?>
        <?php if ($exam['time_limit_min']): ?> · Time limit: <?= $exam['time_limit_min'] ?> minutes<?php endif; ?>
        · <?= count($questions) ?> questions
    </div>
</div>

<?php if (!$showKey): ?>
<div class="name-line">
    <div>Name: <span>&nbsp;</span></div>
    <div>Date: <span>&nbsp;</span></div>
</div>
<?php endif; ?>

<?php foreach ($questions as $i => $q): ?>
    <div class="print-question">
        <div class="print-question-number">
            <?= $i + 1 ?>. <span class="print-question-points">(<?= $q['points'] ?> pt<?= $q['points'] != 1 ? 's' : '' ?> — <?= $typeLabels[$q['type']] ?? $q['type'] ?>)</span>
        </div>
        <div><?= nl2br(htmlspecialchars($q['prompt'])) ?></div>
        <?php if ($q['image_path']): ?><img class="question-image" src="<?= APP_URL ?>/<?= htmlspecialchars($q['image_path']) ?>" alt=""><?php endif; ?>

        <?php if (in_array($q['type'], ['multiple_choice', 'multi_select', 'true_false'])): ?>
            <ul class="print-options" style="list-style: upper-alpha;">
                <?php foreach ($q['options'] as $j => $opt): ?>
                    <li class="<?= ($showKey && $opt['is_correct']) ? 'key-answer' : '' ?>">
                        <?= htmlspecialchars($opt['label']) ?><?= ($showKey && $opt['is_correct']) ? ' ✓' : '' ?>
                    </li>
                <?php endforeach; ?>
            </ul>

        <?php elseif ($q['type'] === 'ordering'): ?>
            <?php
                $ordered = $q['options'];
                usort($ordered, fn($a, $b) => ($a['sort_order'] ?? 0) <=> ($b['sort_order'] ?? 0));
                $displayOrder = $showKey ? $ordered : (function($arr) { shuffle($arr); return $arr; })($ordered);
            ?>
            <p style="font-size:13px; color:#444;">Write the numbers 1–<?= count($ordered) ?> to show the correct order.</p>
            <ul class="print-options">
                <?php foreach ($displayOrder as $opt): ?>
                    <li>___ <?= htmlspecialchars($opt['label']) ?><?= $showKey ? ' <span class="key-answer">(order: ' . $opt['sort_order'] . ')</span>' : '' ?></li>
                <?php endforeach; ?>
            </ul>

        <?php elseif ($q['type'] === 'matching'):
            $left = array_values(array_filter($q['options'], fn($o) => json_decode($o['meta'], true)['side'] === 'left'));
            $right = array_values(array_filter($q['options'], fn($o) => json_decode($o['meta'], true)['side'] === 'right'));
        ?>
            <p style="font-size:13px; color:#444;">Write the matching letter next to each term.</p>
            <table style="width:100%; font-size:14px;">
                <tr>
                    <td style="vertical-align:top; width:50%;">
                        <?php foreach ($left as $i2 => $l):
                            $lMeta = json_decode($l['meta'], true);
                            $matchLetter = '?';
                            foreach ($right as $j2 => $r) {
                                $rMeta = json_decode($r['meta'], true);
                                if ($rMeta['pair_key'] === $lMeta['pair_key']) $matchLetter = chr(65 + $j2);
                            }
                        ?>
                            <div>___ <?= htmlspecialchars($l['label']) ?><?= $showKey ? ' <span class="key-answer">(' . $matchLetter . ')</span>' : '' ?></div>
                        <?php endforeach; ?>
                    </td>
                    <td style="vertical-align:top;">
                        <?php foreach ($right as $j2 => $r): ?>
                            <div><?= chr(65 + $j2) ?>. <?= htmlspecialchars($r['label']) ?></div>
                        <?php endforeach; ?>
                    </td>
                </tr>
            </table>

        <?php elseif ($q['type'] === 'fill_blank'): ?>
            <?php foreach ($q['options'] as $j => $opt): ?>
                <div>Blank <?= $j + 1 ?>: <span class="blank-answer-line"><?= $showKey ? '<span class="key-answer">' . htmlspecialchars($opt['label']) . '</span>' : '&nbsp;' ?></span></div>
            <?php endforeach; ?>

        <?php elseif ($q['type'] === 'categorization'):
            $buckets = [];
            foreach ($q['options'] as $opt) {
                $meta = json_decode($opt['meta'], true);
                $buckets[$meta['bucket']][] = $opt['label'];
            }
        ?>
            <p style="font-size:13px; color:#444;">Categories: <?= htmlspecialchars(implode(', ', array_keys($buckets))) ?></p>
            <ul class="print-options">
                <?php foreach ($q['options'] as $opt):
                    $meta = json_decode($opt['meta'], true);
                ?>
                    <li>___ <?= htmlspecialchars($opt['label']) ?><?= $showKey ? ' <span class="key-answer">(' . htmlspecialchars($meta['bucket']) . ')</span>' : '' ?></li>
                <?php endforeach; ?>
            </ul>

        <?php elseif ($q['type'] === 'hotspot'): ?>
            <p style="font-size:13px; color:#444; font-style:italic;">Hotspot questions require an image and are not included in printed exams.</p>
        <?php endif; ?>
    </div>
<?php endforeach; ?>

</body>
</html>
