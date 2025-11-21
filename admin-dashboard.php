<?php
include 'config.php';

// Check if user is logged in as admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'admin') {
    header("Location: login.php");
    exit();
}

// Get system statistics
$conn = getDBConnection();

// Total users
$users_stmt = $conn->prepare("SELECT COUNT(*) as total_users FROM users");
$users_stmt->execute();
$users_result = $users_stmt->get_result();
$users_stats = $users_result->fetch_assoc();
$users_stmt->close();

// Active drivers
$drivers_stmt = $conn->prepare("SELECT COUNT(*) as active_drivers FROM drivers WHERE status = 'active'");
$drivers_stmt->execute();
$drivers_result = $drivers_stmt->get_result();
$drivers_stats = $drivers_result->fetch_assoc();
$drivers_stmt->close();

// Today's rides
$rides_stmt = $conn->prepare("SELECT COUNT(*) as today_rides FROM rides WHERE DATE(created_at) = CURDATE()");
$rides_stmt->execute();
$rides_result = $rides_stmt->get_result();
$rides_stats = $rides_result->fetch_assoc();
$rides_stmt->close();

// Total revenue
$revenue_stmt = $conn->prepare("SELECT SUM(fare) as total_revenue FROM rides WHERE status = 'completed' AND DATE(completed_at) = CURDATE()");
$revenue_stmt->execute();
$revenue_result = $revenue_stmt->get_result();
$revenue_stats = $revenue_result->fetch_assoc();
$revenue_stmt->close();

// Recent rides
$recent_rides_stmt = $conn->prepare("
    SELECT r.*, u.first_name as user_first, u.last_name as user_last, 
           d.first_name as driver_first, d.last_name as driver_last 
    FROM rides r 
    LEFT JOIN users u ON r.user_id = u.id 
    LEFT JOIN drivers d ON r.driver_id = d.id 
    ORDER BY r.created_at DESC 
    LIMIT 5
");
$recent_rides_stmt->execute();
$recent_rides_result = $recent_rides_stmt->get_result();
$recent_rides_stmt->close();

// Driver applications
$applications_stmt = $conn->prepare("SELECT * FROM drivers WHERE status = 'pending' ORDER BY created_at DESC");
$applications_stmt->execute();
$applications_result = $applications_stmt->get_result();
$applications_stmt->close();

// Recent users
$recent_users_stmt = $conn->prepare("SELECT * FROM users ORDER BY created_at DESC LIMIT 3");
$recent_users_stmt->execute();
$recent_users_result = $recent_users_stmt->get_result();
$recent_users_stmt->close();

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - PickYou</title>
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
                    <a class="nav-link active" href="admin-dashboard.php">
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
                    <a class="nav-link" href="admin-drivers.php">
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
            <!-- Header -->
            <div class="dashboard-header">
                <h4>Admin Dashboard</h4>
                <div class="user-info">
                    <span class="me-3"><i class="fas fa-bell"></i></span>
                    <img src="https://randomuser.me/api/portraits/men/75.jpg" alt="Admin" class="rounded-circle" width="40" height="40">
                </div>
            </div>

            <!-- Quick Stats -->
            <div class="row">
                <div class="col-md-3">
                    <div class="dashboard-card">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h6>Total Users</h6>
                                <h3><?php echo $users_stats['total_users']; ?></h3>
                            </div>
                            <div class="icon-box bg-primary">
                                <i class="fas fa-users"></i>
                            </div>
                        </div>
                        <p class="mb-0 text-success small"><i class="fas fa-arrow-up"></i> 5.2% from last week</p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="dashboard-card">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h6>Active Drivers</h6>
                                <h3><?php echo $drivers_stats['active_drivers']; ?></h3>
                            </div>
                            <div class="icon-box bg-success">
                                <i class="fas fa-car"></i>
                            </div>
                        </div>
                        <p class="mb-0 text-success small"><i class="fas fa-arrow-up"></i> 3.1% from last week</p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="dashboard-card">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h6>Today's Rides</h6>
                                <h3><?php echo $rides_stats['today_rides']; ?></h3>
                            </div>
                            <div class="icon-box bg-warning">
                                <i class="fas fa-road"></i>
                            </div>
                        </div>
                        <p class="mb-0 text-success small"><i class="fas fa-arrow-up"></i> 7.8% from yesterday</p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="dashboard-card">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h6>Revenue</h6>
                                <h3>$<?php echo number_format($revenue_stats['total_revenue'] ?? 0, 2); ?></h3>
                            </div>
                            <div class="icon-box bg-info">
                                <i class="fas fa-dollar-sign"></i>
                            </div>
                        </div>
                        <p class="mb-0 text-success small"><i class="fas fa-arrow-up"></i> 12.3% from last week</p>
                    </div>
                </div>
            </div>

            <!-- Recent Activity -->
            <div class="row mt-4">
                <div class="col-lg-8">
                    <div class="dashboard-card">
                        <h5>Recent Rides</h5>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Ride ID</th>
                                        <th>User</th>
                                        <th>Driver</th>
                                        <th>Amount</th>
                                        <th>Status</th>
                                        <th>Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($recent_rides_result->num_rows > 0): ?>
                                        <?php while($ride = $recent_rides_result->fetch_assoc()): ?>
                                        <tr>
                                            <td>#R-<?php echo $ride['id']; ?></td>
                                            <td><?php echo $ride['user_first'] . ' ' . $ride['user_last']; ?></td>
                                            <td>
                                                <?php if ($ride['driver_first']): ?>
                                                    <?php echo $ride['driver_first'] . ' ' . $ride['driver_last']; ?>
                                                <?php else: ?>
                                                    <span class="text-muted">Not assigned</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>$<?php echo $ride['fare']; ?></td>
                                            <td>
                                                <span class="badge bg-<?php 
                                                    switch($ride['status']) {
                                                        case 'completed': echo 'success'; break;
                                                        case 'cancelled': echo 'danger'; break;
                                                        case 'in_progress': echo 'primary'; break;
                                                        default: echo 'warning';
                                                    }
                                                ?>"><?php echo ucfirst(str_replace('_', ' ', $ride['status'])); ?></span>
                                            </td>
                                            <td><?php echo date('M j, g:i A', strtotime($ride['created_at'])); ?></td>
                                        </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="6" class="text-center text-muted">No recent rides found.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Driver Applications -->
                    <div class="dashboard-card mt-4">
                        <h5>Driver Applications</h5>
                        <div class="applications-list">
                            <?php if ($applications_result->num_rows > 0): ?>
                                <?php while($application = $applications_result->fetch_assoc()): ?>
                                <div class="application-item mb-3 p-3 border rounded">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="mb-1"><?php echo $application['first_name'] . ' ' . $application['last_name']; ?></h6>
                                            <p class="mb-1 text-muted small"><?php echo ucfirst($application['vehicle_type']); ?> • <?php echo $application['vehicle_plate']; ?></p>
                                            <p class="mb-0 text-muted small">License: <?php echo $application['license_number']; ?></p>
                                            <p class="mb-0 text-muted small">Applied: <?php echo date('M j, Y g:i A', strtotime($application['created_at'])); ?></p>
                                        </div>
                                        <div>
                                            <form method="POST" action="process-driver.php" class="d-inline">
                                                <input type="hidden" name="driver_id" value="<?php echo $application['id']; ?>">
                                                <button type="submit" name="approve" class="btn btn-sm btn-success me-1">Approve</button>
                                                <button type="submit" name="reject" class="btn btn-sm btn-outline-danger">Reject</button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <p class="text-muted">No pending driver applications.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <!-- System Overview -->
                    <div class="dashboard-card">
                        <h5>System Overview</h5>
                        <div class="system-stats">
                            <div class="stat-item d-flex justify-content-between mb-3">
                                <span>Server Status</span>
                                <span class="badge bg-success">Online</span>
                            </div>
                            <div class="stat-item d-flex justify-content-between mb-3">
                                <span>Active Rides</span>
                                <span>
                                    <?php
                                    $conn = getDBConnection();
                                    $active_rides_stmt = $conn->prepare("SELECT COUNT(*) as active_rides FROM rides WHERE status IN ('accepted', 'in_progress')");
                                    $active_rides_stmt->execute();
                                    $active_rides_result = $active_rides_stmt->get_result();
                                    $active_rides = $active_rides_result->fetch_assoc();
                                    $active_rides_stmt->close();
                                    $conn->close();
                                    echo $active_rides['active_rides'];
                                    ?>
                                </span>
                            </div>
                            <div class="stat-item d-flex justify-content-between mb-3">
                                <span>Pending Drivers</span>
                                <span><?php echo $applications_result->num_rows; ?></span>
                            </div>
                            <div class="stat-item d-flex justify-content-between mb-3">
                                <span>Support Tickets</span>
                                <span>12</span>
                            </div>
                            <div class="stat-item d-flex justify-content-between">
                                <span>System Load</span>
                                <span>42%</span>
                            </div>
                        </div>
                    </div>

                    <!-- Recent Users -->
                    <div class="dashboard-card mt-4">
                        <h5>Recent Users</h5>
                        <div class="recent-users">
                            <?php if ($recent_users_result->num_rows > 0): ?>
                                <?php while($user = $recent_users_result->fetch_assoc()): ?>
                                <div class="user-item d-flex align-items-center mb-3">
                                    <img src="https://randomuser.me/api/portraits/men/<?php echo rand(1, 99); ?>.jpg" alt="User" class="rounded-circle me-3" width="40" height="40">
                                    <div>
                                        <h6 class="mb-0"><?php echo $user['first_name'] . ' ' . $user['last_name']; ?></h6>
                                        <p class="mb-0 text-muted small">Joined: <?php echo date('M j, Y', strtotime($user['created_at'])); ?></p>
                                    </div>
                                </div>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <p class="text-muted">No recent users.</p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Quick Actions -->
                    <div class="dashboard-card mt-4">
                        <h5>Quick Actions</h5>
                        <div class="quick-actions">
                            <a href="admin-users.php" class="btn btn-outline-primary w-100 mb-2">
                                <i class="fas fa-users me-2"></i>Manage Users
                            </a>
                            <a href="admin-reports.php" class="btn btn-outline-success w-100 mb-2">
                                <i class="fas fa-chart-bar me-2"></i>View Reports
                            </a>
                            <button class="btn btn-outline-warning w-100 mb-2">
                                <i class="fas fa-bell me-2"></i>Send Notification
                            </button>
                            <button class="btn btn-outline-info w-100" onclick="exportData()">
                                <i class="fas fa-download me-2"></i>Export Data
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function exportData() {
            alert('Data export feature would be implemented here. This would generate a PDF report of ride details.');
            // In a real implementation, this would redirect to a PDF generation script
            // window.location.href = 'generate-pdf.php';
        }
    </script>
</body>
</html>