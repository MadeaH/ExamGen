<?php
function load_question_options(PDO $pdo, $questionId) {
    $stmt = $pdo->prepare("SELECT * FROM question_options WHERE question_id = ? ORDER BY id");
    $stmt->execute([$questionId]);
    return $stmt->fetchAll();
}

function answer_option_label(array $options, $id) {
    foreach ($options as $opt) {
        if ((string)$opt['id'] === (string)$id) {
            return $opt['label'];
        }
    }
    return null;
}

function answer_meta($opt) {
    return json_decode($opt['meta'] ?? '', true) ?: [];
}

function answer_side_options(array $options, $side) {
    $picked = array_values(array_filter($options, fn($o) => (answer_meta($o)['side'] ?? '') === $side));
    usort($picked, fn($a, $b) => (int)$a['id'] <=> (int)$b['id']);
    return $picked;
}

function format_student_answer($type, array $options, $raw) {
    $none = '(no answer)';

    if ($raw === null || $raw === '') {
        return $none;
    }

    switch ($type) {
        case 'multiple_choice':
        case 'true_false':
            return answer_option_label($options, $raw) ?? $none;

        case 'multi_select':
            $ids = json_decode($raw, true);
            if (!is_array($ids) || empty($ids)) return $none;
            return implode(', ', array_map(fn($id) => answer_option_label($options, $id) ?? '?', $ids));

        case 'ordering':
            $ids = json_decode($raw, true);
            if (!is_array($ids) || empty($ids)) return $none;
            $parts = [];
            foreach ($ids as $i => $id) {
                $parts[] = ($i + 1) . '. ' . (answer_option_label($options, $id) ?? '?');
            }
            return implode(', ', $parts);

        case 'matching':
            $ids = json_decode($raw, true);
            if (!is_array($ids) || empty($ids)) return $none;
            $parts = [];
            foreach (answer_side_options($options, 'left') as $i => $left) {
                $parts[] = $left['label'] . ' → ' . (answer_option_label($options, $ids[$i] ?? null) ?? '(blank)');
            }
            return implode('; ', $parts);

        case 'fill_blank':
            $values = json_decode($raw, true);
            if (!is_array($values)) return $none;
            $filled = array_filter($values, fn($v) => trim((string)$v) !== '');
            if (empty($filled)) return $none;
            $parts = [];
            foreach (array_values($values) as $i => $v) {
                $parts[] = 'Blank ' . ($i + 1) . ': ' . (trim((string)$v) === '' ? '(blank)' : $v);
            }
            return implode('; ', $parts);

        case 'categorization':
            $map = json_decode($raw, true);
            if (!is_array($map)) return $none;
            $placed = [];
            $parts = [];
            foreach ($map as $bucket => $ids) {
                $ids = (array)$ids;
                foreach ($ids as $id) {
                    $placed[(string)$id] = true;
                }
                $labels = array_map(fn($id) => answer_option_label($options, $id) ?? '?', $ids);
                $parts[] = $bucket . ': ' . (empty($labels) ? '(none)' : implode(', ', $labels));
            }
            $unplaced = [];
            foreach ($options as $opt) {
                if (!isset($placed[(string)$opt['id']])) {
                    $unplaced[] = $opt['label'];
                }
            }
            if (!empty($unplaced)) {
                $parts[] = 'Not placed: ' . implode(', ', $unplaced);
            }
            return implode('; ', $parts);

    }

    return (string)$raw;
}

function format_correct_answer($type, array $options) {
    switch ($type) {
        case 'multiple_choice':
        case 'true_false':
        case 'multi_select':
            $labels = [];
            foreach ($options as $opt) {
                if ((int)$opt['is_correct'] === 1) {
                    $labels[] = $opt['label'];
                }
            }
            return implode(', ', $labels);

        case 'ordering':
            $sorted = $options;
            usort($sorted, fn($a, $b) => ($a['sort_order'] ?? 0) <=> ($b['sort_order'] ?? 0));
            $parts = [];
            foreach ($sorted as $i => $opt) {
                $parts[] = ($i + 1) . '. ' . $opt['label'];
            }
            return implode(', ', $parts);

        case 'matching':
            $rights = answer_side_options($options, 'right');
            $parts = [];
            foreach (answer_side_options($options, 'left') as $left) {
                $key = answer_meta($left)['pair_key'] ?? null;
                $match = '?';
                foreach ($rights as $right) {
                    if ((answer_meta($right)['pair_key'] ?? null) === $key) {
                        $match = $right['label'];
                    }
                }
                $parts[] = $left['label'] . ' → ' . $match;
            }
            return implode('; ', $parts);

        case 'fill_blank':
            $sorted = $options;
            usort($sorted, fn($a, $b) => ($a['sort_order'] ?? 0) <=> ($b['sort_order'] ?? 0));
            $parts = [];
            foreach ($sorted as $i => $opt) {
                $parts[] = 'Blank ' . ($i + 1) . ': ' . $opt['label'];
            }
            return implode('; ', $parts);

        case 'categorization':
            $groups = [];
            foreach ($options as $opt) {
                $groups[answer_meta($opt)['bucket'] ?? '?'][] = $opt['label'];
            }
            $parts = [];
            foreach ($groups as $bucket => $labels) {
                $parts[] = $bucket . ': ' . implode(', ', $labels);
            }
            return implode('; ', $parts);

    }

    return '';
}
