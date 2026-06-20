<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// Update order/fitting status
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $order_id = trim($_POST['order_id']);
    $order_status = trim($_POST['order_status']);
    $fitting_status = trim($_POST['fitting_status']);

    $update = "UPDATE orders SET order_status = '$order_status', fitting_status = '$fitting_status' WHERE order_id = '$order_id'";
    mysqli_query($conn, $update);

    $success = "Order updated successfully.";
}

// Fetch all orders with patient and device info
$orders = mysqli_query($conn, "
    SELECT o.order_id, p.full_name, d.device_name, o.order_status, o.fitting_status, o.last_updated
    FROM orders o
    JOIN prescriptions pr ON o.prescription_id = pr.prescription_id
    JOIN patients p ON pr.patient_id = p.patient_id
    JOIN devices d ON pr.device_id = d.device_id
    ORDER BY o.order_id DESC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>POMS - Orders</title>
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
    <a href="orders.php" class="active"><i class="bi bi-truck"></i> Orders</a>
    <a href="appointments.php"><i class="bi bi-calendar3"></i> Appointments</a>
    <a href="history.php"><i class="bi bi-clock-history"></i> History</a>
    <div class="logout">
        <a href="../includes/logout.php"><i class="bi bi-box-arrow-left"></i> Logout</a>
    </div>
</div>

<div class="main-content">
    <h4 class="mb-4">Orders & Fitting Status</h4>

    <?php if (!empty($success)): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>

    <div class="card shadow-sm">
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
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($orders) > 0): ?>
                        <?php $i = 1; while ($row = mysqli_fetch_assoc($orders)): ?>
                        <tr>
                            <?php
$row_class = '';
if ($row['order_status'] == 'delivered' && $row['fitting_status'] == 'fitted') {
    $row_class = 'table-success';
} elseif ($row['order_status'] == 'in production') {
    $row_class = 'table-warning';
} elseif ($row['order_status'] == 'ready') {
    $row_class = 'table-info';
} elseif ($row['fitting_status'] == 'follow-up needed') {
    $row_class = 'table-danger';
}
?>
<tr class="<?php echo $row_class; ?>">
    <td><?php echo $i++; ?></td>
                            <td><?php echo $row['full_name']; ?></td>
                            <td><?php echo $row['device_name']; ?></td>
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
                            <td>
                                <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" 
                                    data-bs-target="#updateModal<?php echo $row['order_id']; ?>">
                                    <i class="bi bi-pencil"></i> Update
                                </button>
                            </td>
                        </tr>

                        <!-- Update Modal for each order -->
                        <div class="modal fade" id="updateModal<?php echo $row['order_id']; ?>" tabindex="-1">
                            <div class="modal-dialog">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title">Update Order — <?php echo $row['full_name']; ?></h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <form method="POST">
                                    <div class="modal-body">
                                        <input type="hidden" name="order_id" value="<?php echo $row['order_id']; ?>">
                                        <div class="mb-3">
                                            <label class="form-label fw-semibold">Order Status</label>
                                            <select name="order_status" class="form-select">
                                                <option value="ordered" <?php echo $row['order_status'] == 'ordered' ? 'selected' : ''; ?>>Ordered</option>
                                                <option value="in production" <?php echo $row['order_status'] == 'in production' ? 'selected' : ''; ?>>In Production</option>
                                                <option value="ready" <?php echo $row['order_status'] == 'ready' ? 'selected' : ''; ?>>Ready</option>
                                                <option value="delivered" <?php echo $row['order_status'] == 'delivered' ? 'selected' : ''; ?>>Delivered</option>
                                            </select>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label fw-semibold">Fitting Status</label>
                                            <select name="fitting_status" class="form-select">
                                                <option value="scheduled" <?php echo $row['fitting_status'] == 'scheduled' ? 'selected' : ''; ?>>Scheduled</option>
                                                <option value="fitted" <?php echo $row['fitting_status'] == 'fitted' ? 'selected' : ''; ?>>Fitted</option>
                                                <option value="follow-up needed" <?php echo $row['fitting_status'] == 'follow-up needed' ? 'selected' : ''; ?>>Follow-up Needed</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                        <button type="submit" class="btn btn-primary" onclick="return confirm('Are you sure you want to update this appointment?')">Update</button>
                                    </div>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted">No orders yet.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    setTimeout(function() {
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(function(alert) {
            alert.style.transition = 'opacity 0.5s ease';
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 500);
        });
    }, 3000);
</script>
</body>
</html>