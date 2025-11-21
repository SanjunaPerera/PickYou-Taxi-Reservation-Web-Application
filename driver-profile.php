<?php
include 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'driver') {
    header("Location: login.php");
    exit();
}

$driver_id = $_SESSION['user_id'];

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])) {
    $first_name = $_POST['first_name'];
    $last_name = $_POST['last_name'];
    $phone = $_POST['phone'];
    $email = $_POST['email'];
    $license_number = $_POST['license_number'];
    $vehicle_type = $_POST['vehicle_type'];
    $vehicle_plate = $_POST['vehicle_plate'];
    
    $conn = getDBConnection();
    $stmt = $conn->prepare("UPDATE drivers SET first_name = ?, last_name = ?, phone = ?, email = ?, license_number = ?, vehicle_type = ?, vehicle_plate = ? WHERE id = ?");
    $stmt->bind_param("sssssssi", $first_name, $last_name, $phone, $email, $license_number, $vehicle_type, $vehicle_plate, $driver_id);
    
    if ($stmt->execute()) {
        $success = "Profile updated successfully!";
        $_SESSION['user_name'] = $first_name . ' ' . $last_name;
    } else {
        $error = "Failed to update profile. Please try again.";
    }
    
    $stmt->close();
    $conn->close();
}

// Get driver data
$conn = getDBConnection();
$stmt = $conn->prepare("SELECT first_name, last_name, email, phone, license_number, vehicle_type, vehicle_plate, created_at FROM drivers WHERE id = ?");
$stmt->bind_param("i", $driver_id);
$stmt->execute();
$result = $stmt->get_result();
$driver = $result->fetch_assoc();
$stmt->close();
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Driver Profile - PickYou</title>
    <link rel="icon" href="https://www.codewithfaraz.com/tools/placeholder?size=32x32&bgColor=005a9c&textColor=f8f9fa&text=PY" type="image/png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&family=Inter:wght@300;400;500&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" />
    <link rel="stylesheet" href="css/dashboard.css">
</head>
<body>
    <div class="dashboard-container">
        <!-- Sidebar -->
        <div class="dashboard-sidebar">
            <div class="sidebar-header text-center p-3">
                <h5><i class="fas fa-car"></i> PickYou</h5>
                <p class="text-muted small">Driver Dashboard</p>
            </div>
            <ul class="nav flex-column">
                <li class="nav-item">
                    <a class="nav-link" href="driver-dashboard.php">
                        <i class="fas fa-home"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link active" href="driver-profile.php">
                        <i class="fas fa-user"></i>
                        <span>Profile</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="logout.php">
                        <i class="fas fa-sign-out-alt"></i>
                        <span>Logout</span>
                    </a>
                </li>
            </ul>
        </div>

        <!-- Main Content -->
        <div class="dashboard-content">
            <div class="dashboard-header">
                <h4>My Profile</h4>
                <div class="user-info">
                    <span class="me-3"><i class="fas fa-bell"></i></span>
                    <a href="driver-profile.php" style="text-decoration: none;">
                        <img src="https://randomuser.me/api/portraits/men/46.jpg" alt="Driver" class="rounded-circle" width="40" height="40">
                    </a>
                </div>
            </div>

            <div class="dashboard-card">
                <h5>Driver Information</h5>
                <?php if (isset($success)): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <form method="POST">
                    <input type="hidden" name="update_profile" value="1">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="first_name" class="form-label">First Name</label>
                                <input type="text" class="form-control" id="first_name" name="first_name" value="<?php echo htmlspecialchars($driver['first_name']); ?>" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="last_name" class="form-label">Last Name</label>
                                <input type="text" class="form-control" id="last_name" name="last_name" value="<?php echo htmlspecialchars($driver['last_name']); ?>" required>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="email" class="form-label">Email Address</label>
                                <input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($driver['email']); ?>" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="phone" class="form-label">Phone Number</label>
                                <input type="tel" class="form-control" id="phone" name="phone" value="<?php echo htmlspecialchars($driver['phone']); ?>" required>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="license_number" class="form-label">Driver's License Number</label>
                                <input type="text" class="form-control" id="license_number" name="license_number" value="<?php echo htmlspecialchars($driver['license_number']); ?>" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="vehicle_type" class="form-label">Vehicle Type</label>
                                <select class="form-control" id="vehicle_type" name="vehicle_type" required>
                                    <option value="economy" <?php echo $driver['vehicle_type'] == 'economy' ? 'selected' : ''; ?>>Economy</option>
                                    <option value="comfort" <?php echo $driver['vehicle_type'] == 'comfort' ? 'selected' : ''; ?>>Comfort</option>
                                    <option value="premium" <?php echo $driver['vehicle_type'] == 'premium' ? 'selected' : ''; ?>>Premium</option>
                                    <option value="suv" <?php echo $driver['vehicle_type'] == 'suv' ? 'selected' : ''; ?>>SUV</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="vehicle_plate" class="form-label">Vehicle License Plate</label>
                        <input type="text" class="form-control" id="vehicle_plate" name="vehicle_plate" value="<?php echo htmlspecialchars($driver['vehicle_plate']); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Member Since</label>
                        <p class="form-control-plaintext"><?php echo date('F j, Y', strtotime($driver['created_at'])); ?></p>
                    </div>
                    <button type="submit" class="btn btn-premium">Update Profile</button>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>