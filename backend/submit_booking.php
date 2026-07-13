<?php
// submit_booking.php
header('Content-Type: application/json');
require __DIR__ . '/vendor/autoload.php'; // PHPMailer
require_once './admin/config/config.php'; // Database and email configuration

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;


$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit;
}

// Read JSON input
$data = json_decode(file_get_contents("php://input"), true);
if (!$data) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid JSON data']);
    exit;
}

// Extract and validate
$name = trim($data['name'] ?? '');
$email = trim($data['email'] ?? '');
$phone = trim($data['phone'] ?? '');
$address = trim($data['address'] ?? '');
$preferred_contact_time = trim($data['preferred_contact_time'] ?? '');
$interested = trim($data['interested'] ?? '');
$notes = trim($data['notes'] ?? '');
$cart = $data['cart'] ?? [];

// Calculate total price from cart
$total = 0;
foreach ($cart as $item) {
    $total += floatval($item['price'] ?? 0);
}

if (empty($name) || empty($email) || empty($cart)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Missing required fields']);
    exit;
}

// Add email validation
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid email format']);
    exit;
}

// Start transaction
$conn->begin_transaction();

try {
    // Insert booking (added total_price)
    $stmt = $conn->prepare("INSERT INTO bookings (user_name, user_email, user_phone, address, preferred_contact_time, notes, submission_date, total_price) VALUES (?, ?, ?, ?, ?, ?, NOW(), ?)");
    $stmt->bind_param("ssssssd", $name, $email, $phone, $address, $preferred_contact_time, $notes, $total);
    $stmt->execute();
    $booking_id = $stmt->insert_id;
    $stmt->close();

    // Insert booking services
    $stmt = $conn->prepare("INSERT INTO booking_services (booking_id, service_id) VALUES (?, ?)");
    foreach ($cart as $item) {
        $sid = intval($item['service_id']);
        $stmt->bind_param("ii", $booking_id, $sid);
        $stmt->execute();
    }
    $stmt->close();

    $conn->commit();

    // ---------------- EMAIL SECTION ----------------
    $mail = new PHPMailer(true);
    try {
        // Server settings
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = EMAIL_USER;
        $mail->Password = EMAIL_PASS;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;

        // Recipients
        $mail->setFrom(EMAIL_USER, 'Prettyz Cleaning Services');
        $mail->addAddress($email, $name);
        $mail->addReplyTo(EMAIL_USER, 'Prettyz Cleaning');

        // Content
        $mail->isHTML(true);
        $mail->Subject = "Your Prettyz Cleaning Booking Confirmation";

        // Build booking summary
        $servicesList = '';
        foreach ($cart as $item) {
            $lineTotal = number_format($item['price'], 2);
            $servicesList .= "<li>{$item['service']} — \${$lineTotal}</li>";
        }

        $mailBody = "
            <h2>Thank you for booking with Prettyz Cleaning Services!</h2>
            <p>Hi <strong>{$name}</strong>,</p>
            <p>We have received your booking request. Below are your details:</p>
            <ul>
              
              <li><strong>Name:</strong> {$name}</li>
              <li><strong>Email:</strong> {$email}</li>
              <li><strong>Phone:</strong> {$phone}</li>
              <li><strong>Preferred Contact Time:</strong> {$preferred_contact_time}</li>
              <li><strong>Address:</strong> {$address}</li>
            </ul>
            <h3>Services Selected:</h3>
            <ul>{$servicesList}</ul>
            <p><strong>Total:</strong> $" . number_format($total, 2) . "</p>
            <p><strong>Additional Notes:</strong> " . nl2br(htmlspecialchars($notes)) . "</p>
            <br>
            <p>We’ll contact you shortly to confirm the schedule.</p>
            <br>
            <p>— Prettyz Cleaning Team</p>
        ";

        $mail->Body = $mailBody;

        $mail->send();

        echo json_encode([
            'success' => true,
            'booking_id' => $booking_id,
            'message' => 'Booking saved and email sent successfully'
        ]);
    } catch (Exception $e) {
        echo json_encode([
            'success' => true,
            'booking_id' => $booking_id,
            'warning' => 'Booking saved, but email failed: ' . $mail->ErrorInfo
        ]);
    }

} catch (Exception $e) {
    $conn->rollback();
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error saving booking: ' . $e->getMessage()]);
}

$conn->close();
?>