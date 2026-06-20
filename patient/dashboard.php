<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'patient') {
    header("Location: ../login.php");
    exit();
}

// Get patient record linked to this user
$user_id = $_SESSION['user_id'];
$patient_result = mysqli_query($conn, "SELECT * FROM patients WHERE user_id = '$user_id'");
$patient = mysqli_fetch_assoc($patient_result);
$patient_id = $patient['patient_id'];

// Get patient's prescriptions and order status
$orders = mysqli_query($conn, "
    SELECT d.device_name, d.device_type, pr.date_prescribed, pr.notes,
           o.order_status, o.fitting_status, o.last_updated
    FROM prescriptions pr
    JOIN devices d ON pr.device_id = d.device_id
    JOIN orders o ON o.prescription_id = pr.prescription_id
    WHERE pr.patient_id = '$patient_id'
    ORDER BY pr.prescription_id DESC
");

// Get patient's appointments
$appointments = mysqli_query($conn, "
    SELECT appointment_date, appointment_time, purpose, status
    FROM appointments
    WHERE patient_id = '$patient_id'
    ORDER BY appointment_date DESC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>POMS - Patient Portal</title>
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
            background-color: #198754;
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
        .info-card {
            border-radius: 12px;
            background: white;
            padding: 20px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.06);
        }
    </style>
</head>
<body>

<div class="sidebar">
    <div class="brand">
        <h4>POMS</h4>
        <p>Patient Portal</p>
    </div>
    <a href="dashboard.php" class="active"><i class="bi bi-person-circle"></i> My Dashboard</a>
    <div class="logout">
        <a href="../includes/logout.php"><i class="bi bi-box-arrow-left"></i> Logout</a>
    </div>
</div>

<div class="main-content">
    <h4 class="mb-4">Welcome, <?php echo $patient['full_name']; ?> 👋</h4>

    <!-- Patient Info -->
    <div class="info-card mb-4">
        <h6 class="fw-bold mb-3"><i class="bi bi-person"></i> My Information</h6>
        <div class="row">
            <div class="col-md-4"><small class="text-muted">Phone</small><p><?php echo $patient['phone'] ?: '—'; ?></p></div>
            <div class="col-md-4"><small class="text-muted">Email</small><p><?php echo $patient['email'] ?: '—'; ?></p></div>
            <div class="col-md-4"><small class="text-muted">Date of Birth</small><p><?php echo $patient['date_of_birth'] ?: '—'; ?></p></div>
            <div class="col-12"><small class="text-muted">Address</small><p><?php echo $patient['address'] ?: '—'; ?></p></div>
        </div>
    </div>

    <!-- Device & Order Status -->
    <div class="info-card mb-4">
        <h6 class="fw-bold mb-3"><i class="bi bi-box-seam"></i> My Devices & Order Status</h6>
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>Device</th>
                    <th>Type</th>
                    <th>Date Prescribed</th>
                    <th>Order Status</th>
                    <th>Fitting Status</th>
                    <th>Last Updated</th>
                </tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($orders) > 0): ?>
                    <?php while ($row = mysqli_fetch_assoc($orders)): ?>
                    <tr>
                        <td><?php echo $row['device_name']; ?></td>
                        <td><?php echo $row['device_type']; ?></td>
                        <td><?php echo date('M d, Y', strtotime($row['date_prescribed'])); ?></td>
                        <td>
                            <?php
                            $os = $row['order_status'];
                            $os_class = match($os) {
                                'ordered' => 'bg-secondary',
                                'in production' => 'bg-warning text-dark',
                                'ready' => 'bg-info text-dark',
                                'delivered' => 'bg-success',
                                default => 'bg-secondary'
                            };
                            ?>
                            <span class="badge <?php echo $os_class; ?>"><?php echo ucfirst($os); ?></span>
                        </td>
                        <td>
                            <?php
                            $fs = $row['fitting_status'];
                            $fs_class = match($fs) {
                                'scheduled' => 'bg-secondary',
                                'fitted' => 'bg-success',
                                'follow-up needed' => 'bg-warning text-dark',
                                default => 'bg-secondary'
                            };
                            ?>
                            <span class="badge <?php echo $fs_class; ?>"><?php echo ucfirst($fs); ?></span>
                        </td>
                        <td><?php echo date('M d, Y', strtotime($row['last_updated'])); ?></td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="6" class="text-center text-muted">No devices prescribed yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Appointments -->
    <div class="info-card">
        <h6 class="fw-bold mb-3"><i class="bi bi-calendar3"></i> My Appointments</h6>
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Time</th>
                    <th>Purpose</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($appointments) > 0): ?>
                    <?php while ($row = mysqli_fetch_assoc($appointments)): ?>
                    <tr>
                        <td><?php echo date('M d, Y', strtotime($row['appointment_date'])); ?></td>
                        <td><?php echo date('h:i A', strtotime($row['appointment_time'])); ?></td>
                        <td><?php echo $row['purpose'] ?: '—'; ?></td>
                        <td>
                            <?php
                            $st = $row['status'];
                            $st_class = match($st) {
                                'upcoming' => 'bg-primary',
                                'completed' => 'bg-success',
                                'cancelled' => 'bg-danger',
                                default => 'bg-secondary'
                            };
                            ?>
                            <span class="badge <?php echo $st_class; ?>"><?php echo ucfirst($st); ?></span>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="4" class="text-center text-muted">No appointments yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>