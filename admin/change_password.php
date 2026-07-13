<?php
session_start();
require_once './config/config.php';

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: index.php?message=Please login first!");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $admin_id = $_SESSION['admin_id'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    if ($new_password === $confirm_password) {
        // Optional: Add password validation (e.g., length > 8)
        if (strlen($new_password) < 8) {
            header("Location: admin_dashboard.php?message=Password must be at least 8 characters!");
            exit();
        }

        $password_hash = password_hash($new_password, PASSWORD_DEFAULT);
        $query = "UPDATE Admin_Users SET password_hash = ? WHERE admin_id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("si", $password_hash, $admin_id);
        $stmt->execute();
        $stmt->close();
        header("Location: admin_dashboard.php?success=Password updated!");
        exit();
    } else {
        header("Location: admin_dashboard.php?message=Passwords do not match!");
        exit();
    }
}
$conn->close();
?>