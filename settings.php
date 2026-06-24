<?php
session_start();
require_once 'includes/db.php';

// Ensure user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$success_msg = '';
$error_msg = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'update_profile') {
        $new_username = trim($_POST['username']);
        if (empty($new_username)) {
            $error_msg = "Username cannot be empty.";
        } else {
            // Check if username exists for another user
            $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
            $stmt->execute([$new_username, $user_id]);
            if ($stmt->fetch()) {
                $error_msg = "Username is already taken by another user.";
            } else {
                $stmt = $pdo->prepare("UPDATE users SET username = ? WHERE id = ?");
                if ($stmt->execute([$new_username, $user_id])) {
                    $success_msg = "Profile updated successfully!";
                    $_SESSION['username'] = $new_username; // <-- CRITICAL FIX: Update session username
                } else {
                    $error_msg = "Failed to update profile.";
                }
            }
        }
    } elseif ($action === 'update_password') {
        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
            $error_msg = "All password fields are required.";
        } elseif ($new_password !== $confirm_password) {
            $error_msg = "New passwords do not match.";
        } else {
            // Verify current password
            $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            $db_password = $stmt->fetchColumn();

            if (password_verify($current_password, $db_password)) {
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                if ($stmt->execute([$hashed_password, $user_id])) {
                    $success_msg = "Password updated successfully!";
                } else {
                    $error_msg = "Failed to update password.";
                }
            } else {
                $error_msg = "Incorrect current password.";
            }
        }
    }
}

// Fetch user details for display
$stmt = $pdo->prepare("SELECT username, role, created_at FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
?>

<?php require_once 'includes/header.php'; ?>

<div class="container mt-5 mb-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="text-center mb-4">
                <div class="display-4 mb-2">⚙️</div>
                <h3 class="fw-bold text-white shadow-sm d-inline-block px-4 py-2 rounded bg-primary bg-opacity-75">Account Settings</h3>
            </div>

            <?php if ($error_msg): ?>
                <div class="alert alert-danger shadow-sm"><?= htmlspecialchars($error_msg) ?></div>
            <?php endif; ?>
            <?php if ($success_msg): ?>
                <div class="alert alert-success shadow-sm"><?= htmlspecialchars($success_msg) ?></div>
            <?php endif; ?>

            <!-- Profile Information Card -->
            <div class="card shadow-lg border-0 rounded-4 mb-4">
                <div class="card-header bg-white border-bottom-0 pt-4 pb-0 px-4">
                    <h5 class="fw-bold text-primary mb-0">Profile Information</h5>
                </div>
                <div class="card-body p-4">
                    <div class="row mb-3">
                        <div class="col-sm-4 text-muted fw-semibold">Account Role:</div>
                        <div class="col-sm-8">
                            <span class="badge bg-<?= $user['role'] === 'Admin' ? 'danger' : 'primary' ?> fs-6">
                                <?= htmlspecialchars($user['role']) ?>
                            </span>
                        </div>
                    </div>
                    <div class="row mb-4">
                        <div class="col-sm-4 text-muted fw-semibold">Member Since:</div>
                        <div class="col-sm-8 text-dark fw-medium">
                            <?= date('F j, Y', strtotime($user['created_at'])) ?>
                        </div>
                    </div>

                    <form method="POST" action="settings.php">
                        <input type="hidden" name="action" value="update_profile">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Username</label>
                            <input type="text" name="username" class="form-control form-control-lg" value="<?= htmlspecialchars($user['username']) ?>" required>
                        </div>
                        <button type="submit" class="btn btn-primary px-4">Update Username</button>
                    </form>
                </div>
            </div>

            <!-- Change Password Card -->
            <div class="card shadow-lg border-0 rounded-4">
                <div class="card-header bg-white border-bottom-0 pt-4 pb-0 px-4">
                    <h5 class="fw-bold text-primary mb-0">Change Password</h5>
                </div>
                <div class="card-body p-4">
                    <form method="POST" action="settings.php">
                        <input type="hidden" name="action" value="update_password">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Current Password</label>
                            <input type="password" name="current_password" class="form-control form-control-lg" placeholder="Verify your current password" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">New Password</label>
                            <input type="password" name="new_password" class="form-control form-control-lg" placeholder="Create a new password" required>
                        </div>
                        <div class="mb-4">
                            <label class="form-label fw-semibold">Confirm New Password</label>
                            <input type="password" name="confirm_password" class="form-control form-control-lg" placeholder="Confirm your new password" required>
                        </div>
                        <button type="submit" class="btn btn-warning px-4 text-dark fw-bold">Update Password</button>
                    </form>
                </div>
            </div>

        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>