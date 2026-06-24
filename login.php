<?php
session_start();
require_once 'includes/db.php';

// If already logged in, redirect to the correct dashboard automatically
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'Admin') {
        header("Location: admin_dashboard.php");
    } else {
        header("Location: user_dashboard.php");
    }
    exit;
}

$error = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Server-side validation
    $user = trim($_POST['username']);
    $pass = trim($_POST['password']);
    $role = $_POST['role'] ?? '';

    if (empty($user) || empty($pass)) {
        $error = "Please enter both username and password.";
    } else {
        // Secure DB query using Prepared Statements
        $stmt = $pdo->prepare("SELECT id, password, role FROM users WHERE username = :username");
        $stmt->execute(['username' => $user]);
        $userData = $stmt->fetch(PDO::FETCH_ASSOC);

        // Verify password (assuming passwords are hashed using password_hash() during registration)
        if ($userData && password_verify($pass, $userData['password'])) {
            // Check if they are trying to log in as Admin but aren't one
            if ($role === 'Admin' && $userData['role'] !== 'Admin') {
                $error = "Access denied. You do not have Admin privileges.";
            } else {
                // CRITICAL FIX: Assign session data from the database, not user input.
                $_SESSION['user_id'] = $userData['id'];
                $_SESSION['role'] = $userData['role'];
                $_SESSION['username'] = $user; // <-- Add username to session

                // Redirect based on the actual role from the database
                if ($userData['role'] === 'Admin') {
                    header("Location: admin_dashboard.php");
                } else {
                    header("Location: user_dashboard.php");
                }
                exit;
            }
        } else {
            $error = "Invalid username or password.";
        }
    }
}
?>
<?php require_once 'includes/header.php'; ?>
<div class="container mt-5">
    <div class="row justify-content-center">
          <div class="col-md-5">
            <div class="card shadow-lg border-0 rounded-4 mt-4">
                <div class="card-body p-5">
                    <div class="text-center mb-4">
                        <div class="display-4 text-primary mb-2">💧</div>
                        <h3 class="fw-bold">System Login</h3>
                        <p class="text-muted">Welcome back to the water system</p>
                    </div>
                    <?php if ($error): ?>
                        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
                    <?php endif; ?>
                    <form id="loginForm" method="POST" action="login.php">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Username</label>
                            <input type="text" name="username" id="username" class="form-control form-control-lg" placeholder="Enter your username">
                            <small class="text-danger" id="userError"></small>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Password</label>
                            <input type="password" name="password" id="password" class="form-control form-control-lg" placeholder="Enter your password">
                            <small class="text-danger" id="passError"></small>
                        </div>
                        <div class="mb-4">
                            <label class="form-label fw-semibold d-block">Login As:</label>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="radio" name="role" id="roleUser" value="User" checked>
                                <label class="form-check-label" for="roleUser">User</label>
                            </div>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="radio" name="role" id="roleAdmin" value="Admin">
                                <label class="form-check-label" for="roleAdmin">Admin</label>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary btn-lg w-100 mb-3">Login</button>
                        <div class="text-center"><a href="register.php" class="text-decoration-none">Don't have an account? Register</a></div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- JavaScript Client-Side Validation -->
<script>
document.getElementById('loginForm').addEventListener('submit', function(e) {
    let isValid = true;
    const user = document.getElementById('username').value.trim();
    const pass = document.getElementById('password').value.trim();
    
    document.getElementById('userError').innerText = '';
    document.getElementById('passError').innerText = '';

    if (user === '') {
        document.getElementById('userError').innerText = 'Username is required.';
        isValid = false;
    }
    if (pass === '') {
        document.getElementById('passError').innerText = 'Password is required.';
        isValid = false;
    }

    if (!isValid) e.preventDefault(); // Stop form submission if invalid
});
</script>
<?php require_once 'includes/footer.php'; ?>
