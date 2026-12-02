<?php
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

if (isset($_GET['template'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="question_import_template.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['type', 'prompt', 'subject', 'topic', 'explanation', 'options', 'correct']);
    fputcsv($out, ['multiple_choice', 'What is the powerhouse of the cell?', 'Biology', 'Cells', 'Mitochondria produce ATP.', 'Nucleus|Mitochondria|Ribosome|Golgi body', '2']);
    fputcsv($out, ['multi_select', 'Which of these are mammals?', 'Biology', 'Animals', '', 'Dog|Shark|Whale|Trout', '1,3']);
    fputcsv($out, ['true_false', 'The sun is a star.', 'Science', 'Space', '', '', 'true']);
    fputcsv($out, ['matching', 'Match each country to its capital.', 'Geography', 'Capitals', '', 'France=>Paris|Japan=>Tokyo|Italy=>Rome', '']);
    fputcsv($out, ['ordering', 'Put the stages of mitosis in order.', 'Biology', 'Cells', '', 'Prophase|Metaphase|Anaphase|Telophase', '']);
    fputcsv($out, ['fill_blank', 'Water is made of ___ and ___.', 'Science', 'Chemistry', '', 'hydrogen|oxygen', '']);
    fputcsv($out, ['categorization', 'Sort these animals.', 'Biology', 'Animals', '', 'Dog=>Mammal|Eagle=>Bird|Snake=>Reptile|Cat=>Mammal', '']);
    fclose($out);
    exit;
}

$pageTitle = 'Bulk Import';
$activeNav = 'questions';
$imported = 0;
$errors = [];
$ran = false;

$validTypes = ['multiple_choice', 'multi_select', 'true_false', 'matching', 'ordering', 'fill_blank', 'categorization'];

function split_list($value) {
    return array_values(array_filter(array_map('trim', explode('|', (string)$value)), fn($v) => $v !== ''));
}

function split_pairs($value) {
    $pairs = [];
    foreach (split_list($value) as $piece) {
        $parts = explode('=>', $piece, 2);
        if (count($parts) === 2 && trim($parts[0]) !== '' && trim($parts[1]) !== '') {
            $pairs[] = [trim($parts[0]), trim($parts[1])];
        }
    }
    return $pairs;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['csv_file'])) {
    $ran = true;
    $file = $_FILES['csv_file'];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors[] = 'The file could not be uploaded. Please try again.';
    } else {
        $handle = fopen($file['tmp_name'], 'r');
        $header = fgetcsv($handle);

        if ($header && isset($header[0])) {
            $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0]);
        }

        $required = ['type', 'prompt', 'subject', 'topic', 'explanation', 'options', 'correct'];
        $header = array_map(fn($h) => strtolower(trim($h)), $header ?: []);

        if (array_diff($required, $header)) {
            $errors[] = 'The header row is missing required columns. Download the template and keep its column names exactly.';
        } else {
            $col = array_flip($header);
            $qInsert = $pdo->prepare(
                "INSERT INTO questions (created_by, type, prompt, subject, topic, explanation)
                 VALUES (?, ?, ?, ?, ?, ?)"
            );
            $oInsert = $pdo->prepare(
                "INSERT INTO question_options (question_id, label, is_correct, sort_order, meta) VALUES (?, ?, ?, ?, ?)"
            );

            $rowNumber = 1;
            while (($row = fgetcsv($handle)) !== false) {
                $rowNumber++;

                if (count(array_filter($row, fn($c) => trim($c) !== '')) === 0) continue;

                $row = array_pad($row, count($header), '');
                $cell = fn($name) => trim($row[$col[$name]]);
                $type = strtolower($cell('type'));
                $prompt = $cell('prompt');
                $subject = $cell('subject');
                $topic = $cell('topic');
                $explanation = $cell('explanation');
                $optionsRaw = $cell('options');
                $correctRaw = $cell('correct');

                if (!in_array($type, $validTypes)) { $errors[] = "Row $rowNumber: unknown type \"$type\"."; continue; }
                if ($prompt === '' || $subject === '') { $errors[] = "Row $rowNumber: prompt and subject are required."; continue; }

                $options = [];

                if ($type === 'multiple_choice' || $type === 'multi_select') {
                    $labels = split_list($optionsRaw);
                    $correctIdx = array_map('intval', split_list(str_replace(',', '|', $correctRaw)));
                    if (count($labels) < 2) { $errors[] = "Row $rowNumber: needs at least 2 options."; continue; }
                    if (empty($correctIdx)) { $errors[] = "Row $rowNumber: correct answer number is missing."; continue; }
                    if ($type === 'multiple_choice' && count($correctIdx) > 1) { $errors[] = "Row $rowNumber: multiple_choice allows only one correct answer."; continue; }
                    if (max($correctIdx) > count($labels) || min($correctIdx) < 1) { $errors[] = "Row $rowNumber: correct answer number is out of range."; continue; }
                    foreach ($labels as $i => $label) {
                        $options[] = [$label, in_array($i + 1, $correctIdx) ? 1 : 0, null, null];
                    }
                } elseif ($type === 'true_false') {
                    $c = strtolower($correctRaw);
                    if ($c !== 'true' && $c !== 'false') { $errors[] = "Row $rowNumber: correct must be true or false."; continue; }
                    $options[] = ['True', $c === 'true' ? 1 : 0, null, null];
                    $options[] = ['False', $c === 'false' ? 1 : 0, null, null];
                } elseif ($type === 'matching') {
                    $pairs = split_pairs($optionsRaw);
                    if (count($pairs) < 2) { $errors[] = "Row $rowNumber: matching needs at least 2 pairs written as term=>match."; continue; }
                    foreach ($pairs as $i => $pair) {
                        $key = 'pair' . $i;
                        $options[] = [$pair[0], 1, null, json_encode(['side' => 'left', 'pair_key' => $key])];
                        $options[] = [$pair[1], 1, null, json_encode(['side' => 'right', 'pair_key' => $key])];
                    }
                } elseif ($type === 'ordering') {
                    $items = split_list($optionsRaw);
                    if (count($items) < 2) { $errors[] = "Row $rowNumber: ordering needs at least 2 items."; continue; }
                    foreach ($items as $i => $item) {
                        $options[] = [$item, 1, $i + 1, null];
                    }
                } elseif ($type === 'fill_blank') {
                    $answers = split_list($optionsRaw);
                    if (empty($answers)) { $errors[] = "Row $rowNumber: fill_blank needs at least 1 answer."; continue; }
                    foreach ($answers as $i => $ans) {
                        $options[] = [$ans, 1, $i + 1, json_encode(['blank_index' => $i + 1])];
                    }
                } elseif ($type === 'categorization') {
                    $pairs = split_pairs($optionsRaw);
                    if (count($pairs) < 2) { $errors[] = "Row $rowNumber: categorization needs at least 2 items written as item=>category."; continue; }
                    foreach ($pairs as $pair) {
                        $options[] = [$pair[0], 1, null, json_encode(['bucket' => $pair[1]])];
                    }
                }

                $pdo->beginTransaction();
                $qInsert->execute([$_SESSION['user_id'], $type, $prompt, $subject, $topic ?: null, $explanation ?: null]);
                $questionId = $pdo->lastInsertId();
                foreach ($options as $opt) {
                    $oInsert->execute([$questionId, $opt[0], $opt[1], $opt[2], $opt[3]]);
                }
                $pdo->commit();
                $imported++;
            }
        }
        fclose($handle);
    }
}

require __DIR__ . '/_layout_top.php';
?>

<?php if ($ran): ?>
    <div class="alert <?= $imported > 0 ? 'alert-success' : 'alert-error' ?>">
        Imported <?= $imported ?> question<?= $imported === 1 ? '' : 's' ?><?= count($errors) ? ', skipped ' . count($errors) . ' row' . (count($errors) === 1 ? '' : 's') : '' ?>.
    </div>
    <?php if (!empty($errors)): ?>
        <div class="dash-panel">
            <div class="dash-panel-header"><h2>Rows that were skipped</h2></div>
            <ul class="import-errors">
                <?php foreach ($errors as $e): ?>
                    <li><?= htmlspecialchars($e) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>
<?php endif; ?>

<div class="dash-panel">
    <div class="dash-panel-header">
        <h2>Import questions from CSV</h2>
        <a href="questions.php" class="btn btn-outline" style="padding:8px 16px;font-size:13px;">Back to bank</a>
    </div>

    <form method="POST" enctype="multipart/form-data">
        <div class="form-group">
            <label>CSV file</label>
            <input type="file" name="csv_file" accept=".csv" required>
        </div>
        <div style="display:flex; gap:12px;">
            <button type="submit" class="btn btn-primary">Import</button>
            <a href="question_import.php?template=1" class="btn btn-outline">Download template</a>
        </div>
    </form>
</div>

<div class="dash-panel">
    <div class="dash-panel-header"><h2>How to fill in each column</h2></div>
    <table class="dash-table">
        <thead>
            <tr><th>Type</th><th>options column</th><th>correct column</th></tr>
        </thead>
        <tbody>
            <tr><td>multiple_choice</td><td>Choices separated by <code>|</code></td><td>Number of the right choice, e.g. <code>2</code></td></tr>
            <tr><td>multi_select</td><td>Choices separated by <code>|</code></td><td>Numbers separated by commas, e.g. <code>1,3</code></td></tr>
            <tr><td>true_false</td><td>Leave empty</td><td><code>true</code> or <code>false</code></td></tr>
            <tr><td>matching</td><td><code>term=>match|term=>match</code></td><td>Leave empty</td></tr>
            <tr><td>ordering</td><td>Items in the correct order, separated by <code>|</code></td><td>Leave empty</td></tr>
            <tr><td>fill_blank</td><td>Correct answers in order, separated by <code>|</code></td><td>Leave empty</td></tr>
            <tr><td>categorization</td><td><code>item=>category|item=>category</code></td><td>Leave empty</td></tr>
        </tbody>
    </table>
    <p style="font-size:13px; color:var(--text-muted); margin-top:14px;">
        Topic and explanation are optional, and a "difficulty" column in an older file is ignored. Rows with a problem are skipped and listed above; valid rows still import.
    </p>
</div>

<style>
.import-errors { margin: 0; padding-left: 20px; font-size: 14px; color: #9b2c2c; }
.import-errors li { margin-bottom: 6px; }
code { background: var(--bg-soft); padding: 2px 6px; border-radius: 4px; font-size: 13px; }
</style>

<?php require __DIR__ . '/_layout_bottom.php'; ?>
