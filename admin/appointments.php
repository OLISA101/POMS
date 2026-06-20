<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// Delete appointment
if (isset($_GET['delete'])) {
    $appointment_id = trim($_GET['delete']);
    mysqli_query($conn, "DELETE FROM appointments WHERE appointment_id='$appointment_id'");
    $success = "Appointment deleted successfully.";
}

// Add new appointment
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add'])) {
    $patient_id = trim($_POST['patient_id']);
    $appointment_date = trim($_POST['appointment_date']);
    $appointment_time = trim($_POST['appointment_time']);
    $purpose = trim($_POST['purpose']);

    $insert = "INSERT INTO appointments (patient_id, appointment_date, appointment_time, purpose) 
               VALUES ('$patient_id', '$appointment_date', '$appointment_time', '$purpose')";
    mysqli_query($conn, $insert);

    $success = "Appointment scheduled successfully.";
}

// Update appointment status
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update'])) {
    $appointment_id = trim($_POST['appointment_id']);
    $status = trim($_POST['status']);

    mysqli_query($conn, "UPDATE appointments SET status = '$status' WHERE appointment_id = '$appointment_id'");

    $success = "Appointment status updated.";
}

// Fetch patients for dropdown
$patients = mysqli_query($conn, "SELECT patient_id, full_name FROM patients ORDER BY full_name");

// Fetch all appointments
$appointments = mysqli_query($conn, "
    SELECT a.appointment_id, p.full_name, a.appointment_date, a.appointment_time, a.purpose, a.status
    FROM appointments a
    JOIN patients p ON a.patient_id = p.patient_id
    ORDER BY a.appointment_date DESC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>POMS - Appointments</title>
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
    <a href="appointments.php" class="active"><i class="bi bi-calendar3"></i> Appointments</a>
    <a href="history.php"><i class="bi bi-clock-history"></i> History</a>
    <div class="logout">
        <a href="../includes/logout.php"><i class="bi bi-box-arrow-left"></i> Logout</a>
    </div>
</div>

<div class="main-content">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4>Appointments</h4>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addAppointmentModal">
            <i class="bi bi-plus-circle"></i> Schedule Appointment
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
                        <th>Date</th>
                        <th>Time</th>
                        <th>Purpose</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($appointments) > 0): ?>
                        <?php $i = 1; while ($row = mysqli_fetch_assoc($appointments)): ?>
                        <tr>
                            <td><?php echo $i++; ?></td>
                            <td><?php echo $row['full_name']; ?></td>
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
                            <td>
                                <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal"
    data-bs-target="#updateModal<?php echo $row['appointment_id']; ?>">
    <i class="bi bi-pencil"></i> Update
</button>
<a href="?delete=<?php echo $row['appointment_id']; ?>"
    class="btn btn-sm btn-outline-danger"
    onclick="return confirm('Are you sure you want to delete this appointment?')">
    <i class="bi bi-trash"></i>
</a>
                            </td>
                        </tr>

                        <!-- Update Status Modal -->
                        <div class="modal fade" id="updateModal<?php echo $row['appointment_id']; ?>" tabindex="-1">
                            <div class="modal-dialog">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title">Update Appointment — <?php echo $row['full_name']; ?></h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <form method="POST">
                                    <div class="modal-body">
                                        <input type="hidden" name="appointment_id" value="<?php echo $row['appointment_id']; ?>">
                                        <input type="hidden" name="update" value="1">
                                        <div class="mb-3">
                                            <label class="form-label fw-semibold">Status</label>
                                            <select name="status" class="form-select">
                                                <option value="upcoming" <?php echo $row['status'] == 'upcoming' ? 'selected' : ''; ?>>Upcoming</option>
                                                <option value="completed" <?php echo $row['status'] == 'completed' ? 'selected' : ''; ?>>Completed</option>
                                                <option value="cancelled" <?php echo $row['status'] == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                        <button type="submit" class="btn btn-primary">Update</button>
                                    </div>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted">No appointments scheduled yet.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Schedule Appointment Modal -->
<div class="modal fade" id="addAppointmentModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Schedule New Appointment</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
            <input type="hidden" name="add" value="1">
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
                    <label class="form-label fw-semibold">Date</label>
                    <input type="date" name="appointment_date" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Time</label>
                    <input type="time" name="appointment_time" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Purpose</label>
                    <input type="text" name="purpose" class="form-control" placeholder="e.g. Initial Fitting, Follow-up">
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