<?php
session_start();
require_once './config/config.php';

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: index.php");
    exit();
}

$admin_id = $_SESSION['admin_id'];

// Handle adding new admin
if (isset($_POST['add_admin'])) {
    $new_username = trim($_POST['new_username'] ?? '');
    $new_email = trim($_POST['new_email'] ?? '');
    $new_password = $_POST['new_password'] ?? '';
    $new_confirm_password = $_POST['new_confirm_password'] ?? '';

    if (empty($new_username) || empty($new_email) || empty($new_password) || empty($new_confirm_password)) {
        $add_admin_error = "All fields are required.";
    } elseif ($new_password !== $new_confirm_password) {
        $add_admin_error = "Passwords do not match.";
    } elseif (strlen($new_password) < 8) {
        $add_admin_error = "Password must be at least 8 characters.";
    } else {
        // Check if username or email exists
        $check_query = "SELECT * FROM Admin_Users WHERE username = ? OR email = ?";
        $check_stmt = $conn->prepare($check_query);
        $check_stmt->bind_param("ss", $new_username, $new_email);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        if ($check_result->num_rows > 0) {
            $add_admin_error = "Username or email already exists.";
        } else {
            $password_hash = password_hash($new_password, PASSWORD_DEFAULT);
            $is_active = 1; // Default active
            $insert_query = "INSERT INTO Admin_Users (username, password_hash, email, is_active) VALUES (?, ?, ?, ?)";
            $insert_stmt = $conn->prepare($insert_query);
            $insert_stmt->bind_param("sssi", $new_username, $password_hash, $new_email, $is_active);
            if ($insert_stmt->execute()) {
                $add_admin_success = "New admin added successfully.";
            } else {
                $add_admin_error = "Error adding admin: " . $conn->error;
            }
            $insert_stmt->close();
        }
        $check_stmt->close();
    }
}

// Handle booking deletion
if (isset($_POST['delete_booking'])) {
    $booking_id = (int)$_POST['booking_id'];
    $query = "DELETE FROM Bookings WHERE booking_id = ?";
    if ($stmt = $conn->prepare($query)) {
        $stmt->bind_param("i", $booking_id);
        $stmt->execute();
        $stmt->close();
    }
}

// Handle status update
if (isset($_POST['update_status'])) {
    $booking_id = (int)$_POST['booking_id'];
    $status = $_POST['status'];
    $query = "UPDATE Bookings SET status = ? WHERE booking_id = ?";
    if ($stmt = $conn->prepare($query)) {
        $stmt->bind_param("si", $status, $booking_id);
        $stmt->execute();
        $stmt->close();
    }
}

// Pagination for bookings
$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Fetch total bookings count for pagination
$total_bookings_count_query = "SELECT COUNT(*) as total FROM Bookings";
$total_count_result = $conn->query($total_bookings_count_query);
$total_count = $total_count_result->fetch_assoc()['total'] ?? 0;
$total_pages = ceil($total_count / $limit);

// Fetch bookings with pagination
$query = "SELECT b.booking_id, b.user_name, b.user_email, b.user_phone, b.address, b.preferred_contact_time, b.submission_date, b.status, b.total_price, b.notes,
          COALESCE(GROUP_CONCAT(DISTINCT s.name SEPARATOR ', '), 'No services selected') AS selected_services
          FROM Bookings b
          LEFT JOIN Booking_Services bs ON b.booking_id = bs.booking_id
          LEFT JOIN Services s ON bs.service_id = s.service_id
          GROUP BY b.booking_id, b.user_name, b.user_email, b.user_phone, b.address, b.preferred_contact_time, b.submission_date, b.status, b.total_price, b.notes
          ORDER BY b.submission_date DESC
          LIMIT ? OFFSET ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("ii", $limit, $offset);
$stmt->execute();
$result = $stmt->get_result();
$bookings = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// // Debugging: Output raw data to check
// echo "<pre>Debug Output - Bookings:\n";
// print_r($bookings);
// echo "</pre>";

// Analytics Queries
// Total bookings and revenue
$total_bookings_query = "SELECT COUNT(*) as total_bookings, SUM(total_price) as total_revenue FROM Bookings";
$total_result = $conn->query($total_bookings_query);
$total_stats = $total_result->fetch_assoc();

// Bookings by status with count (changed from revenue)
$status_query = "SELECT status, COUNT(*) as count FROM Bookings GROUP BY status";
$status_result = $conn->query($status_query);
$status_data = [];
while ($row = $status_result->fetch_assoc()) {
    $status_data[] = $row;
}

// Monthly bookings and revenue (last 6 months)
$monthly_query = "SELECT 
    DATE_FORMAT(submission_date, '%Y-%m') as month,
    COUNT(*) as count,
    SUM(total_price) as revenue
    FROM Bookings 
    WHERE submission_date >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(submission_date, '%Y-%m')
    ORDER BY month DESC";
$monthly_result = $conn->query($monthly_query);
$monthly_data = [];
while ($row = $monthly_result->fetch_assoc()) {
    $monthly_data[] = $row;
}

// Service breakdown analytics
$service_breakdown_query = "SELECT s.name, COUNT(bs.service_id) as count, SUM(b.total_price) as revenue
                            FROM Services s
                            JOIN Booking_Services bs ON s.service_id = bs.service_id
                            JOIN Bookings b ON bs.booking_id = b.booking_id
                            GROUP BY s.name
                            ORDER BY count DESC";
$service_result = $conn->query($service_breakdown_query);
$service_data = [];
while ($row = $service_result->fetch_assoc()) {
    $service_data[] = $row;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard - Prettyz Cleaning</title>
    <link rel="stylesheet" href="./css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .dashboard-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px; margin-bottom: 20px; }
        .metric-card { background: #f4f4f4; padding: 20px; border-radius: 8px; text-align: center; }
        .metric-value { font-size: 2em; font-weight: bold; color: #333; }
        .chart-container { width: 100%; height: 300px; margin: 20px 0; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
        .price-confirm { color: #0066cc; font-weight: bold; }
        .password-toggle { margin-top: 10px; }
        .pagination { text-align: center; margin: 20px 0; }
        .pagination a { padding: 8px 16px; margin: 0 4px; background: #ddd; text-decoration: none; border-radius: 4px; }
        .pagination a.active { background: #4CAF50; color: white; }
        .animate-on-scroll { opacity: 0; transform: translateY(50px); transition: opacity 0.6s ease-out, transform 0.6s ease-out; }
        .animate-on-scroll.visible { opacity: 1; transform: translateY(0); }
    </style>
</head>
<body>
    <header class="animate-on-scroll"><h1>Admin Dashboard</h1></header>

    <?php
    if (isset($_GET['success'])) {
        echo "<p style='color:green;'>" . htmlspecialchars($_GET['success']) . "</p>";
    } elseif (isset($_GET['message'])) {
        echo "<p style='color:red;'>" . htmlspecialchars($_GET['message']) . "</p>";
    }
    ?>

    <!-- Analytics Section -->
    <section class="analytics animate-on-scroll">
        <h2>Dashboard Analytics</h2>
        
        <!-- Key Metrics -->
        <div class="dashboard-grid">
            <div class="metric-card">
                <h3>Total Bookings</h3>
                <div class="metric-value"><?php echo $total_stats['total_bookings'] ?? 0; ?></div>
            </div>
            <div class="metric-card">
                <h3>Total Revenue</h3>
                <div class="metric-value">$<?php echo number_format($total_stats['total_revenue'] ?? 0, 2); ?></div>
            </div>
            <div class="metric-card">
                <h3>Avg. Booking Value</h3>
                <div class="metric-value">$<?php 
                    $avg = ($total_stats['total_bookings'] ?? 0) > 0 ? number_format(($total_stats['total_revenue'] ?? 0) / ($total_stats['total_bookings'] ?? 1), 2) : '0.00';
                    echo $avg;
                ?></div>
            </div>
        </div>

        <!-- Charts -->
        <div class="dashboard-grid">
            <!-- Status Distribution Pie Chart (Count-based) -->
            <div>
                <h3>Bookings by Status</h3>
                <canvas id="statusChart" class="chart-container"></canvas>
            </div>
            <!-- Monthly Trends Bar Chart -->
            <div>
                <h3>Revenue by Month (Last 6 Months)</h3>
                <canvas id="monthlyChart" class="chart-container"></canvas>
            </div>
        </div>
        
        <!-- Service Breakdown Chart -->
        <div>
            <h3>Service Breakdown (Popularity & Revenue)</h3>
            <canvas id="serviceChart" class="chart-container"></canvas>
        </div>
    </section>

    <!-- Bookings Table -->
    <section class="bookings animate-on-scroll">
        <h2>Recent Bookings</h2>
        <table>
            <tr><th>ID</th><th>Name</th><th>Email</th><th>Phone</th><th>Address</th><th>Contact Time</th><th>Services</th><th>Date</th><th>Total Price</th><th>Notes</th><th>Status</th><th>Action</th></tr>
            <?php foreach ($bookings as $booking): ?>
                <tr>
                    <td><?php echo htmlspecialchars($booking['booking_id'] ?? ''); ?></td>
                    <td><?php echo htmlspecialchars($booking['user_name'] ?? ''); ?></td>
                    <td><?php echo htmlspecialchars($booking['user_email'] ?? ''); ?></td>
                    <td><?php echo htmlspecialchars($booking['user_phone'] ?? ''); ?></td>
                    <td><?php echo htmlspecialchars($booking['address'] ?? ''); ?></td>
                    <td><?php echo htmlspecialchars($booking['preferred_contact_time'] ?? ''); ?></td>
                    <td><?php echo htmlspecialchars($booking['selected_services'] ?? 'No services selected'); ?></td>
                    <td><?php echo htmlspecialchars($booking['submission_date'] ?? ''); ?></td>
                    <td class="price-confirm">$<?php echo number_format($booking['total_price'] ?? 0, 2); ?></td>
                    <td><?php echo htmlspecialchars($booking['notes'] ?? 'No notes'); ?></td>
                    <td><?php echo htmlspecialchars($booking['status'] ?? ''); ?></td>
                    <td>
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="booking_id" value="<?php echo htmlspecialchars($booking['booking_id'] ?? ''); ?>">
                            <select name="status">
                                <option value="New" <?php echo ($booking['status'] ?? '') == 'New' ? 'selected' : ''; ?>>New</option>
                                <option value="Contacted" <?php echo ($booking['status'] ?? '') == 'Contacted' ? 'selected' : ''; ?>>Contacted</option>
                                <option value="Completed" <?php echo ($booking['status'] ?? '') == 'Completed' ? 'selected' : ''; ?>>Completed</option>
                            </select>
                            <button type="submit" name="update_status">Update</button>
                        </form>
                        <form method="POST" action="delete_booking.php" style="display:inline;" onsubmit="return confirm('Are you sure?');">
                            <input type="hidden" name="booking_id" value="<?php echo htmlspecialchars($booking['booking_id'] ?? ''); ?>">
                            <button type="submit" name="delete_booking" style="background-color:#ff4d4d;color:white;border:none;padding:6px 12px;border-radius:5px;cursor:pointer;">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
        
        <!-- Pagination -->
        <div class="pagination">
            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                <a href="?page=<?php echo $i; ?>" <?php echo $page == $i ? 'class="active"' : ''; ?>><?php echo $i; ?></a>
            <?php endfor; ?>
        </div>
    </section>

    <!-- Add New Admin -->
    <section class="add-admin animate-on-scroll">
        <button onclick="document.getElementById('add-admin-form').style.display='block'">Add New Admin</button>
        <div id="add-admin-form" style="display:none; margin: 20px 0; padding: 20px; background: #f9f9f9; border-radius: 8px;">
            <?php if (isset($add_admin_error)): ?>
                <p style="color: red;"><?php echo $add_admin_error; ?></p>
            <?php endif; ?>
            <?php if (isset($add_admin_success)): ?>
                <p style="color: green;"><?php echo $add_admin_success; ?></p>
            <?php endif; ?>
            <form method="POST">
                <input type="text" name="new_username" placeholder="Username" required>
                <input type="email" name="new_email" placeholder="Email" required>
                <input type="password" name="new_password" placeholder="New Password" class="password" required>
                <input type="password" name="new_confirm_password" placeholder="Confirm Password" class="password" required>
                <label class="password-toggle">
                    <input type="checkbox" id="showpassword-add" onclick="ToggleAddAdmin()"> Show Password
                </label>
                <button type="submit" name="add_admin">Add Admin</button>
            </form>
        </div>
    </section>

    <!-- Password Change -->
    <section class="change-password animate-on-scroll">
        <button onclick="document.getElementById('change-password').style.display='block'">Change Password</button>
        <div id="change-password" style="display:none; margin: 20px 0; padding: 20px; background: #f9f9f9; border-radius: 8px;">
            <form method="POST" action="change_password.php">
                <input type="password" name="new_password" placeholder="New Password" class="password" required>
                <input type="password" name="confirm_password" placeholder="Confirm Password" class="password" required>
                <label class="password-toggle">
                    <input type="checkbox" id="showpassword" onclick="Toggle()"> Show Password
                </label>
                <button type="submit">Change Password</button>
            </form>
        </div>
    </section>

    <a href="logout.php">Logout</a>

    <script>
        // Status Pie Chart (Count-based)
        const statusCtx = document.getElementById('statusChart').getContext('2d');
        new Chart(statusCtx, {
            type: 'pie',
            data: {
                labels: [<?php echo "'" . implode("', '", array_column($status_data, 'status')) . "'"; ?>],
                datasets: [{
                    data: [<?php echo implode(',', array_column($status_data, 'count')); ?>],
                    backgroundColor: ['#FF6384', '#36A2EB', '#FFCE56']
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                let label = context.label || '';
                                let value = context.raw || 0;
                                return `${label}: ${value} bookings`;
                            }
                        }
                    }
                }
            }
        });

        // Monthly Bar Chart (Revenue-based)
        const monthlyCtx = document.getElementById('monthlyChart').getContext('2d');
        new Chart(monthlyCtx, {
            type: 'bar',
            data: {
                labels: [<?php echo "'" . implode("', '", array_column(array_reverse($monthly_data), 'month')) . "'"; ?>],
                datasets: [{
                    label: 'Revenue ($)',
                    data: [<?php echo implode(',', array_map(function($m) { return $m['revenue'] ?? 0; }, array_reverse($monthly_data))); ?>],
                    backgroundColor: 'rgba(255, 99, 132, 0.6)'
                }]
            },
            options: {
                responsive: true,
                scales: { y: { beginAtZero: true, title: { display: true, text: 'Revenue ($)' } } },
                plugins: {
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                let value = context.raw || 0;
                                return `$${value.toFixed(2)}`;
                            }
                        }
                    }
                }
            }
        });

        // Service Breakdown Bar Chart (Dual: Count and Revenue)
        const serviceCtx = document.getElementById('serviceChart').getContext('2d');
        new Chart(serviceCtx, {
            type: 'bar',
            data: {
                labels: [<?php echo "'" . implode("', '", array_column($service_data, 'name')) . "'"; ?>],
                datasets: [
                    { label: 'Bookings Count', data: [<?php echo implode(',', array_column($service_data, 'count')); ?>], backgroundColor: 'rgba(54, 162, 235, 0.6)', yAxisID: 'y' },
                    { label: 'Revenue ($)', data: [<?php echo implode(',', array_column($service_data, 'revenue')); ?>], backgroundColor: 'rgba(255, 99, 132, 0.6)', yAxisID: 'y1' }
                ]
            },
            options: {
                responsive: true,
                scales: {
                    y: { beginAtZero: true, position: 'left', title: { display: true, text: 'Count' } },
                    y1: { beginAtZero: true, position: 'right', title: { display: true, text: 'Revenue ($)' }, grid: { drawOnChartArea: false } }
                },
                plugins: {
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                let value = context.raw || 0;
                                return context.dataset.label === 'Revenue ($)' ? `$${value.toFixed(2)}` : value;
                            }
                        }
                    }
                }
            }
        });

        function Toggle() {
            var passwords = document.getElementsByClassName('password');
            var showpassword = document.getElementById('showpassword');
            for (var i = 0; i < passwords.length; i++) {
                passwords[i].type = showpassword.checked ? "text" : "password";
            }
        }

        function ToggleAddAdmin() {
            var passwords = document.getElementsByClassName('password');
            var showpassword = document.getElementById('showpassword-add');
            for (var i = 0; i < passwords.length; i++) {
                passwords[i].type = showpassword.checked ? "text" : "password";
            }
        }

        // Scroll Animation
        function handleScrollAnimations() {
            const elements = document.querySelectorAll('.animate-on-scroll');
            elements.forEach(el => {
                const rect = el.getBoundingClientRect();
                if (rect.top < window.innerHeight && rect.bottom > 0) {
                    el.classList.add('visible');
                }
            });
        }

        window.addEventListener('scroll', handleScrollAnimations);
        window.addEventListener('load', handleScrollAnimations);
    </script>
</body>
</html>
<?php $conn->close(); ?>