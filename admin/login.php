<?php
session_start();
require_once './config/config.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $conn->real_escape_string($_POST['username']);
    $password = $_POST['password'];

    // Prepare and execute query to get admin details
    $query = "SELECT admin_id, password_hash FROM Admin_Users WHERE username = ? AND is_active = TRUE";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    $admin = $result->fetch_assoc();

    if ($admin) {
        // Verify password
        if (password_verify($password, $admin['password_hash'])) {
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['admin_id'] = $admin['admin_id'];
            header("Location: admin_dashboard.php");
            exit();
            
        } else {
            header("location:index.php?message=invalid_credentials");
        }
    } else {
        header( "location:index.php?message=invalid_redentials!");
    }
    $stmt->close();
}
$conn->close();
?>