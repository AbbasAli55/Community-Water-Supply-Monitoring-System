<?php
session_start();
require_once 'includes/db.php';

// 1. Authentication & Role Check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    if (isset($_SESSION['user_id'])) {
        header("Location: user_dashboard.php");
    } else {
        header("Location: login.php");
    }
    exit;
}

// 1.5 Handle CSV Export for Tanker Schedules
if (isset($_GET['export']) && $_GET['export'] === 'schedules') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=tanker_schedules.csv');
    $output = fopen('php://output', 'w');
    fputcsv($output, ['ID', 'Area', 'Delivery Date', 'Driver Name', 'Status']);
    $stmt = $pdo->query("SELECT id, area, delivery_date, driver_name, status FROM tanker_schedules ORDER BY delivery_date ASC");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        fputcsv($output, $row);
    }
    fclose($output);
    exit;
}

$message = '';

// 2. Handle CRUD Operations (Create, Update, Delete)
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'add') {
            $area = trim($_POST['area']);
            $delivery_date = trim($_POST['delivery_date']);
            $driver_name = trim($_POST['driver_name']);
            $status = trim($_POST['status']);

            if (empty($area) || empty($delivery_date) || empty($driver_name)) {
                $message = "<div class='alert alert-danger'>All fields are required.</div>";
            } else {
                $stmt = $pdo->prepare("INSERT INTO tanker_schedules (area, delivery_date, driver_name, status) VALUES (?, ?, ?, ?)");
                $stmt->execute([$area, $delivery_date, $driver_name, $status]);
                $message = "<div class='alert alert-success'>Schedule added successfully!</div>";
            }
        } 
        elseif ($action === 'update') {
            $id = $_POST['id'];
            $area = trim($_POST['area']);
            $delivery_date = trim($_POST['delivery_date']);
            $driver_name = trim($_POST['driver_name']);
            $status = trim($_POST['status']);

            $stmt = $pdo->prepare("UPDATE tanker_schedules SET area=?, delivery_date=?, driver_name=?, status=? WHERE id=?");
            $stmt->execute([$area, $delivery_date, $driver_name, $status, $id]);
            $message = "<div class='alert alert-success'>Schedule updated successfully!</div>";
        } 
        elseif ($action === 'delete') {
            $id = $_POST['id'];
            $stmt = $pdo->prepare("DELETE FROM tanker_schedules WHERE id=?");
            $stmt->execute([$id]);
            $message = "<div class='alert alert-success'>Schedule deleted successfully!</div>";
        }
        elseif ($action === 'resolve_shortage') {
            $id = $_POST['id'];
            
            $stmt_info = $pdo->prepare("SELECT user_id, area FROM shortage_reports WHERE id=?");
            $stmt_info->execute([$id]);
            $info = $stmt_info->fetch(PDO::FETCH_ASSOC);
            
            $stmt = $pdo->prepare("UPDATE shortage_reports SET status='Resolved' WHERE id=?");
            $stmt->execute([$id]);
            
            if ($info) {
                $msg = "Your shortage report for '" . $info['area'] . "' has been marked as Resolved.";
                $pdo->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)")->execute([$info['user_id'], $msg]);
            }
            $message = "<div class='alert alert-success'>Shortage report marked as resolved.</div>";
        }
        elseif ($action === 'update_maintenance') {
            $id = $_POST['id'];
            $status = $_POST['status'];
            
            $stmt_info = $pdo->prepare("SELECT user_id, location FROM maintenance_issues WHERE id=?");
            $stmt_info->execute([$id]);
            $info = $stmt_info->fetch(PDO::FETCH_ASSOC);
            
            $stmt = $pdo->prepare("UPDATE maintenance_issues SET status=? WHERE id=?");
            $stmt->execute([$status, $id]);
            
            if ($info) {
                $msg = "Your maintenance issue at '" . $info['location'] . "' status has been updated to: " . $status . ".";
                $pdo->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)")->execute([$info['user_id'], $msg]);
            }
            $message = "<div class='alert alert-success'>Maintenance issue updated successfully!</div>";
        }
        elseif ($action === 'delete_user') {
            $id = $_POST['id'];
            if ($id != $_SESSION['user_id']) {
                $stmt = $pdo->prepare("DELETE FROM users WHERE id=?");
                $stmt->execute([$id]);
                $message = "<div class='alert alert-success'>User deleted successfully!</div>";
            } else {
                $message = "<div class='alert alert-danger'>You cannot delete your own account.</div>";
            }
        }
        elseif ($action === 'update_role') {
            $id = $_POST['id'];
            $new_role = $_POST['role'];
            if ($id != $_SESSION['user_id'] && in_array($new_role, ['Admin', 'User'])) {
                $stmt = $pdo->prepare("UPDATE users SET role=? WHERE id=?");
                $stmt->execute([$new_role, $id]);
                $message = "<div class='alert alert-success'>User role updated to $new_role!</div>";
            }
        }
    } catch(PDOException $e) {
        $message = "<div class='alert alert-danger'>Error: " . htmlspecialchars($e->getMessage()) . "</div>";
    }
}

try {
    // 3. Read Operation: Fetch schedules
    $stmt = $pdo->query("SELECT * FROM tanker_schedules ORDER BY delivery_date ASC");
    $schedules = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // 4. Read Operation: Fetch shortage reports with usernames
    $stmt_shortages = $pdo->query("SELECT s.*, u.username FROM shortage_reports s JOIN users u ON s.user_id = u.id ORDER BY s.report_date DESC");
    $shortages = $stmt_shortages->fetchAll(PDO::FETCH_ASSOC);
    
    // 5. Read Operation: Fetch maintenance issues with usernames
    $stmt_maintenance = $pdo->query("SELECT m.*, u.username FROM maintenance_issues m JOIN users u ON m.user_id = u.id ORDER BY m.created_at DESC");
    $maintenance = $stmt_maintenance->fetchAll(PDO::FETCH_ASSOC);
    
    // 6. Read Operation: Fetch all users (with optional search filter)
    $search = trim($_GET['search'] ?? '');
    if ($search) {
        $stmt_users = $pdo->prepare("SELECT id, username, role, created_at FROM users WHERE username LIKE ? ORDER BY created_at DESC");
        $stmt_users->execute(["%$search%"]);
    } else {
        $stmt_users = $pdo->query("SELECT id, username, role, created_at FROM users ORDER BY created_at DESC");
    }
    $users = $stmt_users->fetchAll(PDO::FETCH_ASSOC);
    
    // 7. Fetch statistics
    $stat_schedules = $pdo->query("SELECT COUNT(*) FROM tanker_schedules")->fetchColumn();
    $stat_shortages = $pdo->query("SELECT COUNT(*) FROM shortage_reports WHERE status != 'Resolved'")->fetchColumn();
    $stat_maintenance = $pdo->query("SELECT COUNT(*) FROM maintenance_issues WHERE status != 'Fixed'")->fetchColumn();
    $stat_users = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();


} catch (PDOException $e) {
    die("<div style='font-family: sans-serif; padding: 2rem;'><h2>Database Error</h2><p>" . htmlspecialchars($e->getMessage()) . "</p><p><b>Hint:</b> You likely need to import the <code>water_system.sql</code> file in phpMyAdmin so the tables exist!</p></div>");
}
?>

<?php require_once 'includes/header.php'; ?>

<div class="container">
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card text-bg-primary mb-3 shadow-sm">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="card-title text-uppercase fw-bold text-white-50 mb-1" style="font-size: 0.8rem; letter-spacing: 0.5px;">Tanker Schedules</h6>
                        <p class="card-text display-5 fw-bold mb-0"><?= htmlspecialchars($stat_schedules) ?></p>
                    </div>
                    <div class="display-4 opacity-50">🚚</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-bg-warning mb-3 shadow-sm">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="card-title text-uppercase fw-bold text-white-50 mb-1" style="font-size: 0.8rem; letter-spacing: 0.5px;">Pending Shortages</h6>
                        <p class="card-text display-5 fw-bold mb-0"><?= htmlspecialchars($stat_shortages) ?></p>
                    </div>
                    <div class="display-4 opacity-50">💧</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-bg-danger mb-3 shadow-sm">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="card-title text-uppercase fw-bold text-white-50 mb-1">Open Issues</h6>
                        <p class="card-text display-5 fw-bold mb-0"><?= htmlspecialchars($stat_maintenance) ?></p>
                    </div>
                    <div class="display-4 opacity-50">🔧</div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-bg-success mb-3 shadow-sm">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="card-title text-uppercase fw-bold text-white-50 mb-1">Registered Users</h6>
                        <p class="card-text display-5 fw-bold mb-0"><?= htmlspecialchars($stat_users) ?></p>
                    </div>
                    <div class="display-4 opacity-50">👥</div>
                </div>
            </div>
        </div>
    </div>

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2>Manage Tanker Schedules</h2>
        <div>
            <a href="?export=schedules" class="btn btn-success me-2">📥 Export CSV</a>
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#scheduleModal" onclick="resetForm()">
                + Add New Schedule
            </button>
        </div>
    </div>

    <?= $message ?>

    <!-- Read Operation: Display Data in a Table -->
    <div class="card shadow-sm">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-dark">
                        <tr>
                            <th>ID</th>
                            <th>Area</th>
                            <th>Delivery Date</th>
                            <th>Driver Name</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($schedules)): ?>
                            <tr><td colspan="6" class="text-center">No schedules found.</td></tr>
                        <?php else: ?>
                            <?php foreach ($schedules as $row): ?>
                                <tr>
                                    <td><?= htmlspecialchars($row['id']) ?></td>
                                    <td><?= htmlspecialchars($row['area']) ?></td>
                                    <td><?= htmlspecialchars($row['delivery_date']) ?></td>
                                    <td><?= htmlspecialchars($row['driver_name']) ?></td>
                                    <td>
                                        <span class="badge bg-<?= $row['status'] == 'Delivered' ? 'success' : ($row['status'] == 'On Route' ? 'warning' : 'info') ?>">
                                            <?= htmlspecialchars($row['status']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <!-- Update Button triggers Modal and populates data -->
                                        <button class="btn btn-sm btn-outline-secondary" 
                                                onclick='editSchedule(<?= htmlspecialchars(json_encode($row), ENT_QUOTES, 'UTF-8') ?>)' 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#scheduleModal">Edit</button>
                                        
                                        <!-- Delete Form -->
                                        <form method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this schedule?');">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Manage Shortage Reports -->
    <div class="d-flex justify-content-between align-items-center mt-5 mb-3">
        <h2>Manage Shortage Reports</h2>
    </div>
    <div class="card shadow-sm">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-dark">
                        <tr>
                            <th>ID</th>
                            <th>User</th>
                            <th>Area</th>
                            <th>Severity</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($shortages)): ?>
                            <tr><td colspan="6" class="text-center">No shortage reports found.</td></tr>
                        <?php else: ?>
                            <?php foreach ($shortages as $row): ?>
                                <tr>
                                    <td><?= htmlspecialchars($row['id']) ?></td>
                                    <td><?= htmlspecialchars($row['username']) ?></td>
                                    <td><?= htmlspecialchars($row['area']) ?></td>
                                    <td><?= htmlspecialchars($row['severity']) ?></td>
                                    <td>
                                        <span class="badge bg-<?= $row['status'] == 'Resolved' ? 'success' : 'secondary' ?>">
                                            <?= htmlspecialchars($row['status']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($row['status'] !== 'Resolved'): ?>
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="action" value="resolve_shortage">
                                            <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-success">Mark Resolved</button>
                                        </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Manage Maintenance Issues -->
    <div class="d-flex justify-content-between align-items-center mt-5 mb-3">
        <h2>Manage Maintenance Issues</h2>
    </div>
    <div class="card shadow-sm mb-5">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-dark">
                        <tr>
                            <th>ID</th>
                            <th>User</th>
                            <th>Location</th>
                            <th>Description</th>
                            <th>Photo</th>
                            <th>Status</th>
                            <th>Update</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($maintenance)): ?>
                            <tr><td colspan="6" class="text-center">No maintenance issues found.</td></tr>
                        <?php else: ?>
                            <?php foreach ($maintenance as $row): ?>
                                <tr>
                                    <td><?= htmlspecialchars($row['id']) ?></td>
                                    <td><?= htmlspecialchars($row['username']) ?></td>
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
                                    <td>
                                        <form method="POST" class="d-flex align-items-center gap-2">
                                            <input type="hidden" name="action" value="update_maintenance">
                                            <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                            <select name="status" class="form-select form-select-sm" required>
                                                <option value="Reported" <?= $row['status'] == 'Reported' ? 'selected' : '' ?>>Reported</option>
                                                <option value="In Progress" <?= $row['status'] == 'In Progress' ? 'selected' : '' ?>>In Progress</option>
                                                <option value="Fixed" <?= $row['status'] == 'Fixed' ? 'selected' : '' ?>>Fixed</option>
                                            </select>
                                            <button type="submit" class="btn btn-sm btn-outline-primary">Save</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Manage Users -->
    <div class="d-flex justify-content-between align-items-center mt-5 mb-3">
        <h2>Manage Users</h2>
        <form method="GET" class="d-flex">
            <input type="text" name="search" class="form-control form-control-sm me-2" placeholder="Search username..." value="<?= htmlspecialchars($search) ?>">
            <button type="submit" class="btn btn-sm btn-outline-primary">Search</button>
            <?php if ($search): ?>
                <a href="admin_dashboard.php" class="btn btn-sm btn-outline-secondary ms-2">Clear</a>
            <?php endif; ?>
        </form>
    </div>
    <div class="card shadow-sm mb-5">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-dark">
                        <tr>
                            <th>ID</th>
                            <th>Username</th>
                            <th>Role</th>
                            <th>Registered On</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($users)): ?>
                            <tr><td colspan="5" class="text-center">No users found.</td></tr>
                        <?php else: ?>
                            <?php foreach ($users as $row): ?>
                                <tr>
                                    <td><?= htmlspecialchars($row['id']) ?></td>
                                    <td><?= htmlspecialchars($row['username']) ?></td>
                                    <td>
                                        <?php if ($row['id'] != $_SESSION['user_id']): ?>
                                            <form method="POST" class="m-0">
                                                <input type="hidden" name="action" value="update_role">
                                                <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                                <div class="form-check form-check-inline mb-0">
                                                    <input class="form-check-input" type="radio" name="role" id="roleUser<?= $row['id'] ?>" value="User" <?= $row['role'] == 'User' ? 'checked' : '' ?> onchange="this.form.submit()">
                                                    <label class="form-check-label" for="roleUser<?= $row['id'] ?>">User</label>
                                                </div>
                                                <div class="form-check form-check-inline mb-0">
                                                    <input class="form-check-input" type="radio" name="role" id="roleAdmin<?= $row['id'] ?>" value="Admin" <?= $row['role'] == 'Admin' ? 'checked' : '' ?> onchange="this.form.submit()">
                                                    <label class="form-check-label" for="roleAdmin<?= $row['id'] ?>">Admin</label>
                                                </div>
                                            </form>
                                        <?php else: ?>
                                            <span class="badge bg-danger">Admin (You)</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= htmlspecialchars($row['created_at']) ?></td>
                                    <td>
                                        <?php if ($row['id'] != $_SESSION['user_id']): ?>
                                        <form method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this user?');">
                                            <input type="hidden" name="action" value="delete_user">
                                            <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                        </form>
                                        <?php else: ?>
                                            <span class="text-muted">Current User</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Create / Update Modal -->
<div class="modal fade" id="scheduleModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" id="modalForm">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalTitle">Add Schedule</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" id="formAction" value="add">
                    <input type="hidden" name="id" id="scheduleId" value="">
                    
                    <div class="mb-3">
                        <label>Area</label>
                        <input type="text" name="area" id="area" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label>Delivery Date</label>
                        <input type="date" name="delivery_date" id="delivery_date" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label>Driver Name</label>
                        <input type="text" name="driver_name" id="driver_name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label>Status</label>
                        <select name="status" id="status" class="form-select">
                            <option value="Scheduled">Scheduled</option>
                            <option value="On Route">On Route</option>
                            <option value="Delivered">Delivered</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Custom JS to handle Modal data population -->
<script>
function resetForm() {
    document.getElementById('modalTitle').innerText = 'Add Schedule';
    document.getElementById('formAction').value = 'add';
    document.getElementById('scheduleId').value = '';
    document.getElementById('area').value = '';
    document.getElementById('delivery_date').value = '';
    document.getElementById('driver_name').value = '';
    document.getElementById('status').value = 'Scheduled';
}

function editSchedule(data) {
    document.getElementById('modalTitle').innerText = 'Edit Schedule';
    document.getElementById('formAction').value = 'update';
    
    // Populate form fields with existing data
    document.getElementById('scheduleId').value = data.id;
    document.getElementById('area').value = data.area;
    document.getElementById('delivery_date').value = data.delivery_date;
    document.getElementById('driver_name').value = data.driver_name;
    document.getElementById('status').value = data.status;
}
</script>

<?php require_once 'includes/footer.php'; ?>
