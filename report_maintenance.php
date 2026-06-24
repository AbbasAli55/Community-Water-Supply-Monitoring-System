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
    $description = trim($_POST['description']);
    $location = trim($_POST['location']);
    
    // Handle image upload
    $image_path = null;
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $target_dir = "uploads/";
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0777, true); // Auto-create uploads folder
        }
        $file_name = time() . "_" . basename($_FILES["image"]["name"]);
        $target_file = $target_dir . $file_name;
        $file_type = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));
        
        if (in_array($file_type, ['jpg', 'jpeg', 'png', 'gif'])) {
            if (move_uploaded_file($_FILES["image"]["tmp_name"], $target_file)) {
                $image_path = $target_file;
            }
        }
    }

    // PHP Server-Side Validation
    if (empty($description) || empty($location)) {
        $message = "<div class='alert alert-danger'>All fields are required.</div>";
    } else {
        // Insert into database
        $stmt = $pdo->prepare("INSERT INTO maintenance_issues (user_id, description, location, image_path) VALUES (:user_id, :description, :location, :image_path)");
        if ($stmt->execute(['user_id' => $_SESSION['user_id'], 'description' => $description, 'location' => $location, 'image_path' => $image_path])) {
            $message = "<div class='alert alert-success'>Maintenance issue reported successfully!</div>";
        } else {
            $message = "<div class='alert alert-danger'>Failed to submit report.</div>";
        }
    }
}
?>
<?php require_once 'includes/header.php'; ?>
<div class="container mt-4">
    <h2>Report Maintenance Issue</h2>
    <?= $message ?>
    <form id="maintenanceForm" method="POST" enctype="multipart/form-data">
        <div class="mb-3">
            <label for="location" class="form-label">Location (e.g., Street name, Landmark)</label>
            <input type="text" class="form-control" id="location" name="location">
        </div>
        <div class="mb-3">
            <label for="description" class="form-label">Issue Description (e.g., Broken pipe, Leakage)</label>
            <textarea class="form-control" id="description" name="description" rows="4"></textarea>
        </div>
        <div class="mb-3">
            <label for="image" class="form-label">Upload Photo (Optional)</label>
            <input type="file" class="form-control" id="image" name="image" accept="image/*">
        </div>
        <button type="submit" class="btn btn-danger">Submit Issue</button>
    </form>
</div>
<?php require_once 'includes/footer.php'; ?>