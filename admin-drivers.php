<?php
include 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'admin') {
    header("Location: login.php");
    exit();
}

// Handle driver deletion
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['delete_driver'])) {
    $driver_id = $_POST['driver_id'];
    
    $conn = getDBConnection();
    
    // First delete related records
    $stmt1 = $conn->prepare("DELETE FROM ratings WHERE driver_id = ?");
    $stmt1->bind_param("i", $driver_id);
    $stmt1->execute();
    $stmt1->close();
    
    $stmt2 = $conn->prepare("DELETE FROM driver_earnings WHERE driver_id = ?");
    $stmt2->bind_param("i", $driver_id);
    $stmt2->execute();
    $stmt2->close();
    
    // Update rides to remove driver reference
    $stmt3 = $conn->prepare("UPDATE rides SET driver_id = NULL WHERE driver_id = ?");
    $stmt3->bind_param("i", $driver_id);
    $stmt3->execute();
    $stmt3->close();
    
    // Finally delete the driver
    $stmt4 = $conn->prepare("DELETE FROM drivers WHERE id = ?");
    $stmt4->bind_param("i", $driver_id);
    
    if ($stmt4->execute()) {
        $success = "Driver deleted successfully!";
    } else {
        $error = "Failed to delete driver. Please try again.";
    }
    
    $stmt4->close();
    $conn->close();
}

// Handle driver status update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_status'])) {
    $driver_id = $_POST['driver_id'];
    $status = $_POST['status'];
    
    $conn = getDBConnection();
    $stmt = $conn->prepare("UPDATE drivers SET status = ? WHERE id = ?");
    $stmt->bind_param("si", $status, $driver_id);
    
    if ($stmt->execute()) {
        $success = "Driver status updated successfully!";
    } else {
        $error = "Failed to update driver status. Please try again.";
    }
    
    $stmt->close();
    $conn->close();
}

// Get all drivers with their stats
$conn = getDBConnection();
$drivers_stmt = $conn->prepare("
    SELECT d.*, 
           COUNT(r.id) as total_rides,
           AVG(rt.rating) as avg_rating,
           SUM(CASE WHEN r.status = 'completed' THEN r.fare ELSE 0 END) as total_earnings
    FROM drivers d 
    LEFT JOIN rides r ON d.id = r.driver_id 
    LEFT JOIN ratings rt ON d.id = rt.driver_id 
    GROUP BY d.id 
    ORDER BY d.created_at DESC
");
$drivers_stmt->execute();
$drivers_result = $drivers_stmt->get_result();
$drivers_stmt->close();
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Drivers - PickYou</title>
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
                <p class="text-muted small">Admin Dashboard</p>
            </div>
            <ul class="nav flex-column">
                <li class="nav-item">
                    <a class="nav-link" href="admin-dashboard.php">
                        <i class="fas fa-home"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="admin-users.php">
                        <i class="fas fa-users"></i>
                        <span>Users</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link active" href="admin-drivers.php">
                        <i class="fas fa-car"></i>
                        <span>Drivers</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="admin-reports.php">
                        <i class="fas fa-chart-bar"></i>
                        <span>Reports</span>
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
                <h4>Manage Drivers</h4>
                <div class="user-info">
                    <span class="me-3"><i class="fas fa-bell"></i></span>
                    <img src="https://randomuser.me/api/portraits/men/75.jpg" alt="Admin" class="rounded-circle" width="40" height="40">
                </div>
            </div>

            <?php if (isset($success)): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            <?php if (isset($error)): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>

            <!-- Drivers List -->
            <div class="dashboard-card">
                <h5>All Drivers</h5>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Driver ID</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Vehicle</th>
                                <th>License</th>
                                <th>Total Rides</th>
                                <th>Rating</th>
                                <th>Earnings</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($drivers_result->num_rows > 0): ?>
                                <?php while($driver = $drivers_result->fetch_assoc()): ?>
                                <tr>
                                    <td>#D-<?php echo $driver['id']; ?></td>
                                    <td><?php echo $driver['first_name'] . ' ' . $driver['last_name']; ?></td>
                                    <td><?php echo $driver['email']; ?></td>
                                    <td><?php echo ucfirst($driver['vehicle_type']) . ' (' . $driver['vehicle_plate'] . ')'; ?></td>
                                    <td><?php echo $driver['license_number']; ?></td>
                                    <td><?php echo $driver['total_rides']; ?></td>
                                    <td>
                                        <?php if ($driver['avg_rating']): ?>
                                            <span class="rating"><i class="fas fa-star"></i> <?php echo number_format($driver['avg_rating'], 1); ?></span>
                                        <?php else: ?>
                                            <span class="text-muted">No ratings</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-success">$<?php echo number_format($driver['total_earnings'] ?? 0, 2); ?></td>
                                    <td>
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="driver_id" value="<?php echo $driver['id']; ?>">
                                            <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                                                <option value="pending" <?php echo $driver['status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                                <option value="active" <?php echo $driver['status'] == 'active' ? 'selected' : ''; ?>>Active</option>
                                                <option value="inactive" <?php echo $driver['status'] == 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                                            </select>
                                            <input type="hidden" name="update_status" value="1">
                                        </form>
                                    </td>
                                    <td>
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="driver_id" value="<?php echo $driver['id']; ?>">
                                            <button type="submit" name="delete_driver" class="btn btn-sm btn-outline-danger" onclick="return confirm('Are you sure you want to delete this driver? This action cannot be undone.')">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="10" class="text-center text-muted">No drivers found.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Driver Statistics -->
            <div class="row mt-4">
                <div class="col-md-4">
                    <div class="dashboard-card">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h6>Total Drivers</h6>
                                <h3><?php echo $drivers_result->num_rows; ?></h3>
                            </div>
                            <div class="icon-box bg-primary">
                                <i class="fas fa-car"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="dashboard-card">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h6>Active Drivers</h6>
                                <h3>
                                    <?php
                                    $active_count = 0;
                                    $drivers_result->data_seek(0);
                                    while($driver = $drivers_result->fetch_assoc()) {
                                        if ($driver['status'] == 'active') $active_count++;
                                    }
                                    echo $active_count;
                                    ?>
                                </h3>
                            </div>
                            <div class="icon-box bg-success">
                                <i class="fas fa-check-circle"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="dashboard-card">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h6>Pending Approval</h6>
                                <h3>
                                    <?php
                                    $pending_count = 0;
                                    $drivers_result->data_seek(0);
                                    while($driver = $drivers_result->fetch_assoc()) {
                                        if ($driver['status'] == 'pending') $pending_count++;
                                    }
                                    echo $pending_count;
                                    ?>
                                </h3>
                            </div>
                            <div class="icon-box bg-warning">
                                <i class="fas fa-clock"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>