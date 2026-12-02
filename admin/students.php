<?php
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

$pageTitle = 'Students';
$activeNav = 'students';

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}

function temporary_password($length = 8) {
    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789';
    $password = '';
    for ($i = 0; $i < $length; $i++) {
        $password .= $alphabet[random_int(0, strlen($alphabet) - 1)];
    }
    return $password;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf'] ?? '';
    $studentId = (int)($_POST['id'] ?? 0);
    $action = $_POST['action'] ?? '';

    if (!hash_equals($_SESSION['csrf'], $token)) {
        $_SESSION['flash'] = ['error', 'The request could not be verified. Please try again.'];
        header('Location: students.php');
        exit;
    }

    $lookup = $pdo->prepare("SELECT id, full_name FROM users WHERE id = ? AND role = 'student'");
    $lookup->execute([$studentId]);
    $student = $lookup->fetch();

    if (!$student) {
        $_SESSION['flash'] = ['error', 'That student no longer exists.'];
    } elseif ($action === 'reset') {
        $temporary = temporary_password();
        $pdo->prepare("UPDATE users SET password_hash = ?, must_change_password = 1, reset_requested_at = NULL WHERE id = ?")
            ->execute([password_hash($temporary, PASSWORD_DEFAULT), $studentId]);
        $_SESSION['flash'] = ['success', 'Temporary password for ' . $student['full_name'] . ': ' . $temporary . ' (they will be asked to choose a new password the first time they log in).'];
    } elseif ($action === 'dismiss') {
        $pdo->prepare("UPDATE users SET reset_requested_at = NULL WHERE id = ? AND role = 'student'")->execute([$studentId]);
        $_SESSION['flash'] = ['success', 'The password reset request from ' . $student['full_name'] . ' was dismissed.'];
    } elseif ($action === 'delete') {
        $pdo->beginTransaction();
        $pdo->prepare("DELETE FROM retake_requests WHERE student_id = ?")->execute([$studentId]);
        $pdo->prepare("DELETE FROM attempts WHERE student_id = ?")->execute([$studentId]);
        $pdo->prepare("DELETE FROM users WHERE id = ? AND role = 'student'")->execute([$studentId]);
        $pdo->commit();
        $_SESSION['flash'] = ['success', $student['full_name'] . ' and all of their exam results were deleted.'];
    }

    header('Location: students.php' . (isset($_GET['q']) && $_GET['q'] !== '' ? '?q=' . urlencode($_GET['q']) : ''));
    exit;
}

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$search = trim($_GET['q'] ?? '');

$sql = "SELECT u.id, u.full_name, u.student_id, u.email, u.created_at, u.reset_requested_at,
            (SELECT COUNT(*) FROM attempts a WHERE a.student_id = u.id AND a.status = 'submitted') AS attempts
        FROM users u
        WHERE u.role = 'student'";
$params = [];

if ($search !== '') {
    $sql .= " AND (u.full_name LIKE ? OR u.student_id LIKE ? OR u.email LIKE ?)";
    $like = '%' . $search . '%';
    $params = [$like, $like, $like];
}

$sql .= " ORDER BY (u.reset_requested_at IS NULL), u.reset_requested_at, u.created_at DESC, u.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$students = $stmt->fetchAll();

$requestCount = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'student' AND reset_requested_at IS NOT NULL")->fetchColumn();

require __DIR__ . '/_layout_top.php';
?>

<?php if ($flash): ?>
    <div class="alert <?= $flash[0] === 'success' ? 'alert-success' : 'alert-error' ?>"><?= htmlspecialchars($flash[1]) ?></div>
<?php endif; ?>

<?php if ($requestCount > 0): ?>
    <div class="alert alert-warn"><?= $requestCount ?> student<?= $requestCount === 1 ? ' has' : 's have' ?> asked for a password reset and <?= $requestCount === 1 ? 'is' : 'are' ?> listed first. Use Reset password to give them a temporary password, or Dismiss to ignore the request.</div>
<?php endif; ?>

<div class="dash-panel">
    <div class="dash-panel-header">
        <h2>Registered students (<?= count($students) ?>)</h2>
        <form method="GET" class="student-search">
            <input type="text" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="Search name, ID or email">
            <button type="submit" class="btn btn-outline" style="padding:9px 16px;font-size:13px;">Search</button>
            <?php if ($search !== ''): ?>
                <a href="students.php" class="btn btn-outline" style="padding:9px 16px;font-size:13px;">Clear</a>
            <?php endif; ?>
        </form>
    </div>

    <?php if (empty($students)): ?>
        <div class="empty-state"><?= $search !== '' ? 'No students match your search.' : 'No students have registered yet.' ?></div>
    <?php else: ?>
        <table class="dash-table">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Student ID</th>
                    <th>Email</th>
                    <th>Exams taken</th>
                    <th>Registered</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($students as $s): ?>
                    <tr>
                        <td><?= htmlspecialchars($s['full_name']) ?><?php if ($s['reset_requested_at']): ?> <span class="badge badge-yellow">Reset requested</span><?php endif; ?></td>
                        <td><?= htmlspecialchars($s['student_id'] ?? '') ?></td>
                        <td><?= htmlspecialchars($s['email']) ?></td>
                        <td><?= (int)$s['attempts'] ?></td>
                        <td><?= date('M j, Y', strtotime($s['created_at'])) ?></td>
                        <td style="text-align:right; white-space:nowrap;">
                            <?php if ($s['reset_requested_at']): ?>
                                <form method="POST" action="students.php<?= $search !== '' ? '?q=' . urlencode($search) : '' ?>" class="row-form">
                                    <input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?>">
                                    <input type="hidden" name="id" value="<?= $s['id'] ?>">
                                    <button type="submit" name="action" value="dismiss" class="link-btn dismiss">Dismiss</button>
                                </form>
                            <?php endif; ?>
                            <form method="POST" action="students.php<?= $search !== '' ? '?q=' . urlencode($search) : '' ?>" class="row-form" onsubmit="return confirm('Generate a new temporary password for <?= htmlspecialchars(addslashes($s['full_name']), ENT_QUOTES) ?>? Their current password will stop working.')">
                                <input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?>">
                                <input type="hidden" name="id" value="<?= $s['id'] ?>">
                                <button type="submit" name="action" value="reset" class="link-btn approve">Reset password</button>
                            </form>
                            <form method="POST" action="students.php<?= $search !== '' ? '?q=' . urlencode($search) : '' ?>" class="row-form" onsubmit="return confirm('Delete <?= htmlspecialchars(addslashes($s['full_name']), ENT_QUOTES) ?> and all of their exam results? This cannot be undone.')">
                                <input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?>">
                                <input type="hidden" name="id" value="<?= $s['id'] ?>">
                                <button type="submit" name="action" value="delete" class="link-btn deny">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<style>
.student-search { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; }
.student-search input[type="text"] { width: 240px; padding: 9px 12px; border: 1px solid var(--border); border-radius: var(--radius-sm); font-size: 14px; }
.row-form { display: inline; }
.link-btn { background: none; border: none; font-size: 14px; font-weight: 600; cursor: pointer; padding: 0; margin-left: 14px; font-family: inherit; }
.link-btn.approve { color: var(--green); }
.link-btn.deny { color: #9b2c2c; }
.link-btn.dismiss { color: var(--text-muted); }
</style>

<?php require __DIR__ . '/_layout_bottom.php'; ?>
