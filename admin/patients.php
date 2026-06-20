<?php
session_start();
require_once '../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// Register new patient
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add'])) {
    $full_name = trim($_POST['full_name']);
    $phone = trim($_POST['phone']);
    $email = trim($_POST['email']);
    $address = trim($_POST['address']);
    $dob = trim($_POST['date_of_birth']);
    $username = trim($_POST['username']);
    $password = password_hash(trim($_POST['password']), PASSWORD_DEFAULT);

    $insert_user = "INSERT INTO users (username, password, role) VALUES ('$username', '$password', 'patient')";
    mysqli_query($conn, $insert_user);
    $user_id = mysqli_insert_id($conn);

    $insert_patient = "INSERT INTO patients (user_id, full_name, phone, email, address, date_of_birth) 
                       VALUES ('$user_id', '$full_name', '$phone', '$email', '$address', '$dob')";
    mysqli_query($conn, $insert_patient);

    $success = "Patient registered successfully.";
}

// Edit patient
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edit'])) {
    $patient_id = trim($_POST['patient_id']);
    $full_name = trim($_POST['full_name']);
    $phone = trim($_POST['phone']);
    $email = trim($_POST['email']);
    $address = trim($_POST['address']);
    $dob = trim($_POST['date_of_birth']);

    mysqli_query($conn, "UPDATE patients SET full_name='$full_name', phone='$phone', email='$email', address='$address', date_of_birth='$dob' WHERE patient_id='$patient_id'");

    $success = "Patient updated successfully.";
}

// Delete patient
if (isset($_GET['delete'])) {
    $patient_id = trim($_GET['delete']);
    $user_result = mysqli_fetch_assoc(mysqli_query($conn, "SELECT user_id FROM patients WHERE patient_id='$patient_id'"));
    $user_id = $user_result['user_id'];

    mysqli_query($conn, "DELETE FROM patients WHERE patient_id='$patient_id'");
    mysqli_query($conn, "DELETE FROM users WHERE user_id='$user_id'");

    $success = "Patient deleted successfully.";
}

// Fetch all patients
$patients = mysqli_query($conn, "SELECT * FROM patients ORDER BY created_at DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>POMS - Patients</title>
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
    <a href="patients.php" class="active"><i class="bi bi-people"></i> Patients</a>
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
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4>Patients</h4>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#registerModal">
            <i class="bi bi-person-plus"></i> Register Patient
        </button>
    </div>

    <?php if (!empty($success)): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>

    <div class="card shadow-sm">
        <div class="card-body">
            <div class="mb-3">
                <input type="text" id="patientSearch" class="form-control" placeholder="Search patients by name, phone or email...">
            </div>
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Full Name</th>
                        <th>Phone</th>
                        <th>Email</th>
                        <th>Date of Birth</th>
                        <th>Registered</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($patients) > 0): ?>
                        <?php $i = 1; while ($row = mysqli_fetch_assoc($patients)): ?>
                        <tr>
                            <td><?php echo $i++; ?></td>
                            <td><?php echo $row['full_name']; ?></td>
                            <td><?php echo $row['phone']; ?></td>
                            <td><?php echo $row['email']; ?></td>
                            <td><?php echo $row['date_of_birth']; ?></td>
                            <td><?php echo date('M d, Y', strtotime($row['created_at'])); ?></td>
                            <td>
                                <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal"
                                    data-bs-target="#editModal<?php echo $row['patient_id']; ?>">
                                    <i class="bi bi-pencil"></i>
                                </button>
                                <a href="?delete=<?php echo $row['patient_id']; ?>" 
                                    class="btn btn-sm btn-outline-danger"
                                    onclick="return confirm('Are you sure you want to delete this patient? This cannot be undone.')">
                                    <i class="bi bi-trash"></i>
                                </a>
                            </td>
                        </tr>

                        <!-- Edit Modal -->
                        <div class="modal fade" id="editModal<?php echo $row['patient_id']; ?>" tabindex="-1">
                            <div class="modal-dialog modal-lg">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title">Edit Patient</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <form method="POST">
                                    <input type="hidden" name="edit" value="1">
                                    <input type="hidden" name="patient_id" value="<?php echo $row['patient_id']; ?>">
                                    <div class="modal-body">
                                        <div class="row g-3">
                                            <div class="col-md-6">
                                                <label class="form-label fw-semibold">Full Name</label>
                                                <input type="text" name="full_name" class="form-control" value="<?php echo $row['full_name']; ?>" required>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fw-semibold">Phone</label>
                                                <input type="text" name="phone" class="form-control" value="<?php echo $row['phone']; ?>">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fw-semibold">Email</label>
                                                <input type="email" name="email" class="form-control" value="<?php echo $row['email']; ?>">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label fw-semibold">Date of Birth</label>
                                                <input type="date" name="date_of_birth" class="form-control" value="<?php echo $row['date_of_birth']; ?>">
                                            </div>
                                            <div class="col-12">
                                                <label class="form-label fw-semibold">Address</label>
                                                <textarea name="address" class="form-control" rows="2"><?php echo $row['address']; ?></textarea>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                        <button type="submit" class="btn btn-primary" onclick="return confirm('Save changes to this patient?')">Save Changes</button>
                                    </div>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted">No patients registered yet.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Register Patient Modal -->
<div class="modal fade" id="registerModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Register New Patient</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
            <input type="hidden" name="add" value="1">
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Full Name</label>
                        <input type="text" name="full_name" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Phone</label>
                        <input type="text" name="phone" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Email</label>
                        <input type="email" name="email" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Date of Birth</label>
                        <input type="date" name="date_of_birth" class="form-control">
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold">Address</label>
                        <textarea name="address" class="form-control" rows="2"></textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Username</label>
                        <input type="text" name="username" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Password</label>
                        <input type="password" name="password" class="form-control" required>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Register Patient</button>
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

    const searchInput = document.getElementById('patientSearch');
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