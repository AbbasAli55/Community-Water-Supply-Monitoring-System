# Community Water Supply Monitoring System - Project Report

## Overview
The Community Water Supply Monitoring System is a full-stack web application built using Core PHP, MySQL, HTML5, CSS3, and Bootstrap. It provides a platform for community members to report water shortages, track maintenance issues, and view upcoming tanker delivery schedules. The application features a secure role-based authentication system separating standard "Users" from system "Admins".

## Core Functionalities and File Explanations

### 1. Database & Configuration
* **`includes/db.php`**
  * **Function:** Establishes a secure database connection using PHP Data Objects (PDO).
  * **Details:** It configures error handling to throw exceptions (`PDO::ERRMODE_EXCEPTION`) which helps in debugging. It also contains automated setup queries using `$pdo->exec()` to safely alter existing tables (like adding the `image_path` column) and create the `notifications` table if it does not already exist.

### 2. Authentication & User Management
* **`login.php`**
  * **Function:** Authenticates users and initiates secure sessions.
  * **Details:** Validates user input, fetches the user record using prepared statements to prevent SQL injection, and uses `password_verify()` to check the hashed password. It also evaluates the selected radio button role against the database role to route the user to the correct dashboard (`admin_dashboard.php` or `user_dashboard.php`).
* **`register.php`**
  * **Function:** Allows new members to create standard User accounts.
  * **Details:** Validates that passwords match, checks if the username already exists, and uses `password_hash()` with `PASSWORD_DEFAULT` to securely encrypt the password before inserting the record into the database.
* **`logout.php`**
  * **Function:** Securely ends a user session.
  * **Details:** Calls `session_unset()` and `session_destroy()` to wipe all session variables before redirecting the user back to the login page.
* **`settings.php`**
  * **Function:** User profile management.
  * **Details:** Allows logged-in users (both Admins and Users) to update their usernames and passwords. Password updates require the user to successfully input their current password before saving the new hashed password.
* **`fix_admin.php`**
  * **Function:** A utility script to guarantee admin access.
  * **Details:** Checks if the `admin` account exists. If it does, it resets the password. If it does not, it safely creates a brand new admin account so you never get locked out.

### 3. User Dashboard & Reporting Modules
* **`user_dashboard.php`**
  * **Function:** The primary hub for standard users to track their activities.
  * **Details:** Fetches and displays the user's specific shortage reports, maintenance issues, and unread notifications using PDO prepared statements. It also contains logic (`$_GET['mark_read']`) to update notifications to a "read" state so they disappear from the dashboard alerts.
* **`report.php`**
  * **Function:** Module 1 (Water Shortages).
  * **Details:** Provides a form for users to submit water shortage alerts, requiring an affected area and a severity level. Inserts the data into the `shortage_reports` table.
* **`report_maintenance.php`**
  * **Function:** Module 2 (Maintenance Issues).
  * **Details:** Allows users to report broken pipes or leaks. It includes file upload functionality using `move_uploaded_file()` to save images into an `uploads/` directory, saving the resulting file path into the `maintenance_issues` database table.

### 4. Admin Dashboard & Management
* **`admin_dashboard.php`**
  * **Function:** The centralized control panel for system administrators.
  * **Details:** 
    * **Role Protection:** Immediately blocks access if the `$_SESSION['role']` is not 'Admin', redirecting unauthorized users.
    * **CSV Export:** Listens for `$_GET['export']` and uses `fputcsv()` to stream the tanker schedules as a downloadable CSV file.
    * **Schedule CRUD:** Provides a Bootstrap modal to Create, Read, Update, and Delete upcoming tanker schedules.
    * **Issue Resolution:** Allows admins to update the status of shortage reports (to 'Resolved') and maintenance issues (to 'In Progress' or 'Fixed'). When statuses are changed, the script automatically triggers an `INSERT` into the `notifications` table to alert the reporting user.
    * **User Management:** Allows admins to delete problematic accounts or change user roles via a radio-button form auto-submit trigger.

### 5. UI/UX & Aesthetics
* **`index.php`**
  * **Function:** The public-facing landing page.
  * **Details:** Features a high-resolution hero banner, animated SVG water waves, and informative feature cards to invite community participation.
* **`includes/header.php` & `includes/footer.php`**
  * **Function:** Shared UI partials to maintain the DRY (Don't Repeat Yourself) principle.
  * **Details:** The header contains the dynamic navigation bar, adapting links based on session status, and includes a live unread notifications counter query. The footer contains the developer credits.
* **`assets/css/style.css`**
  * **Function:** The global stylesheet.
  * **Details:** Implements a modern, dark "Liquid Glass" theme using `backdrop-filter: blur()` for frosted glass effects, custom transparent overlays, premium hover interactions, and animated panning backgrounds.