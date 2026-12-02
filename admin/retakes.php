<?php
session_start();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

$pageTitle = 'Retake Requests';
$activeNav = 'retakes';

if (isset($_POST['action'], $_POST['request_id'])) {
    $requestId = (int)$_POST['request_id'];
    $newStatus = $_POST['action'] === 'approve' ? 'approved' : 'denied';

    $stmt = $pdo->prepare(
        "UPDATE retake_requests SET status = ?, resolved_at = NOW(), resolved_by = ? WHERE id = ?"
    );
    $stmt->execute([$newStatus, $_SESSION['user_id'], $requestId]);

    header('Location: retakes.php');
    exit;
}

$filter = $_GET['status'] ?? 'pending';

$sql = "SELECT r.*, u.full_name, e.title
        FROM retake_requests r
        JOIN users u ON u.id = r.student_id
        JOIN exams e ON e.id = r.exam_id";
$params = [];

if ($filter !== 'all') {
    $sql .= " WHERE r.status = ?";
    $params[] = $filter;
}

$sql .= " ORDER BY r.requested_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$requests = $stmt->fetchAll();

require __DIR__ . '/_layout_top.php';
?>

<div class="dash-panel">
    <div class="dash-panel-header">
        <h2>Retake requests</h2>
        <div style="display:flex; gap:8px;">
            <a href="?status=pending" class="btn <?= $filter === 'pending' ? 'btn-primary' : 'btn-outline' ?>" style="padding:8px 16px;font-size:13px;">Pending</a>
            <a href="?status=all" class="btn <?= $filter === 'all' ? 'btn-primary' : 'btn-outline' ?>" style="padding:8px 16px;font-size:13px;">All</a>
        </div>
    </div>

    <?php if (empty($requests)): ?>
        <div class="empty-state">No retake requests to show.</div>
    <?php else: ?>
        <table class="dash-table">
            <thead>
                <tr>
                    <th>Student</th>
                    <th>Exam</th>
                    <th>Requested</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($requests as $r): ?>
                    <tr>
                        <td><?= htmlspecialchars($r['full_name']) ?></td>
                        <td><?= htmlspecialchars($r['title']) ?></td>
                        <td><?= date('M j, Y g:i A', strtotime($r['requested_at'])) ?></td>
                        <td>
                            <?php
                                $badgeClass = $r['status'] === 'approved' ? 'badge-green' : ($r['status'] === 'denied' ? 'badge-red' : 'badge-yellow');
                            ?>
                            <span class="badge <?= $badgeClass ?>"><?= ucfirst($r['status']) ?></span>
                        </td>
                        <td style="text-align:right;">
                            <?php if ($r['status'] === 'pending'): ?>
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="request_id" value="<?= $r['id'] ?>">
                                    <button type="submit" name="action" value="approve" class="link-btn approve">Approve</button>
                                    <button type="submit" name="action" value="deny" class="link-btn deny">Deny</button>
                                </form>
                            <?php else: ?>
                                <span style="color:var(--text-muted); font-size:13px;">Resolved</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<style>
.link-btn {
    background: none;
    border: none;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
    padding: 0;
    margin-left: 14px;
}
.link-btn.approve { color: var(--green); }
.link-btn.deny { color: #9b2c2c; }
</style>

<?php require __DIR__ . '/_layout_bottom.php'; ?>
