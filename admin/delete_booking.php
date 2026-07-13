<?php
include './config/config.php';

if (isset($_POST['booking_id']) && is_numeric($_POST['booking_id'])) {
    $booking_id = (int)$_POST['booking_id'];
    $query = "DELETE FROM Bookings WHERE booking_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $booking_id);
    if ($stmt->execute()) {
        $stmt->close();
        $conn->close();
        header('Location: admin_dashboard.php?booking_deleted');
        exit();
    } else {
        echo "Error: " . $stmt->error;
    }
    $stmt->close();
    $conn->close();
} else {
    echo "Invalid booking ID.";
}
?>