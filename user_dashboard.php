<?php
session_start();
require_once 'includes/db.php';

// Authentication check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'User') {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Handle marking notifications as read
if (isset($_GET['mark_read'])) {
    $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?")->execute([$user_id]);
    header("Location: user_dashboard.php");
    exit;
}

// Fetch user's shortage reports
$stmt_shortages = $pdo->prepare("SELECT * FROM shortage_reports WHERE user_id = ? ORDER BY report_date DESC");
$stmt_shortages->execute([$user_id]);
$shortages = $stmt_shortages->fetchAll(PDO::FETCH_ASSOC);

// Fetch user's maintenance issues
$stmt_maintenance = $pdo->prepare("SELECT * FROM maintenance_issues WHERE user_id = ? ORDER BY created_at DESC");
$stmt_maintenance->execute([$user_id]);
$maintenance_issues = $stmt_maintenance->fetchAll(PDO::FETCH_ASSOC);

// Fetch unread notifications
$stmt_notif = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? AND is_read = 0 ORDER BY created_at DESC");
$stmt_notif->execute([$user_id]);
$notifications = $stmt_notif->fetchAll(PDO::FETCH_ASSOC);
?>
<?php require_once 'includes/header.php'; ?>

<div class="container">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2>My Dashboard</h2>
        <div>
            <a href="report_shortage.php" class="btn btn-warning mb-2">Report Water Shortage</a>
            <a href="report_maintenance.php" class="btn btn-danger mb-2">Report Maintenance Issue</a>
        </div>
    </div>

    <?php if (!empty($notifications)): ?>
        <div class="card shadow-lg border-0 rounded-4 mb-4" style="background: rgba(0, 210, 255, 0.05); border-left: 4px solid #00d2ff !important;">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold text-primary mb-0"><span class="fs-4 me-2">🔔</span> Recent Updates</h5>
                    <a href="?mark_read=1" class="btn btn-sm btn-outline-primary">Mark all as read</a>
                </div>
                <ul class="list-unstyled mb-0">
                    <?php foreach ($notifications as $n): ?>
                        <li class="mb-2 p-3 rounded" style="background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1);">
                            <strong>Update:</strong> <?= htmlspecialchars($n['message']) ?>
                            <br><small class="text-muted"><?= date('M j, Y, g:i a', strtotime($n['created_at'])) ?></small>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    <?php endif; ?>

    <div class="card shadow-sm mt-4">
        <div class="card-header bg-white">
            <h5 class="mb-0">My Shortage Reports</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>ID</th>
                            <th>Area</th>
                            <th>Severity</th>
                            <th>Status</th>
                            <th>Report Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($shortages)): ?>
                            <tr><td colspan="5" class="text-center">You haven't submitted any reports yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($shortages as $row): ?>
                                <tr>
                                    <td><?= htmlspecialchars($row['id']) ?></td>
                                    <td><?= htmlspecialchars($row['area']) ?></td>
                                    <td><?= htmlspecialchars($row['severity']) ?></td>
                                    <td>
                                        <span class="badge bg-<?= $row['status'] == 'Resolved' ? 'success' : 'secondary' ?>">
                                            <?= htmlspecialchars($row['status']) ?>
                                        </span>
                                    </td>
                                    <td><?= htmlspecialchars($row['report_date']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card shadow-sm mt-4 mb-5">
        <div class="card-header bg-white">
            <h5 class="mb-0">My Maintenance Issues</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>ID</th>
                            <th>Location</th>
                            <th>Description</th>
                            <th>Photo</th>
                            <th>Status</th>
                            <th>Reported On</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($maintenance_issues)): ?>
                            <tr><td colspan="5" class="text-center">You haven't submitted any maintenance issues yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($maintenance_issues as $row): ?>
                                <tr>
                                    <td><?= htmlspecialchars($row['id']) ?></td>
                                    <td><?= htmlspecialchars($row['location']) ?></td>
                                    <td><?= htmlspecialchars($row['description']) ?></td>
                                    <td>
                                        <?php if (!empty($row['image_path'])): ?>
                                            <a href="<?= htmlspecialchars($row['image_path']) ?>" target="_blank">
                                                <img src="<?= htmlspecialchars($row['image_path']) ?>" alt="Issue" style="height: 40px; border-radius: 4px; object-fit: cover;">
                                            </a>
                                        <?php else: ?>
                                            <span class="text-muted small">None</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge bg-<?= $row['status'] == 'Fixed' ? 'success' : ($row['status'] == 'In Progress' ? 'warning' : 'secondary') ?>">
                                            <?= htmlspecialchars($row['status']) ?>
                                        </span>
                                    </td>
                                    <td><?= htmlspecialchars($row['created_at']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>