<?php
include 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'admin') {
    header("Location: login.php");
    exit();
}

// Handle user deletion
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['delete_user'])) {
    $user_id = $_POST['user_id'];
    
    $conn = getDBConnection();
    
    // First delete related records
    $stmt1 = $conn->prepare("DELETE FROM ratings WHERE user_id = ?");
    $stmt1->bind_param("i", $user_id);
    $stmt1->execute();
    $stmt1->close();
    
    // Update rides to remove user reference or delete them
    $stmt2 = $conn->prepare("UPDATE rides SET user_id = NULL WHERE user_id = ?");
    $stmt2->bind_param("i", $user_id);
    $stmt2->execute();
    $stmt2->close();
    
    // Finally delete the user
    $stmt3 = $conn->prepare("DELETE FROM users WHERE id = ?");
    $stmt3->bind_param("i", $user_id);
    
    if ($stmt3->execute()) {
        $success = "User deleted successfully!";
    } else {
        $error = "Failed to delete user. Please try again.";
    }
    
    $stmt3->close();
    $conn->close();
}

// Get all users
$conn = getDBConnection();
$users_stmt = $conn->prepare("SELECT * FROM users ORDER BY created_at DESC");
$users_stmt->execute();
$users_result = $users_stmt->get_result();
$users_stmt->close();

// Get all drivers
$drivers_stmt = $conn->prepare("SELECT * FROM drivers ORDER BY created_at DESC");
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
    <title>Manage Users - PickYou</title>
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
                    <a class="nav-link active" href="admin-users.php">
                        <i class="fas fa-users"></i>
                        <span>Users</span>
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
                <h4>Manage Users</h4>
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

            <!-- Passengers -->
            <div class="dashboard-card">
                <h5>Passengers</h5>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Joined</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($users_result->num_rows > 0): ?>
                                <?php while($user = $users_result->fetch_assoc()): ?>
                                <tr>
                                    <td>#U-<?php echo $user['id']; ?></td>
                                    <td><?php echo $user['first_name'] . ' ' . $user['last_name']; ?></td>
                                    <td><?php echo $user['email']; ?></td>
                                    <td><?php echo $user['phone']; ?></td>
                                    <td><?php echo date('M j, Y', strtotime($user['created_at'])); ?></td>
                                    <td>
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                            <button type="submit" name="delete_user" class="btn btn-sm btn-outline-danger" onclick="return confirm('Are you sure you want to delete this user?')">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="text-center text-muted">No passengers found.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Drivers -->
            <div class="dashboard-card mt-4">
                <h5>Drivers</h5>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Vehicle</th>
                                <th>License</th>
                                <th>Status</th>
                                <th>Joined</th>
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
                                    <td>
                                        <span class="badge bg-<?php 
                                            switch($driver['status']) {
                                                case 'active': echo 'success'; break;
                                                case 'pending': echo 'warning'; break;
                                                case 'inactive': echo 'danger'; break;
                                            }
                                        ?>"><?php echo ucfirst($driver['status']); ?></span>
                                    </td>
                                    <td><?php echo date('M j, Y', strtotime($driver['created_at'])); ?></td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="text-center text-muted">No drivers found.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>