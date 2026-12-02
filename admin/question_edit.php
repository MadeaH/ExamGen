<?php
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/images.php';
require_role('admin');

$pageTitle = 'Edit Question';
$activeNav = 'questions';
$error = '';

$questionId = (int)($_GET['id'] ?? 0);

$qStmt = $pdo->prepare("SELECT * FROM questions WHERE id = ?");
$qStmt->execute([$questionId]);
$question = $qStmt->fetch();

if (!$question) {
    die('Question not found.');
}

$optStmt = $pdo->prepare("SELECT * FROM question_options WHERE question_id = ? ORDER BY sort_order IS NULL, sort_order, id");
$optStmt->execute([$questionId]);
$existingOptions = $optStmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $type       = $_POST['type'] ?? '';
    $prompt     = trim($_POST['prompt'] ?? '');
    $subject    = trim($_POST['subject'] ?? '');
    $topic      = trim($_POST['topic'] ?? '');
    $explanation = trim($_POST['explanation'] ?? '');

    $newImage = null;

    if ($prompt === '' || $subject === '' || $type === '') {
        $error = 'Please fill in the prompt, subject, and question type.';
    } else {
        try {
            $newImage = save_question_image($_FILES['image'] ?? null);
        } catch (RuntimeException $e) {
            $error = $e->getMessage();
        }
    }

    if ($error === '') {
        $imagePath = $newImage ?? (!empty($_POST['remove_image']) ? null : $question['image_path']);
        $pdo->beginTransaction();

        $updateStmt = $pdo->prepare(
            "UPDATE questions SET type = ?, prompt = ?, subject = ?, topic = ?, explanation = ?, image_path = ? WHERE id = ?"
        );
        $updateStmt->execute([$type, $prompt, $subject, $topic ?: null, $explanation ?: null, $imagePath, $questionId]);

        $pdo->prepare("DELETE FROM question_options WHERE question_id = ?")->execute([$questionId]);

        $optStmt2 = $pdo->prepare(
            "INSERT INTO question_options (question_id, label, is_correct, sort_order, meta) VALUES (?, ?, ?, ?, ?)"
        );

        switch ($type) {
            case 'multiple_choice':
            case 'multi_select':
                $labels = $_POST['option_label'] ?? [];
                $correctRaw = $_POST['option_correct'] ?? [];
                $correct = is_array($correctRaw) ? $correctRaw : [$correctRaw];
                foreach ($labels as $i => $label) {
                    if (trim($label) === '') continue;
                    $isCorrect = in_array((string)$i, $correct);
                    $optStmt2->execute([$questionId, trim($label), $isCorrect ? 1 : 0, null, null]);
                }
                break;

            case 'true_false':
                $correctVal = $_POST['tf_correct'] ?? 'true';
                $optStmt2->execute([$questionId, 'True', $correctVal === 'true' ? 1 : 0, null, null]);
                $optStmt2->execute([$questionId, 'False', $correctVal === 'false' ? 1 : 0, null, null]);
                break;

            case 'matching':
                $left = $_POST['match_left'] ?? [];
                $right = $_POST['match_right'] ?? [];
                foreach ($left as $i => $l) {
                    if (trim($l) === '' || !isset($right[$i]) || trim($right[$i]) === '') continue;
                    $pairKey = 'pair' . $i;
                    $optStmt2->execute([$questionId, trim($l), 1, null, json_encode(['side' => 'left', 'pair_key' => $pairKey])]);
                    $optStmt2->execute([$questionId, trim($right[$i]), 1, null, json_encode(['side' => 'right', 'pair_key' => $pairKey])]);
                }
                break;

            case 'ordering':
                $items = $_POST['order_item'] ?? [];
                foreach ($items as $i => $item) {
                    if (trim($item) === '') continue;
                    $optStmt2->execute([$questionId, trim($item), 1, $i + 1, null]);
                }
                break;

            case 'fill_blank':
                $answers = $_POST['blank_answer'] ?? [];
                foreach ($answers as $i => $ans) {
                    if (trim($ans) === '') continue;
                    $optStmt2->execute([$questionId, trim($ans), 1, $i + 1, json_encode(['blank_index' => $i + 1])]);
                }
                break;

            case 'categorization':
                $categories = $_POST['category_name'] ?? [];
                $itemNames = $_POST['category_item'] ?? [];
                $itemCategory = $_POST['category_item_bucket'] ?? [];
                foreach ($itemNames as $i => $item) {
                    if (trim($item) === '') continue;
                    $bucketIndex = (int)($itemCategory[$i] ?? 0);
                    $bucketName = $categories[$bucketIndex] ?? '';
                    $optStmt2->execute([$questionId, trim($item), 1, null, json_encode(['bucket' => $bucketName])]);
                }
                break;

        }

        $pdo->commit();

        if ($imagePath !== $question['image_path']) {
            delete_question_image($question['image_path']);
        }
        header('Location: questions.php');
        exit;
    }

    $question['type'] = $type;
    $question['prompt'] = $prompt;
    $question['subject'] = $subject;
    $question['topic'] = $topic;
    $question['explanation'] = $explanation;
}

require __DIR__ . '/_layout_top.php';

$formAction = 'question_edit.php?id=' . $questionId;
$isEdit = true;
$values = ['type' => $question['type'], 'prompt' => $question['prompt'], 'subject' => $question['subject'], 'topic' => $question['topic'] ?? '', 'explanation' => $question['explanation'] ?? '', 'image_path' => $question['image_path']];
$options = $existingOptions;
require __DIR__ . '/_question_form.php';

require __DIR__ . '/_layout_bottom.php';
