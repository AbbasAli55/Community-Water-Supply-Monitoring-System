<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/db.php';

$unread_count = 0;
if (isset($_SESSION['user_id'])) {
    try {
        $stmt_notif_count = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
        $stmt_notif_count->execute([$_SESSION['user_id']]);
        $unread_count = $stmt_notif_count->fetchColumn();
    } catch (PDOException $e) {
        // Ignore if notifications table doesn't exist yet
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Community Water System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body class="bg-light d-flex flex-column min-vh-100">

<nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center" href="#">
            <span class="fs-4 me-2">💧</span> Water System
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= $_SESSION['role'] === 'Admin' ? 'admin_dashboard.php' : 'user_dashboard.php' ?>">Dashboard</a>
                    </li>
                <?php endif; ?>
            </ul>
            <div class="mx-auto">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <span class="navbar-text text-white fw-semibold">Welcome, <?= htmlspecialchars($_SESSION['username']) ?></span>
                <?php endif; ?>
            </div>
            <div class="d-flex align-items-center">
                <ul class="navbar-nav me-3">
                    <?php if (isset($_SESSION['user_id'])): ?>
                    <li class="nav-item me-2">
                        <a class="nav-link" href="<?= $_SESSION['role'] === 'Admin' ? 'admin_dashboard.php' : 'user_dashboard.php' ?>">
                            🔔 Notification
                            <?php if ($unread_count > 0): ?>
                                <span class="badge bg-danger ms-1"><?= $unread_count ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="settings.php">⚙️ Settings</a>
                    </li>
                    <?php endif; ?>
                </ul>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <a href="logout.php" class="btn btn-outline-light btn-sm mt-1 mb-1">Logout</a>
                <?php else: ?>
                    <a href="register.php" class="btn btn-primary btn-sm me-2 mt-1 mb-1">Register</a>
                    <a href="login.php" class="btn btn-outline-light btn-sm mt-1 mb-1">Login</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>
