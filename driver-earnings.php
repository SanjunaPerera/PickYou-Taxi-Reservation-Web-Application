<?php
include 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'driver') {
    header("Location: login.php");
    exit();
}

$driver_id = $_SESSION['user_id'];

// Get earnings data
$conn = getDBConnection();

// Today's earnings
$earnings_stmt = $conn->prepare("
    SELECT SUM(fare) as today_earnings 
    FROM rides 
    WHERE driver_id = ? AND status = 'completed' AND DATE(completed_at) = CURDATE()
");
$earnings_stmt->bind_param("i", $driver_id);
$earnings_stmt->execute();
$earnings_result = $earnings_stmt->get_result(); // Get the result object
$earnings = $earnings_result->fetch_assoc(); // Call fetch_assoc() on the result
$earnings_stmt->close();

// Weekly earnings
$weekly_stmt = $conn->prepare("
    SELECT SUM(fare) as weekly_earnings 
    FROM rides 
    WHERE driver_id = ? AND status = 'completed' AND YEARWEEK(completed_at, 1) = YEARWEEK(CURDATE(), 1)
");
$weekly_stmt->bind_param("i", $driver_id);
$weekly_stmt->execute();
$weekly_result = $weekly_stmt->get_result();
$weekly_earnings = $weekly_result->fetch_assoc();
$weekly_stmt->close();

// Monthly earnings
$monthly_stmt = $conn->prepare("
    SELECT SUM(fare) as monthly_earnings 
    FROM rides 
    WHERE driver_id = ? AND status = 'completed' AND MONTH(completed_at) = MONTH(CURRENT_DATE()) AND YEAR(completed_at) = YEAR(CURRENT_DATE())
");
$monthly_stmt->bind_param("i", $driver_id);
$monthly_stmt->execute();
$monthly_result = $monthly_stmt->get_result();
$monthly_earnings = $monthly_result->fetch_assoc();
$monthly_stmt->close();

// Total earnings
$total_stmt = $conn->prepare("
    SELECT SUM(fare) as total_earnings 
    FROM rides 
    WHERE driver_id = ? AND status = 'completed'
");
$total_stmt->bind_param("i", $driver_id);
$total_stmt->execute();
$total_result = $total_stmt->get_result();
$total_earnings = $total_result->fetch_assoc();
$total_stmt->close();

// Earnings breakdown by week (last 4 weeks)
$weekly_breakdown_stmt = $conn->prepare("
    SELECT 
        YEARWEEK(completed_at, 1) as week_number,
        MIN(DATE(completed_at)) as week_start,
        MAX(DATE(completed_at)) as week_end,
        COUNT(*) as ride_count,
        SUM(fare) as weekly_total
    FROM rides 
    WHERE driver_id = ? AND status = 'completed' AND completed_at >= DATE_SUB(CURDATE(), INTERVAL 4 WEEK)
    GROUP BY YEARWEEK(completed_at, 1)
    ORDER BY week_number DESC
");
$weekly_breakdown_stmt->bind_param("i", $driver_id);
$weekly_breakdown_stmt->execute();
$weekly_breakdown_result = $weekly_breakdown_stmt->get_result();
$weekly_breakdown_stmt->close();

// Recent completed rides with earnings
$recent_rides_stmt = $conn->prepare("
    SELECT r.*, u.first_name, u.last_name 
    FROM rides r 
    JOIN users u ON r.user_id = u.id 
    WHERE r.driver_id = ? AND r.status = 'completed'
    ORDER BY r.completed_at DESC 
    LIMIT 10
");
$recent_rides_stmt->bind_param("i", $driver_id);
$recent_rides_stmt->execute();
$recent_rides_result = $recent_rides_stmt->get_result();
$recent_rides_stmt->close();

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Earnings - PickYou</title>
    <link rel="icon" href="https://www.codewithfaraz.com/tools/placeholder?size=32x32&bgColor=005a9c&textColor=f8f9fa&text=PY" type="image/png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&family=Inter:wght@300;400;500&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" />
    <link rel="stylesheet" href="css/dashboard.css">
    <style>
        .earnings-chart {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 10px;
            padding: 20px;
            color: white;
            margin-bottom: 20px;
        }
        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            margin-bottom: 20px;
            border-left: 4px solid #005a9c;
        }
        .progress-earnings {
            height: 8px;
            margin-top: 10px;
        }
    </style>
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
                    <a class="nav-link active" href="driver-earnings.php">
                        <i class="fas fa-chart-line"></i>
                        <span>Earnings</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="driver-vehicle.php">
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
                <h4>Earnings Overview</h4>
                <div class="user-info">
                    <span class="me-3"><i class="fas fa-bell"></i></span>
                    <a href="driver-profile.php" style="text-decoration: none;">
                        <img src="https://randomuser.me/api/portraits/men/46.jpg" alt="Driver" class="rounded-circle" width="40" height="40">
                    </a>
                </div>
            </div>

            <!-- Earnings Summary -->
            <div class="row">
                <div class="col-md-3">
                    <div class="stat-card">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted">Today</h6>
                                <h3 class="text-success">$<?php echo number_format($earnings['today_earnings'] ?? 0, 2); ?></h3>
                            </div>
                            <div class="icon-box bg-success">
                                <i class="fas fa-sun"></i>
                            </div>
                        </div>
                        <p class="mb-0 text-muted small">Completed rides today</p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted">This Week</h6>
                                <h3 class="text-primary">$<?php echo number_format($weekly_earnings['weekly_earnings'] ?? 0, 2); ?></h3>
                            </div>
                            <div class="icon-box bg-primary">
                                <i class="fas fa-calendar-week"></i>
                            </div>
                        </div>
                        <p class="mb-0 text-muted small">Weekly earnings</p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted">This Month</h6>
                                <h3 class="text-warning">$<?php echo number_format($monthly_earnings['monthly_earnings'] ?? 0, 2); ?></h3>
                            </div>
                            <div class="icon-box bg-warning">
                                <i class="fas fa-calendar-alt"></i>
                            </div>
                        </div>
                        <p class="mb-0 text-muted small">Monthly earnings</p>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="stat-card">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted">Total</h6>
                                <h3 class="text-info">$<?php echo number_format($total_earnings['total_earnings'] ?? 0, 2); ?></h3>
                            </div>
                            <div class="icon-box bg-info">
                                <i class="fas fa-dollar-sign"></i>
                            </div>
                        </div>
                        <p class="mb-0 text-muted small">All-time earnings</p>
                    </div>
                </div>
            </div>

            <!-- Weekly Breakdown -->
            <div class="dashboard-card mt-4">
                <h5>Weekly Earnings Breakdown</h5>
                <div class="weekly-breakdown">
                    <?php if ($weekly_breakdown_result->num_rows > 0): ?>
                        <?php while($week = $weekly_breakdown_result->fetch_assoc()): ?>
                        <div class="week-item mb-3 p-3 border rounded">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-1">
                                        Week of <?php echo date('M j', strtotime($week['week_start'])); ?> - <?php echo date('M j', strtotime($week['week_end'])); ?>
                                    </h6>
                                    <p class="mb-1 text-muted small"><?php echo $week['ride_count']; ?> rides completed</p>
                                </div>
                                <div class="text-end">
                                    <h5 class="text-success mb-1">$<?php echo number_format($week['weekly_total'], 2); ?></h5>
                                    <p class="mb-0 text-muted small">Average: $<?php echo number_format($week['weekly_total'] / ($week['ride_count'] ?: 1), 2); ?>/ride</p>
                                </div>
                            </div>
                            <div class="progress progress-earnings">
                                <div class="progress-bar bg-success" role="progressbar" 
                                     style="width: <?php echo min(100, ($week['weekly_total'] / ($total_earnings['total_earnings'] ?: 1)) * 100); ?>%">
                                </div>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <p class="text-muted">No earnings data available for the last 4 weeks.</p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Recent Rides with Earnings -->
            <div class="dashboard-card mt-4">
                <h5>Recent Completed Rides</h5>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Ride ID</th>
                                <th>Passenger</th>
                                <th>Date & Time</th>
                                <th>Distance</th>
                                <th>Fare</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($recent_rides_result->num_rows > 0): ?>
                                <?php while($ride = $recent_rides_result->fetch_assoc()): ?>
                                <tr>
                                    <td>#R-<?php echo $ride['id']; ?></td>
                                    <td><?php echo $ride['first_name'] . ' ' . $ride['last_name']; ?></td>
                                    <td>
                                        <?php if ($ride['completed_at']): ?>
                                            <?php echo date('M j, Y g:i A', strtotime($ride['completed_at'])); ?>
                                        <?php else: ?>
                                            <?php echo date('M j, Y g:i A', strtotime($ride['created_at'])); ?>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo $ride['distance']; ?> miles</td>
                                    <td class="text-success">$<?php echo $ride['fare']; ?></td>
                                    <td>
                                        <span class="badge bg-success">Completed</span>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="text-center text-muted">No completed rides found.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Earnings Tips -->
            <div class="dashboard-card mt-4">
                <h5>Earnings Tips</h5>
                <div class="row">
                    <div class="col-md-4">
                        <div class="tip-card text-center p-3">
                            <i class="fas fa-clock text-primary fa-2x mb-3"></i>
                            <h6>Peak Hours</h6>
                            <p class="text-muted small">Drive during rush hours (7-9 AM, 4-7 PM) for higher demand and surge pricing.</p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="tip-card text-center p-3">
                            <i class="fas fa-map-marker-alt text-success fa-2x mb-3"></i>
                            <h6>Hotspots</h6>
                            <p class="text-muted small">Position yourself near airports, business districts, and event venues for more rides.</p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="tip-card text-center p-3">
                            <i class="fas fa-star text-warning fa-2x mb-3"></i>
                            <h6>High Ratings</h6>
                            <p class="text-muted small">Maintain high ratings to get more ride requests and potential bonuses.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Simple chart animation
        document.addEventListener('DOMContentLoaded', function() {
            const progressBars = document.querySelectorAll('.progress-bar');
            progressBars.forEach(bar => {
                const width = bar.style.width;
                bar.style.width = '0';
                setTimeout(() => {
                    bar.style.width = width;
                    bar.style.transition = 'width 1s ease-in-out';
                }, 100);
            });
        });
    </script>
</body>
</html>