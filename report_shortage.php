<?php
session_start();
require_once 'includes/db.php';

// Ensure user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$message = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $area = trim($_POST['area']);
    $severity = trim($_POST['severity']);
    
    // PHP Server-Side Validation
    if (empty($area) || empty($severity)) {
        $message = "<div class='alert alert-danger'>All fields are required.</div>";
    } else {
        // Insert into database
        $stmt = $pdo->prepare("INSERT INTO shortage_reports (user_id, area, severity) VALUES (:user_id, :area, :severity)");
        if ($stmt->execute(['user_id' => $_SESSION['user_id'], 'area' => $area, 'severity' => $severity])) {
            $message = "<div class='alert alert-success'>Shortage reported successfully!</div>";
        } else {
            $message = "<div class='alert alert-danger'>Failed to submit report.</div>";
        }
    }
}
?>
<?php require_once 'includes/header.php'; ?>
<div class="container mt-4">
    <h2>Report Water Shortage</h2>
    <?= $message ?>
    <form id="shortageForm" method="POST">
        <div class="mb-3">
            <label for="area" class="form-label">Affected Area</label>
            <input type="text" class="form-control" id="area" name="area" required>
        </div>
        <div class="mb-3">
            <label for="severity" class="form-label">Severity Level</label>
            <select class="form-select" id="severity" name="severity" required>
                <option value="">Select Severity</option>
                <option value="Low">Low</option>
                <option value="Medium">Medium</option>
                <option value="High">High</option>
                <option value="Critical">Critical</option>
            </select>
        </div>
        <button type="submit" class="btn btn-warning">Submit Report</button>
    </form>
</div>
<?php require_once 'includes/footer.php'; ?>