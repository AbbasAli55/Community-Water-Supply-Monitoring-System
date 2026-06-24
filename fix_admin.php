<?php
require_once 'includes/db.php';

$username = 'admin';
$password = 'admin123';

$hashed_password = password_hash($password, PASSWORD_DEFAULT);

// Check if the admin account already exists
$stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
$stmt->execute([$username]);

if ($stmt->fetch()) {
    // Update the existing admin account
    $update_stmt = $pdo->prepare("UPDATE users SET password = ?, role = 'Admin' WHERE username = ?");
    $update_stmt->execute([$hashed_password, $username]);
} else {
    // Create a brand new admin account if it doesn't exist
    $insert_stmt = $pdo->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, 'Admin')");
    $insert_stmt->execute([$username, $hashed_password]);
}

echo "<h3>Admin account guaranteed to be fixed!</h3><p>You can now go to the <a href='login.php'>Login Page</a> and log in with:</p><ul><li><b>Username:</b> admin</li><li><b>Password:</b> admin123</li></ul><p><b>Make sure to select the 'Admin' radio button before clicking Login!</b></p>";
?>