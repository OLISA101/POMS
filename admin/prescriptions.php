<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// Delete prescription
if (isset($_GET['delete'])) {
    $prescription_id = trim($_GET['delete']);
    
    // Get device_id to restore quantity
    $pr = mysqli_fetch_assoc(mysqli_query($conn, "SELECT device_id FROM prescriptions WHERE prescription_id='$prescription_id'"));
    $device_id = $pr['device_id'];

    // Delete linked order first
    mysqli_query($conn, "DELETE FROM orders WHERE prescription_id='$prescription_id'");
    
    // Delete prescription
    mysqli_query($conn, "DELETE FROM prescriptions WHERE prescription_id='$prescription_id'");
    
    // Restore device quantity
    mysqli_query($conn, "UPDATE devices SET quantity = quantity + 1 WHERE device_id='$device_id'");
    
    $success = "Prescription deleted and inventory restored.";
}

// Add new prescription
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $patient_id = trim($_POST['patient_id']);
    $device_id = trim($_POST['device_id']);
    $notes = trim($_POST['notes']);
    $date_prescribed = trim($_POST['date_prescribed']);

    // Add prescription
    $insert = "INSERT INTO prescriptions (patient_id, device_id, notes, date_prescribed) 
                VALUES ('$patient_id', '$device_id', '$notes', '$date_prescribed')";
    mysqli_query($conn, $insert);
    $prescription_id = mysqli_insert_id($conn);

    // Automatically create an order for this prescription
    $insert_order = "INSERT INTO orders (prescription_id) VALUES ('$prescription_id')";
    mysqli_query($conn, $insert_order);

    // Reduce device quantity by 1
    mysqli_query($conn, "UPDATE devices SET quantity = quantity - 1 WHERE device_id = '$device_id' AND quantity > 0");

    $success = "Prescription added successfully.";
}

// Fetch patients for dropdown
$patients = mysqli_query($conn, "SELECT patient_id, full_name FROM patients ORDER BY full_name");

// Fetch devices for dropdown
$devices = mysqli_query($conn, "SELECT device_id, device_name FROM devices WHERE quantity > 0 ORDER BY device_name");

// Fetch all prescriptions with patient and device names
$prescriptions = mysqli_query($conn, "
    SELECT pr.prescription_id, p.full_name, d.device_name, pr.notes, pr.date_prescribed
    FROM prescriptions pr
    JOIN patients p ON pr.patient_id = p.patient_id
    JOIN devices d ON pr.device_id = d.device_id
    ORDER BY pr.prescription_id DESC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>POMS - Prescriptions</title>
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
    <a href="prescriptions.php" class="active"><i class="bi bi-clipboard2-pulse"></i> Prescriptions</a>
    <a href="orders.php"><i class="bi bi-truck"></i> Orders</a>
    <a href="appointments.php"><i class="bi bi-calendar3"></i> Appointments</a>
    <a href="history.php"><i class="bi bi-clock-history"></i> History</a>
    <div class="logout">
        <a href="../includes/logout.php"><i class="bi bi-box-arrow-left"></i> Logout</a>
    </div>
</div>

<div class="main-content">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4>Prescriptions</h4>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addPrescriptionModal">
            <i class="bi bi-plus-circle"></i> Add Prescription
        </button>
    </div>

    <?php if (!empty($success)): ?>
    <div class="alert alert-success"><?php echo $success; ?></div>
<?php endif; ?>
<?php if (!empty($error)): ?>
    <div class="alert alert-danger"><?php echo $error; ?></div>
<?php endif; ?>

    <div class="card shadow-sm">
        <div class="card-body">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Patient</th>
                        <th>Device Prescribed</th>
                        <th>Notes</th>
                        <th>Date Prescribed</th>
<th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($prescriptions) > 0): ?>
                        <?php $i = 1; while ($row = mysqli_fetch_assoc($prescriptions)): ?>
                        <tr>
                            <td><?php echo $i++; ?></td>
                            <td><?php echo $row['full_name']; ?></td>
                            <td><?php echo $row['device_name']; ?></td>
                            <td><?php echo $row['notes'] ?: '—'; ?></td>
                            <td><?php echo date('M d, Y', strtotime($row['date_prescribed'])); ?></td>
<td>
    <a href="?delete=<?php echo $row['prescription_id']; ?>"
        class="btn btn-sm btn-outline-danger"
        onclick="return confirm('Delete this prescription? The linked order will also be deleted and inventory restored.')">
        <i class="bi bi-trash"></i>
    </a>
</td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="text-center text-muted">No prescriptions yet.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Prescription Modal -->
<div class="modal fade" id="addPrescriptionModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add New Prescription</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Patient</label>
                    <select name="patient_id" class="form-select" required>
                        <option value="">-- Select Patient --</option>
                        <?php while ($p = mysqli_fetch_assoc($patients)): ?>
                            <option value="<?php echo $p['patient_id']; ?>"><?php echo $p['full_name']; ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Device</label>
                    <select name="device_id" class="form-select" required>
                        <option value="">-- Select Device --</option>
                        <?php while ($d = mysqli_fetch_assoc($devices)): ?>
                            <option value="<?php echo $d['device_id']; ?>"><?php echo $d['device_name']; ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Date Prescribed</label>
                    <input type="date" name="date_prescribed" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Notes</label>
                    <textarea name="notes" class="form-control" rows="3" placeholder="Any additional notes..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Add Prescription</button>
            </div>
            </form>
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