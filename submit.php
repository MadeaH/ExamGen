<?php
session_start();
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_role('student');

$attemptId = (int)($_POST['attempt_id'] ?? 0);

$attemptStmt = $pdo->prepare("SELECT * FROM attempts WHERE id = ? AND student_id = ?");
$attemptStmt->execute([$attemptId, $_SESSION['user_id']]);
$attempt = $attemptStmt->fetch();

if (!$attempt || $attempt['status'] === 'submitted') {
    header('Location: result.php?attempt=' . $attemptId);
    exit;
}

$limitStmt = $pdo->prepare(
    "SELECT e.time_limit_min, TIMESTAMPDIFF(SECOND, a.started_at, NOW()) AS elapsed
     FROM attempts a JOIN exams e ON e.id = a.exam_id WHERE a.id = ?"
);
$limitStmt->execute([$attemptId]);
$timing = $limitStmt->fetch();

$graceSeconds = 30;
$isLate = $timing && $timing['time_limit_min'] !== null
    && (int)$timing['elapsed'] > ((int)$timing['time_limit_min'] * 60 + $graceSeconds);
$lateNote = 'Submitted after the time limit; auto-scored 0 pending teacher review.';

$responses = $_POST['response'] ?? [];

$eqStmt = $pdo->prepare(
    "SELECT eq.id AS exam_question_id, eq.points, q.id AS question_id, q.type
     FROM exam_questions eq JOIN questions q ON q.id = eq.question_id
     WHERE eq.exam_id = ?"
);
$eqStmt->execute([$attempt['exam_id']]);
$examQuestions = $eqStmt->fetchAll();

$optStmt = $pdo->prepare("SELECT * FROM question_options WHERE question_id = ?");
$answerStmt = $pdo->prepare(
    "INSERT INTO attempt_answers (attempt_id, exam_question_id, response, is_correct, points_awarded, override_note)
     VALUES (?, ?, ?, ?, ?, ?)"
);

$totalScore = 0;
$maxScore = 0;

$pdo->beginTransaction();

foreach ($examQuestions as $eq) {
    $points = (int)$eq['points'];
    $maxScore += $points;

    $optStmt->execute([$eq['question_id']]);
    $options = $optStmt->fetchAll();

    $raw = $responses[$eq['exam_question_id']] ?? null;
    $isCorrect = null;
    $fraction = 0;

    switch ($eq['type']) {
        case 'multiple_choice':
        case 'true_false':
            $selectedId = (int)($raw ?? 0);
            foreach ($options as $opt) {
                if ((int)$opt['id'] === $selectedId && (int)$opt['is_correct'] === 1) {
                    $fraction = 1;
                }
            }
            $isCorrect = $fraction >= 1;
            break;

        case 'multi_select':
            $selected = array_map('intval', is_array($raw) ? $raw : []);
            $correctIds = array_map(fn($o) => (int)$o['id'], array_filter($options, fn($o) => (int)$o['is_correct'] === 1));
            sort($selected);
            sort($correctIds);
            $fraction = ($selected === $correctIds) ? 1 : 0;
            $isCorrect = $fraction >= 1;
            break;

        case 'ordering':
            $submittedOrder = json_decode($raw ?? '[]', true) ?: [];
            $correctOrder = $options;
            usort($correctOrder, fn($a, $b) => ($a['sort_order'] ?? 0) <=> ($b['sort_order'] ?? 0));
            $correctIds = array_map(fn($o) => (string)$o['id'], $correctOrder);

            $matches = 0;
            foreach ($submittedOrder as $i => $id) {
                if (isset($correctIds[$i]) && (string)$id === $correctIds[$i]) $matches++;
            }
            $fraction = count($correctIds) > 0 ? $matches / count($correctIds) : 0;
            $isCorrect = $fraction >= 1;
            break;

        case 'matching':
            $submittedRightOrder = json_decode($raw ?? '[]', true) ?: [];
            $left = array_values(array_filter($options, fn($o) => json_decode($o['meta'], true)['side'] === 'left'));
            usort($left, fn($a, $b) => $a['id'] <=> $b['id']);

            $rightById = [];
            foreach ($options as $o) {
                if (json_decode($o['meta'], true)['side'] === 'right') $rightById[$o['id']] = $o;
            }

            $matches = 0;
            foreach ($left as $i => $l) {
                $leftMeta = json_decode($l['meta'], true);
                $rightId = $submittedRightOrder[$i] ?? null;
                if ($rightId && isset($rightById[$rightId])) {
                    $rightMeta = json_decode($rightById[$rightId]['meta'], true);
                    if ($rightMeta['pair_key'] === $leftMeta['pair_key']) $matches++;
                }
            }
            $fraction = count($left) > 0 ? $matches / count($left) : 0;
            $isCorrect = $fraction >= 1;
            break;

        case 'fill_blank':
            $submitted = is_array($raw) ? $raw : [];
            usort($options, fn($a, $b) => ($a['sort_order'] ?? 0) <=> ($b['sort_order'] ?? 0));
            $matches = 0;
            foreach ($options as $i => $opt) {
                $given = trim(strtolower($submitted[$i] ?? ''));
                $correctAns = trim(strtolower($opt['label']));
                if ($given !== '' && $given === $correctAns) $matches++;
            }
            $fraction = count($options) > 0 ? $matches / count($options) : 0;
            $isCorrect = $fraction >= 1;
            break;

        case 'categorization':
            $submitted = json_decode($raw ?? '{}', true) ?: [];
            $totalItems = count($options);
            $matches = 0;
            foreach ($submitted as $bucketName => $ids) {
                foreach ($ids as $id) {
                    foreach ($options as $opt) {
                        if ((int)$opt['id'] === (int)$id) {
                            $meta = json_decode($opt['meta'], true);
                            if ($meta['bucket'] === $bucketName) $matches++;
                        }
                    }
                }
            }
            $fraction = $totalItems > 0 ? $matches / $totalItems : 0;
            $isCorrect = $fraction >= 1;
            break;

        case 'hotspot':
            $point = json_decode((string)$raw, true);
            $area = json_decode($options[0]['meta'] ?? '', true);
            $fraction = 0;
            if (is_array($point) && isset($point['x'], $point['y']) && is_array($area)) {
                $inside = $point['x'] >= $area['x'] && $point['x'] <= $area['x'] + $area['w']
                    && $point['y'] >= $area['y'] && $point['y'] <= $area['y'] + $area['h'];
                $fraction = $inside ? 1 : 0;
            }
            $isCorrect = $fraction >= 1;
            break;

        default:
            $fraction = 0;
            $isCorrect = false;
    }

    if ($isLate) {
        $fraction = 0;
        $isCorrect = false;
    }

    $pointsAwarded = round($fraction * $points, 2);
    $totalScore += $pointsAwarded;

    if ($raw === null || $raw === '' || $raw === []) {
        $storedResponse = null;
    } elseif (is_array($raw)) {
        $storedResponse = json_encode($raw);
    } else {
        json_decode((string)$raw);
        $storedResponse = json_last_error() === JSON_ERROR_NONE ? (string)$raw : json_encode((string)$raw);
    }

    $answerStmt->execute([$attemptId, $eq['exam_question_id'], $storedResponse, $isCorrect === null ? null : ($isCorrect ? 1 : 0), $pointsAwarded, $isLate ? $lateNote : null]);
}

$updateStmt = $pdo->prepare(
    "UPDATE attempts SET status = 'submitted', submitted_at = NOW(), score = ?, max_score = ? WHERE id = ?"
);
$updateStmt->execute([$totalScore, $maxScore, $attemptId]);

$pdo->commit();

try {
    $pdo->prepare("UPDATE attempts SET draft = NULL WHERE id = ?")->execute([$attemptId]);
} catch (PDOException $e) {
}

header('Location: result.php?attempt=' . $attemptId);
exit;
