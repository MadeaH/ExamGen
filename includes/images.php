<?php
const QUESTION_IMAGE_DIR = 'uploads/questions';
const QUESTION_IMAGE_MAX_BYTES = 5 * 1024 * 1024;

function save_question_image($file) {
    if (!$file || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('The image could not be uploaded. Please try again.');
    }

    if ($file['size'] > QUESTION_IMAGE_MAX_BYTES) {
        throw new RuntimeException('The image is too large. The limit is 5 MB.');
    }

    $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $info = @getimagesize($file['tmp_name']);

    if (!$info || !isset($extensions[$info['mime']])) {
        throw new RuntimeException('Only JPG, PNG or WebP images are allowed.');
    }

    $folder = dirname(__DIR__) . '/' . QUESTION_IMAGE_DIR;

    if (!is_dir($folder) && !mkdir($folder, 0755, true)) {
        throw new RuntimeException('The uploads folder could not be created.');
    }

    $name = 'q_' . bin2hex(random_bytes(8)) . '.' . $extensions[$info['mime']];

    if (!move_uploaded_file($file['tmp_name'], $folder . '/' . $name)) {
        throw new RuntimeException('The image could not be saved.');
    }

    return QUESTION_IMAGE_DIR . '/' . $name;
}

function delete_question_image($path) {
    if (!$path || strpos($path, QUESTION_IMAGE_DIR . '/') !== 0 || strpos($path, '..') !== false) {
        return;
    }

    $full = dirname(__DIR__) . '/' . $path;

    if (is_file($full)) {
        unlink($full);
    }
}
