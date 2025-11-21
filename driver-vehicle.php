<?php
include 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'driver') {
    header("Location: login.php");
    exit();
}

$driver_id = $_SESSION['user_id'];

// Handle vehicle information update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_vehicle'])) {
    $vehicle_type = $_POST['vehicle_type'];
    $vehicle_plate = $_POST['vehicle_plate'];
    $vehicle_model = $_POST['vehicle_model'] ?? ''; // Optional field
    
    $conn = getDBConnection();
    
    // Check if vehicle_model column exists
    $check_column = $conn->query("SHOW COLUMNS FROM drivers LIKE 'vehicle_model'");
    if ($check_column->num_rows > 0) {
        // Column exists, include it in update
        $stmt = $conn->prepare("UPDATE drivers SET vehicle_type = ?, vehicle_plate = ?, vehicle_model = ? WHERE id = ?");
        $stmt->bind_param("sssi", $vehicle_type, $vehicle_plate, $vehicle_model, $driver_id);
    } else {
        // Column doesn't exist, update without vehicle_model
        $stmt = $conn->prepare("UPDATE drivers SET vehicle_type = ?, vehicle_plate = ? WHERE id = ?");
        $stmt->bind_param("ssi", $vehicle_type, $vehicle_plate, $driver_id);
    }
    
    if ($stmt->execute()) {
        $success = "Vehicle information updated successfully!";
    } else {
        $error = "Failed to update vehicle information. Please try again.";
    }
    
    $stmt->close();
    $conn->close();
}

// Get current vehicle information
$conn = getDBConnection();

// Check which columns exist
$columns_stmt = $conn->prepare("SHOW COLUMNS FROM drivers WHERE Field IN ('vehicle_type', 'vehicle_plate', 'vehicle_model')");
$columns_stmt->execute();
$columns_result = $columns_stmt->get_result();
$existing_columns = [];
while ($column = $columns_result->fetch_assoc()) {
    $existing_columns[] = $column['Field'];
}
$columns_stmt->close();

// Build query based on existing columns
$select_fields = implode(', ', $existing_columns);
$vehicle_stmt = $conn->prepare("SELECT $select_fields FROM drivers WHERE id = ?");
$vehicle_stmt->bind_param("i", $driver_id);
$vehicle_stmt->execute();
$vehicle_result = $vehicle_stmt->get_result();
$vehicle_info = $vehicle_result->fetch_assoc();
$vehicle_stmt->close();

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Vehicle - PickYou</title>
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
                    <a class="nav-link" href="driver-profile.php">
                        <i class="fas fa-user"></i>
                        <span>Profile</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link active" href="driver-vehicle.php">
                        <i class="fas fa-car"></i>
                        <span>My Vehicle</span>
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
                <h4>My Vehicle</h4>
                <div class="user-info">
                    <span class="me-3"><i class="fas fa-bell"></i></span>
                    <a href="driver-profile.php" style="text-decoration: none;">
                        <img src="https://randomuser.me/api/portraits/men/46.jpg" alt="Driver" class="rounded-circle" width="40" height="40">
                    </a>
                </div>
            </div>

            <div class="dashboard-card">
                <h5>Vehicle Information</h5>
                <?php if (isset($success)): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <form method="POST">
                    <input type="hidden" name="update_vehicle" value="1">
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="vehicle_type" class="form-label">Vehicle Type</label>
                                <select class="form-control" id="vehicle_type" name="vehicle_type" required>
                                    <option value="">Select Vehicle Type</option>
                                    <option value="economy" <?php echo ($vehicle_info['vehicle_type'] ?? '') == 'economy' ? 'selected' : ''; ?>>Economy</option>
                                    <option value="comfort" <?php echo ($vehicle_info['vehicle_type'] ?? '') == 'comfort' ? 'selected' : ''; ?>>Comfort</option>
                                    <option value="premium" <?php echo ($vehicle_info['vehicle_type'] ?? '') == 'premium' ? 'selected' : ''; ?>>Premium</option>
                                    <option value="suv" <?php echo ($vehicle_info['vehicle_type'] ?? '') == 'suv' ? 'selected' : ''; ?>>SUV</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="vehicle_plate" class="form-label">License Plate</label>
                                <input type="text" class="form-control" id="vehicle_plate" name="vehicle_plate" value="<?php echo htmlspecialchars($vehicle_info['vehicle_plate'] ?? ''); ?>" required>
                            </div>
                        </div>
                    </div>
                    
                    <?php if (in_array('vehicle_model', $existing_columns)): ?>
                    <div class="mb-3">
                        <label for="vehicle_model" class="form-label">Vehicle Model</label>
                        <input type="text" class="form-control" id="vehicle_model" name="vehicle_model" value="<?php echo htmlspecialchars($vehicle_info['vehicle_model'] ?? ''); ?>" placeholder="e.g., Toyota Camry, Honda Civic">
                    </div>
                    <?php endif; ?>
                    
                    <div class="vehicle-details mt-4">
                        <h6>Current Vehicle Details</h6>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="info-item">
                                    <strong>Vehicle Type:</strong>
                                    <span><?php echo ucfirst($vehicle_info['vehicle_type'] ?? 'Not set'); ?></span>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="info-item">
                                    <strong>License Plate:</strong>
                                    <span><?php echo $vehicle_info['vehicle_plate'] ?? 'Not set'; ?></span>
                                </div>
                            </div>
                        </div>
                        <?php if (in_array('vehicle_model', $existing_columns) && !empty($vehicle_info['vehicle_model'])): ?>
                        <div class="row mt-2">
                            <div class="col-md-12">
                                <div class="info-item">
                                    <strong>Vehicle Model:</strong>
                                    <span><?php echo $vehicle_info['vehicle_model']; ?></span>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <button type="submit" class="btn btn-premium mt-3">Update Vehicle Information</button>
                </form>
            </div>

            <!-- Vehicle Status -->
            <div class="dashboard-card mt-4">
                <h5>Vehicle Status</h5>
                <div class="row">
                    <div class="col-md-4">
                        <div class="status-card text-center p-3 border rounded">
                            <div class="status-icon text-success">
                                <i class="fas fa-check-circle fa-2x"></i>
                            </div>
                            <h6 class="mt-2">Vehicle Status</h6>
                            <p class="mb-0 text-success">Active & Verified</p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="status-card text-center p-3 border rounded">
                            <div class="status-icon text-primary">
                                <i class="fas fa-car fa-2x"></i>
                            </div>
                            <h6 class="mt-2">Ride Type</h6>
                            <p class="mb-0"><?php echo ucfirst($vehicle_info['vehicle_type'] ?? 'Not set'); ?></p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="status-card text-center p-3 border rounded">
                            <div class="status-icon text-info">
                                <i class="fas fa-calendar-check fa-2x"></i>
                            </div>
                            <h6 class="mt-2">Last Inspection</h6>
                            <p class="mb-0"><?php echo date('M j, Y'); ?></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>