<?php
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/images.php';
require_role('admin');

$pageTitle = 'New Question';
$activeNav = 'questions';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $type       = $_POST['type'] ?? '';
    $prompt     = trim($_POST['prompt'] ?? '');
    $subject    = trim($_POST['subject'] ?? '');
    $topic      = trim($_POST['topic'] ?? '');
    $explanation = trim($_POST['explanation'] ?? '');

    $imagePath = null;

    if ($prompt === '' || $subject === '' || $type === '') {
        $error = 'Please fill in the prompt, subject, and question type.';
    } else {
        try {
            $imagePath = save_question_image($_FILES['image'] ?? null);
        } catch (RuntimeException $e) {
            $error = $e->getMessage();
        }
    }

    if ($error === '') {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare(
            "INSERT INTO questions (created_by, type, prompt, subject, topic, explanation, image_path)
             VALUES (?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([$_SESSION['user_id'], $type, $prompt, $subject, $topic ?: null, $explanation ?: null, $imagePath]);
        $questionId = $pdo->lastInsertId();

        $optStmt = $pdo->prepare(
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
                    $optStmt->execute([$questionId, trim($label), $isCorrect ? 1 : 0, null, null]);
                }
                break;

            case 'true_false':
                $correctVal = $_POST['tf_correct'] ?? 'true';
                $optStmt->execute([$questionId, 'True', $correctVal === 'true' ? 1 : 0, null, null]);
                $optStmt->execute([$questionId, 'False', $correctVal === 'false' ? 1 : 0, null, null]);
                break;

            case 'matching':
                $left = $_POST['match_left'] ?? [];
                $right = $_POST['match_right'] ?? [];
                foreach ($left as $i => $l) {
                    if (trim($l) === '' || !isset($right[$i]) || trim($right[$i]) === '') continue;
                    $pairKey = 'pair' . $i;
                    $optStmt->execute([$questionId, trim($l), 1, null, json_encode(['side' => 'left', 'pair_key' => $pairKey])]);
                    $optStmt->execute([$questionId, trim($right[$i]), 1, null, json_encode(['side' => 'right', 'pair_key' => $pairKey])]);
                }
                break;

            case 'ordering':
                $items = $_POST['order_item'] ?? [];
                foreach ($items as $i => $item) {
                    if (trim($item) === '') continue;
                    $optStmt->execute([$questionId, trim($item), 1, $i + 1, null]);
                }
                break;

            case 'fill_blank':
                $answers = $_POST['blank_answer'] ?? [];
                foreach ($answers as $i => $ans) {
                    if (trim($ans) === '') continue;
                    $optStmt->execute([$questionId, trim($ans), 1, $i + 1, json_encode(['blank_index' => $i + 1])]);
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
                    $optStmt->execute([$questionId, trim($item), 1, null, json_encode(['bucket' => $bucketName])]);
                }
                break;

        }

        $pdo->commit();
        header('Location: ' . (($_POST['then'] ?? '') === 'another' ? 'question_new.php?saved=1' : 'questions.php'));
        exit;
    }
}

require __DIR__ . '/_layout_top.php';

$formAction = 'question_new.php';
$isEdit = false;
$values = ['type' => $_POST['type'] ?? '', 'prompt' => $_POST['prompt'] ?? '', 'subject' => $_POST['subject'] ?? '', 'topic' => $_POST['topic'] ?? '', 'explanation' => $_POST['explanation'] ?? '', 'image_path' => null];
$options = [];
require __DIR__ . '/_question_form.php';

require __DIR__ . '/_layout_bottom.php';
