<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// Add new device
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add'])) {
    $device_name = trim($_POST['device_name']);
    $device_type = trim($_POST['device_type']);
    $quantity = trim($_POST['quantity']);

    mysqli_query($conn, "INSERT INTO devices (device_name, device_type, quantity) VALUES ('$device_name', '$device_type', '$quantity')");
    $success = "Device added successfully.";
}

// Edit device
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edit'])) {
    $device_id = trim($_POST['device_id']);
    $device_name = trim($_POST['device_name']);
    $device_type = trim($_POST['device_type']);
    $quantity = trim($_POST['quantity']);

    mysqli_query($conn, "UPDATE devices SET device_name='$device_name', device_type='$device_type', quantity='$quantity' WHERE device_id='$device_id'");
    $success = "Device updated successfully.";
}

// Delete device
// Delete device
if (isset($_GET['delete'])) {
    $device_id = trim($_GET['delete']);
    $check = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM prescriptions WHERE device_id='$device_id'"));
    if ($check[0] > 0) {
        $error = "Cannot delete this device because it is linked to one or more prescriptions.";
    } else {
        mysqli_query($conn, "DELETE FROM devices WHERE device_id='$device_id'");
        $success = "Device deleted successfully.";
    }
}

// Fetch all devices
$devices = mysqli_query($conn, "SELECT * FROM devices ORDER BY created_at DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>POMS - Devices</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { display: flex; min-height: 100vh; background-color: #f0f4f8; }
        .sidebar { width: 250px; background-color: #0d6efd; color: white; display: flex; flex-direction: column; padding: 20px 0; position: fixed; height: 100vh; }
        .sidebar .brand { text-align: center; padding: 10px 20px 30px; border-bottom: 1px solid rgba(255,255,255,0.2); }
        .sidebar .brand h4 { font-weight: 700; letter-spacing: 1px; margin: 0; }
        .sidebar .brand p { font-size: 11px; opacity: 0.8; margin: 4px 0 0; }
        .sidebar a { color: rgba(255,255,255,0.85); text-decoration: none; padding: 12px 24px; display: flex; align-items: center; gap: 10px; font-size: 14px; transition: background 0.2s; }
        .sidebar a:hover, .sidebar a.active { background-color: rgba(255,255,255,0.15); color: white; }
        .sidebar .logout { margin-top: auto; border-top: 1px solid rgba(255,255,255,0.2); padding-top: 10px; }
        .main-content { margin-left: 250px; padding: 30px; width: 100%; }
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
    <a href="devices.php" class="active"><i class="bi bi-box-seam"></i> Devices</a>
    <a href="prescriptions.php"><i class="bi bi-clipboard2-pulse"></i> Prescriptions</a>
    <a href="orders.php"><i class="bi bi-truck"></i> Orders</a>
    <a href="appointments.php"><i class="bi bi-calendar3"></i> Appointments</a>
    <a href="history.php"><i class="bi bi-clock-history"></i> History</a>
    <div class="logout">
        <a href="../includes/logout.php"><i class="bi bi-box-arrow-left"></i> Logout</a>
    </div>
</div>

<div class="main-content">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4>Devices & Inventory</h4>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addDeviceModal">
            <i class="bi bi-plus-circle"></i> Add Device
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
            <div class="mb-3">
                <input type="text" id="deviceSearch" class="form-control" placeholder="Search devices by name or type...">
            </div>
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Device Name</th>
                        <th>Type</th>
                        <th>Quantity in Stock</th>
                        <th>Date Added</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($devices) > 0): ?>
                        <?php $i = 1; while ($row = mysqli_fetch_assoc($devices)): ?>
                        <tr>
                            <td><?php echo $i++; ?></td>
                            <td><?php echo $row['device_name']; ?></td>
                            <td><?php echo $row['device_type']; ?></td>
                            <td>
                                <span class="badge <?php echo $row['quantity'] > 0 ? 'bg-success' : 'bg-danger'; ?>">
                                    <?php echo $row['quantity']; ?> in stock
                                </span>
                            </td>
                            <td><?php echo date('M d, Y', strtotime($row['created_at'])); ?></td>
                            <td>
                                <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal"
                                    data-bs-target="#editModal<?php echo $row['device_id']; ?>">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <a href="?delete=<?php echo $row['device_id']; ?>"
                                    class="btn btn-sm btn-outline-danger"
                                    onclick="return confirm('Are you sure you want to delete this device?')">
                                    <i class="bi bi-trash"></i>
                                </a>
                            </td>
                        </tr>

                        <!-- Edit Modal -->
                        <div class="modal fade" id="editModal<?php echo $row['device_id']; ?>" tabindex="-1">
                            <div class="modal-dialog">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title">Edit Device</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <form method="POST">
                                    <input type="hidden" name="edit" value="1">
                                    <input type="hidden" name="device_id" value="<?php echo $row['device_id']; ?>">
                                    <div class="modal-body">
                                        <div class="mb-3">
                                            <label class="form-label fw-semibold">Device Name</label>
                                            <input type="text" name="device_name" class="form-control" value="<?php echo $row['device_name']; ?>" required>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label fw-semibold">Device Type</label>
                                            <input type="text" name="device_type" class="form-control" value="<?php echo $row['device_type']; ?>">
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label fw-semibold">Quantity in Stock</label>
                                            <input type="number" name="quantity" class="form-control" value="<?php echo $row['quantity']; ?>" min="0" required>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                        <button type="submit" class="btn btn-primary" onclick="return confirm('Save changes to this device?')">Save Changes</button>
                                    </div>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted">No devices added yet.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Device Modal -->
<div class="modal fade" id="addDeviceModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add New Device</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
            <input type="hidden" name="add" value="1">
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Device Name</label>
                    <input type="text" name="device_name" class="form-control" placeholder="e.g. Below-Knee Prosthetic" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Device Type</label>
                    <input type="text" name="device_type" class="form-control" placeholder="e.g. Prosthetic / Orthotic">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Quantity in Stock</label>
                    <input type="number" name="quantity" class="form-control" min="0" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Add Device</button>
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

    const searchInput = document.getElementById('deviceSearch');
    searchInput.addEventListener('keyup', function() {
        const filter = this.value.toLowerCase();
        const rows = document.querySelectorAll('tbody tr');
        rows.forEach(row => {
            const text = row.textContent.toLowerCase();
            row.style.display = text.includes(filter) ? '' : 'none';
        });
    });
</script>
</body>
</html>