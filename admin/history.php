<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// Fetch delivered orders
$delivered_orders = mysqli_query($conn, "
    SELECT p.full_name, d.device_name, o.order_status, o.fitting_status, o.last_updated
    FROM orders o
    JOIN prescriptions pr ON o.prescription_id = pr.prescription_id
    JOIN patients p ON pr.patient_id = p.patient_id
    JOIN devices d ON pr.device_id = d.device_id
    WHERE o.order_status = 'delivered'
    ORDER BY o.last_updated DESC
");

// Fetch completed and cancelled appointments
$past_appointments = mysqli_query($conn, "
    SELECT p.full_name, a.appointment_date, a.appointment_time, a.purpose, a.status
    FROM appointments a
    JOIN patients p ON a.patient_id = p.patient_id
    WHERE a.status IN ('completed', 'cancelled')
    ORDER BY a.appointment_date DESC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>POMS - History</title>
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
    </style>
</head>
<body>

<div class="sidebar">
    <div class="brand">
        <h4>POMS</h4>
        <p>Admin Panel</p>
    </div>
    <a href="dashboard.php"><i class="bi bi-speedometer2"></i> Dashboard</a>
    <a href="patients.php"><i class="bi bi-people"></i> Patients</a>
    <a href="devices.php"><i class="bi bi-box-seam"></i> Devices</a>
    <a href="prescriptions.php"><i class="bi bi-clipboard2-pulse"></i> Prescriptions</a>
    <a href="orders.php"><i class="bi bi-truck"></i> Orders</a>
    <a href="appointments.php"><i class="bi bi-calendar3"></i> Appointments</a>
    <a href="history.php" class="active"><i class="bi bi-clock-history"></i> History</a>
    <div class="logout">
        <a href="../includes/logout.php"><i class="bi bi-box-arrow-left"></i> Logout</a>
    </div>
</div>

<div class="main-content">
    <h4 class="mb-4">History</h4>

    <!-- Delivered Orders -->
    <h6 class="fw-bold mb-3"><i class="bi bi-truck"></i> Delivered Orders</h6>
    <div class="card shadow-sm mb-5">
        <div class="card-body">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Patient</th>
                        <th>Device</th>
                        <th>Order Status</th>
                        <th>Fitting Status</th>
                        <th>Last Updated</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($delivered_orders) > 0): ?>
                        <?php $i = 1; while ($row = mysqli_fetch_assoc($delivered_orders)): ?>
                        <tr>
                            <td><?php echo $i++; ?></td>
                            <td><?php echo $row['full_name']; ?></td>
                            <td><?php echo $row['device_name']; ?></td>
                            <td><span class="badge bg-success"><?php echo ucfirst($row['order_status']); ?></span></td>
                            <td><span class="badge bg-success"><?php echo ucfirst($row['fitting_status']); ?></span></td>
                            <td><?php echo date('M d, Y', strtotime($row['last_updated'])); ?></td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="6" class="text-center text-muted">No delivered orders yet.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Past Appointments -->
    <h6 class="fw-bold mb-3"><i class="bi bi-calendar3"></i> Past Appointments</h6>
    <div class="card shadow-sm">
        <div class="card-body">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Patient</th>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Purpose</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($past_appointments) > 0): ?>
                        <?php $i = 1; while ($row = mysqli_fetch_assoc($past_appointments)): ?>
                        <tr>
                            <td><?php echo $i++; ?></td>
                            <td><?php echo $row['full_name']; ?></td>
                            <td><?php echo date('M d, Y', strtotime($row['appointment_date'])); ?></td>
                            <td><?php echo date('h:i A', strtotime($row['appointment_time'])); ?></td>
                            <td><?php echo $row['purpose'] ?: '—'; ?></td>
                            <td>
                                <?php
                                $st = $row['status'];
                                $st_class = $st == 'completed' ? 'bg-success' : 'bg-danger';
                                ?>
                                <span class="badge <?php echo $st_class; ?>"><?php echo ucfirst($st); ?></span>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="6" class="text-center text-muted">No past appointments yet.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>