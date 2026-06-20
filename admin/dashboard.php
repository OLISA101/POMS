<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>POMS - Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">

    <style>
        body {
            display: flex;
            min-height: 100vh;
            background-color: #f0f4f8;
        }
        .sidebar {
            width: 250px;
            background-color: #0d6efd;
            color: white;
            display: flex;
            flex-direction: column;
            padding: 20px 0;
            position: fixed;
            height: 100vh;
        }
        .sidebar .brand {
            text-align: center;
            padding: 10px 20px 30px;
            border-bottom: 1px solid rgba(255,255,255,0.2);
        }
        .sidebar .brand h4 {
            font-weight: 700;
            letter-spacing: 1px;
            margin: 0;
        }
        .sidebar .brand p {
            font-size: 11px;
            opacity: 0.8;
            margin: 4px 0 0;
        }
        .sidebar a {
            color: rgba(255,255,255,0.85);
            text-decoration: none;
            padding: 12px 24px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 14px;
            transition: background 0.2s;
        }
        .sidebar a:hover, .sidebar a.active {
            background-color: rgba(255,255,255,0.15);
            color: white;
        }
        .sidebar .logout {
            margin-top: auto;
            border-top: 1px solid rgba(255,255,255,0.2);
            padding-top: 10px;
        }
        .main-content {
            margin-left: 250px;
            padding: 30px;
            width: 100%;
        }
        .stat-card {
            border-radius: 12px;
            padding: 20px;
            color: white;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        .stat-card h3 {
            font-size: 36px;
            font-weight: 700;
            margin: 0;
        }
        .stat-card p {
            margin: 4px 0 0;
            opacity: 0.85;
            font-size: 14px;
        }
    </style>
</head>
<body>

<div class="sidebar">
    <div class="brand">
        <h4>POMS</h4>
        <p>Admin Panel</p>
    </div>
    <a href="dashboard.php" class="active"><i class="bi bi-speedometer2"></i> Dashboard</a>
    <a href="patients.php"><i class="bi bi-people"></i> Patients</a>
    <a href="devices.php"><i class="bi bi-box-seam"></i> Devices</a>
    <a href="prescriptions.php"><i class="bi bi-clipboard2-pulse"></i> Prescriptions</a>
    <a href="orders.php"><i class="bi bi-truck"></i> Orders</a>
    <a href="appointments.php"><i class="bi bi-calendar3"></i> Appointments</a>
    <a href="history.php"><i class="bi bi-clock-history"></i> History</a>
    <div class="logout">
        <a href="../includes/logout.php"><i class="bi bi-box-arrow-left"></i> Logout</a>
    </div>
</div>

<div class="main-content">
    <h4 class="mb-4">Welcome back, <?php echo $_SESSION['username']; ?> 👋</h4>

    <?php
    $total_patients = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM patients"))[0];
    $total_devices = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM devices"))[0];
    $total_orders = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM orders"))[0];
    $total_appointments = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM appointments"))[0];

    // Orders chart data
$order_statuses = ['ordered', 'in production', 'ready', 'delivered'];
$order_counts = [];
foreach ($order_statuses as $status) {
    $result = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM orders WHERE order_status = '$status'"));
    $order_counts[] = $result[0];
}

// Appointments chart data
$appt_statuses = ['upcoming', 'completed', 'cancelled'];
$appt_counts = [];
foreach ($appt_statuses as $status) {
    $result = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM appointments WHERE status = '$status'"));
    $appt_counts[] = $result[0];
}

// Devices chart data
$devices_result = mysqli_query($conn, "SELECT device_name, quantity FROM devices ORDER BY device_name");
$device_names = [];
$device_quantities = [];
while ($row = mysqli_fetch_assoc($devices_result)) {
    $device_names[] = $row['device_name'];
    $device_quantities[] = $row['quantity'];
}

// Monthly patient growth (last 6 months)
$monthly_labels = [];
$monthly_counts = [];
for ($i = 5; $i >= 0; $i--) {
    $month = date('Y-m', strtotime("-$i months"));
    $label = date('M Y', strtotime("-$i months"));
    $monthly_labels[] = $label;
    $result = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM patients WHERE DATE_FORMAT(created_at, '%Y-%m') = '$month'"));
    $monthly_counts[] = $result[0];
}
    ?>

    <div class="row g-4">
        <div class="col-md-3">
            <div class="stat-card" style="background-color: #0d6efd;">
                <h3><?php echo $total_patients; ?></h3>
                <p><i class="bi bi-people"></i> Total Patients</p>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card" style="background-color: #198754;">
                <h3><?php echo $total_devices; ?></h3>
                <p><i class="bi bi-box-seam"></i> Devices in Stock</p>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card" style="background-color: #fd7e14;">
                <h3><?php echo $total_orders; ?></h3>
                <p><i class="bi bi-truck"></i> Total Orders</p>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card" style="background-color: #6f42c1;">
                <h3><?php echo $total_appointments; ?></h3>
                <p><i class="bi bi-calendar3"></i> Appointments</p>
            </div>
        </div>
    </div>
    <!-- Chart Section -->
    <div class="card shadow-sm mt-5">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h6 class="fw-bold mb-0"><i class="bi bi-bar-chart"></i> Analytics</h6>
                <select id="chartSelector" class="form-select w-auto">
                    <option value="orders">Order Status Breakdown</option>
                    <option value="appointments">Appointments Overview</option>
                    <option value="devices">Device Stock Levels</option>
                    <option value="monthly">Monthly Patient Growth</option>
                </select>
            </div>
            <canvas id="mainChart" height="70"></canvas>
        </div>
    </div>
</div>



   <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    setTimeout(function() {
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(function(alert) {
            alert.style.transition = 'opacity 0.5s ease';
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 500);
        });
    }, 3000);

    // Chart data from PHP
    const orderData = {
        labels: ['Ordered', 'In Production', 'Ready', 'Delivered'],
        datasets: [{
            data: <?php echo json_encode($order_counts); ?>,
            backgroundColor: ['#6c757d', '#ffc107', '#0dcaf0', '#198754'],
        }]
    };

    const apptData = {
        labels: ['Upcoming', 'Completed', 'Cancelled'],
        datasets: [{
            label: 'Appointments',
            data: <?php echo json_encode($appt_counts); ?>,
            backgroundColor: ['#0d6efd', '#198754', '#dc3545'],
        }]
    };

    const deviceData = {
        labels: <?php echo json_encode($device_names); ?>,
        datasets: [{
            label: 'Quantity in Stock',
            data: <?php echo json_encode($device_quantities); ?>,
            backgroundColor: '#0d6efd',
        }]
    };

    const monthlyData = {
        labels: <?php echo json_encode($monthly_labels); ?>,
        datasets: [{
            label: 'New Patients',
            data: <?php echo json_encode($monthly_counts); ?>,
            borderColor: '#0d6efd',
            backgroundColor: 'rgba(13, 110, 253, 0.1)',
            fill: true,
            tension: 0.4
        }]
    };

    const ctx = document.getElementById('mainChart').getContext('2d');
    let mainChart = new Chart(ctx, {
        type: 'doughnut',
        data: orderData,
        options: { responsive: true, maintainAspectRatio: true, aspectRatio: 4, plugins: { legend: { position: 'bottom' } } }
    });

    document.getElementById('chartSelector').addEventListener('change', function() {
        mainChart.destroy();
        const val = this.value;

        if (val === 'orders') {
            mainChart = new Chart(ctx, {
                type: 'doughnut',
                data: orderData,
                options: { responsive: true, maintainAspectRatio: true, aspectRatio: 4, plugins: { legend: { position: 'bottom' } } }
            });
        } else if (val === 'appointments') {
            mainChart = new Chart(ctx, {
                type: 'bar',
                data: apptData,
                options: { responsive: true, plugins: { legend: { display: false } } }
            });
        } else if (val === 'devices') {
            mainChart = new Chart(ctx, {
                type: 'bar',
                data: deviceData,
                options: { responsive: true, plugins: { legend: { display: false } } }
            });
        } else if (val === 'monthly') {
            mainChart = new Chart(ctx, {
                type: 'line',
                data: monthlyData,
                options: { responsive: true, plugins: { legend: { display: false } } }
            });
        }
    });
</script>
</body>
</html>