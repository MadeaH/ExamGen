<?php
const EXAMGEN_ADMIN_NAME = 'System Admin';
const EXAMGEN_ADMIN_EMAIL = 'admin@examgen.local';
const EXAMGEN_ADMIN_PASSWORD = 'admin123';

function examgen_schema() {
    return [
        'users' => "CREATE TABLE IF NOT EXISTS users (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            role ENUM('admin', 'student') NOT NULL,
            full_name VARCHAR(150) NOT NULL,
            student_id VARCHAR(50) NULL,
            email VARCHAR(150) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            reset_requested_at DATETIME NULL,
            must_change_password BOOLEAN NOT NULL DEFAULT FALSE
        ) ENGINE=InnoDB",

        'questions' => "CREATE TABLE IF NOT EXISTS questions (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            created_by INT UNSIGNED NOT NULL,
            type ENUM('multiple_choice', 'multi_select', 'true_false', 'matching', 'ordering', 'fill_blank', 'categorization', 'hotspot') NOT NULL,
            prompt TEXT NOT NULL,
            subject VARCHAR(100) NOT NULL,
            topic VARCHAR(100) NULL,
            explanation TEXT NULL,
            image_path VARCHAR(255) NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_questions_subject (subject),
            INDEX idx_questions_topic (topic),
            CONSTRAINT fk_questions_created_by FOREIGN KEY (created_by) REFERENCES users(id)
        ) ENGINE=InnoDB",

        'question_options' => "CREATE TABLE IF NOT EXISTS question_options (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            question_id INT UNSIGNED NOT NULL,
            label VARCHAR(255) NOT NULL,
            is_correct BOOLEAN NOT NULL DEFAULT FALSE,
            sort_order INT UNSIGNED NULL,
            meta JSON NULL,
            CONSTRAINT fk_options_question FOREIGN KEY (question_id) REFERENCES questions(id) ON DELETE CASCADE
        ) ENGINE=InnoDB",

        'exams' => "CREATE TABLE IF NOT EXISTS exams (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            created_by INT UNSIGNED NOT NULL,
            title VARCHAR(200) NOT NULL,
            description TEXT NULL,
            time_limit_min INT UNSIGNED NULL,
            shuffle_questions BOOLEAN NOT NULL DEFAULT TRUE,
            shuffle_options BOOLEAN NOT NULL DEFAULT TRUE,
            opens_at DATETIME NULL,
            closes_at DATETIME NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT fk_exams_created_by FOREIGN KEY (created_by) REFERENCES users(id)
        ) ENGINE=InnoDB",

        'exam_questions' => "CREATE TABLE IF NOT EXISTS exam_questions (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            exam_id INT UNSIGNED NOT NULL,
            question_id INT UNSIGNED NOT NULL,
            position INT UNSIGNED NOT NULL,
            points INT UNSIGNED NOT NULL DEFAULT 1,
            UNIQUE KEY uniq_exam_question (exam_id, question_id),
            CONSTRAINT fk_eq_exam FOREIGN KEY (exam_id) REFERENCES exams(id) ON DELETE CASCADE,
            CONSTRAINT fk_eq_question FOREIGN KEY (question_id) REFERENCES questions(id)
        ) ENGINE=InnoDB",

        'exam_links' => "CREATE TABLE IF NOT EXISTS exam_links (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            exam_id INT UNSIGNED NOT NULL UNIQUE,
            token VARCHAR(64) NOT NULL UNIQUE,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT fk_links_exam FOREIGN KEY (exam_id) REFERENCES exams(id) ON DELETE CASCADE
        ) ENGINE=InnoDB",

        'attempts' => "CREATE TABLE IF NOT EXISTS attempts (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            exam_id INT UNSIGNED NOT NULL,
            student_id INT UNSIGNED NOT NULL,
            attempt_number INT UNSIGNED NOT NULL DEFAULT 1,
            status ENUM('in_progress', 'submitted') NOT NULL DEFAULT 'in_progress',
            started_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            submitted_at DATETIME NULL,
            score DECIMAL(6,2) NULL,
            max_score DECIMAL(6,2) NULL,
            question_order JSON NULL,
            draft JSON NULL,
            INDEX idx_attempts_exam_student (exam_id, student_id),
            CONSTRAINT fk_attempts_exam FOREIGN KEY (exam_id) REFERENCES exams(id),
            CONSTRAINT fk_attempts_student FOREIGN KEY (student_id) REFERENCES users(id)
        ) ENGINE=InnoDB",

        'attempt_answers' => "CREATE TABLE IF NOT EXISTS attempt_answers (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            attempt_id INT UNSIGNED NOT NULL,
            exam_question_id INT UNSIGNED NOT NULL,
            response JSON NULL,
            is_correct BOOLEAN NULL,
            points_awarded DECIMAL(6,2) NULL,
            manually_overridden BOOLEAN NOT NULL DEFAULT FALSE,
            overridden_by INT UNSIGNED NULL,
            override_note TEXT NULL,
            CONSTRAINT fk_answers_attempt FOREIGN KEY (attempt_id) REFERENCES attempts(id) ON DELETE CASCADE,
            CONSTRAINT fk_answers_examq FOREIGN KEY (exam_question_id) REFERENCES exam_questions(id),
            CONSTRAINT fk_answers_overrider FOREIGN KEY (overridden_by) REFERENCES users(id)
        ) ENGINE=InnoDB",

        'retake_requests' => "CREATE TABLE IF NOT EXISTS retake_requests (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            attempt_id INT UNSIGNED NOT NULL,
            student_id INT UNSIGNED NOT NULL,
            exam_id INT UNSIGNED NOT NULL,
            status ENUM('pending', 'approved', 'denied') NOT NULL DEFAULT 'pending',
            requested_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            resolved_at DATETIME NULL,
            resolved_by INT UNSIGNED NULL,
            CONSTRAINT fk_retake_attempt FOREIGN KEY (attempt_id) REFERENCES attempts(id),
            CONSTRAINT fk_retake_student FOREIGN KEY (student_id) REFERENCES users(id),
            CONSTRAINT fk_retake_exam FOREIGN KEY (exam_id) REFERENCES exams(id),
            CONSTRAINT fk_retake_resolver FOREIGN KEY (resolved_by) REFERENCES users(id)
        ) ENGINE=InnoDB",

        'app_meta' => "CREATE TABLE IF NOT EXISTS app_meta (
            meta_key VARCHAR(60) PRIMARY KEY,
            meta_value VARCHAR(255) NULL
        ) ENGINE=InnoDB",
    ];
}

function examgen_prepare(PDO $pdo) {
    $existing = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);

    foreach (examgen_schema() as $table => $statement) {
        if (!in_array($table, $existing, true)) {
            $pdo->exec($statement);
        }
    }

    $columnFixes = [
        'attempts.draft' => "ALTER TABLE attempts ADD COLUMN draft JSON NULL",
        'users.reset_requested_at' => "ALTER TABLE users ADD COLUMN reset_requested_at DATETIME NULL",
        'users.must_change_password' => "ALTER TABLE users ADD COLUMN must_change_password BOOLEAN NOT NULL DEFAULT FALSE",
        'questions.image_path' => "ALTER TABLE questions ADD COLUMN image_path VARCHAR(255) NULL",
    ];
    $quoted = implode(',', array_map(fn($name) => "'" . $name . "'", array_keys($columnFixes)));
    $present = $pdo->query(
        "SELECT CONCAT(TABLE_NAME, '.', COLUMN_NAME) FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND CONCAT(TABLE_NAME, '.', COLUMN_NAME) IN ($quoted)"
    )->fetchAll(PDO::FETCH_COLUMN);

    foreach ($columnFixes as $name => $statement) {
        if (!in_array($name, $present, true)) {
            $pdo->exec($statement);
        }
    }

    $repaired = $pdo->prepare("SELECT 1 FROM app_meta WHERE meta_key = ?");
    $repaired->execute(['fix_is_correct_v1']);

    if (!$repaired->fetch()) {
        $pdo->exec(
            "UPDATE attempt_answers aa
             JOIN exam_questions eq ON eq.id = aa.exam_question_id
             SET aa.is_correct = 1
             WHERE aa.is_correct = 0 AND aa.points_awarded > 0 AND aa.points_awarded >= eq.points"
        );
        $pdo->prepare("INSERT IGNORE INTO app_meta (meta_key, meta_value) VALUES (?, ?)")
            ->execute(['fix_is_correct_v1', date('c')]);
    }

    $admins = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();

    if ($admins === 0) {
        $stmt = $pdo->prepare(
            "INSERT IGNORE INTO users (role, full_name, email, password_hash) VALUES ('admin', ?, ?, ?)"
        );
        $stmt->execute([
            EXAMGEN_ADMIN_NAME,
            EXAMGEN_ADMIN_EMAIL,
            password_hash(EXAMGEN_ADMIN_PASSWORD, PASSWORD_DEFAULT),
        ]);
    }
}
