<?php
include 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'passenger') {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

$conn = getDBConnection();
$stmt = $conn->prepare("
    SELECT r.*, d.first_name, d.last_name, d.vehicle_type, rt.rating, rt.comment
    FROM rides r 
    LEFT JOIN drivers d ON r.driver_id = d.id 
    LEFT JOIN ratings rt ON r.id = rt.ride_id
    WHERE r.user_id = ? 
    ORDER BY r.created_at DESC
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$rides_result = $stmt->get_result();
$stmt->close();
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ride History - PickYou</title>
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
                <p class="text-muted small">Customer Dashboard</p>
            </div>
            <ul class="nav flex-column">
                <li class="nav-item">
                    <a class="nav-link" href="customer-dashboard.php">
                        <i class="fas fa-home"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link active" href="customer-ride-history.php">
                        <i class="fas fa-history"></i>
                        <span>Ride History</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="customer-profile.php">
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
                <h4>Ride History</h4>
                <div class="user-info">
                    <span class="me-3"><i class="fas fa-bell"></i></span>
                    <a href="customer-profile.php" style="text-decoration: none;">
                        <img src="https://randomuser.me/api/portraits/men/32.jpg" alt="User" class="rounded-circle" width="40" height="40">
                    </a>
                </div>
            </div>

            <div class="dashboard-card">
                <h5>All Your Rides</h5>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Date & Time</th>
                                <th>Route</th>
                                <th>Driver</th>
                                <th>Vehicle</th>
                                <th>Fare</th>
                                <th>Status</th>
                                <th>Rating</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($rides_result->num_rows > 0): ?>
                                <?php while($ride = $rides_result->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo date('M j, Y g:i A', strtotime($ride['created_at'])); ?></td>
                                    <td>
                                        <small class="text-muted">From:</small> <?php echo $ride['pickup_location']; ?><br>
                                        <small class="text-muted">To:</small> <?php echo $ride['dropoff_location']; ?>
                                    </td>
                                    <td>
                                        <?php if ($ride['driver_id']): ?>
                                            <?php echo $ride['first_name'] . ' ' . $ride['last_name']; ?>
                                        <?php else: ?>
                                            <span class="text-muted">Not assigned</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo $ride['vehicle_type'] ? ucfirst($ride['vehicle_type']) : '-'; ?></td>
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
                                    <td>
                                        <?php if ($ride['rating']): ?>
                                            <span class="rating"><i class="fas fa-star"></i> <?php echo $ride['rating']; ?></span>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="text-center text-muted">No ride history found.</td>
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