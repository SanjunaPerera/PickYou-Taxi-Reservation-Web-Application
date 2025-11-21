<?php
include 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'admin') {
    header("Location: login.php");
    exit();
}

// Handle PDF export
if (isset($_GET['export']) && $_GET['export'] == 'pdf') {
    // Simple PDF export simulation
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="pickyou-report-'.date('Y-m-d').'.pdf"');
    
    // In a real implementation, you would use a PDF library like TCPDF or Dompdf
    // For now, we'll just redirect back with a message
    $_SESSION['success'] = "PDF report generation would be implemented with a PDF library like TCPDF";
    header("Location: admin-reports.php");
    exit();
}

// Get report data
$conn = getDBConnection();

// Total rides
$total_rides_stmt = $conn->prepare("SELECT COUNT(*) as total_rides FROM rides");
$total_rides_stmt->execute();
$total_rides_result = $total_rides_stmt->get_result();
$total_rides = $total_rides_result->fetch_assoc();
$total_rides_stmt->close();

// Total revenue
$total_revenue_stmt = $conn->prepare("SELECT SUM(fare) as total_revenue FROM rides WHERE status = 'completed'");
$total_revenue_stmt->execute();
$total_revenue_result = $total_revenue_stmt->get_result();
$total_revenue = $total_revenue_result->fetch_assoc();
$total_revenue_stmt->close();

// Rides by status
$rides_by_status_stmt = $conn->prepare("SELECT status, COUNT(*) as count FROM rides GROUP BY status");
$rides_by_status_stmt->execute();
$rides_by_status_result = $rides_by_status_stmt->get_result();
$rides_by_status_stmt->close();

// Recent completed rides with details
$recent_rides_stmt = $conn->prepare("
    SELECT r.*, u.first_name as user_first, u.last_name as user_last, 
           d.first_name as driver_first, d.last_name as driver_last 
    FROM rides r 
    LEFT JOIN users u ON r.user_id = u.id 
    LEFT JOIN drivers d ON r.driver_id = d.id 
    WHERE r.status = 'completed'
    ORDER BY r.completed_at DESC 
    LIMIT 10
");
$recent_rides_stmt->execute();
$recent_rides_result = $recent_rides_stmt->get_result();
$recent_rides_stmt->close();

// Monthly statistics
$monthly_stats_stmt = $conn->prepare("
    SELECT 
        MONTH(created_at) as month,
        COUNT(*) as ride_count,
        SUM(fare) as monthly_revenue
    FROM rides 
    WHERE status = 'completed' AND YEAR(created_at) = YEAR(CURRENT_DATE())
    GROUP BY MONTH(created_at)
    ORDER BY month
");
$monthly_stats_stmt->execute();
$monthly_stats_result = $monthly_stats_stmt->get_result();
$monthly_stats_stmt->close();

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - PickYou</title>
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
                    <a class="nav-link active" href="admin-reports.php">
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
                <h4>System Reports</h4>
                <div class="user-info">
                    <span class="me-3"><i class="fas fa-bell"></i></span>
                    <img src="https://randomuser.me/api/portraits/men/75.jpg" alt="Admin" class="rounded-circle" width="40" height="40">
                </div>
            </div>

            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
            <?php endif; ?>

            <!-- Summary Stats -->
            <div class="row">
                <div class="col-md-4">
                    <div class="dashboard-card">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h6>Total Rides</h6>
                                <h3><?php echo $total_rides['total_rides']; ?></h3>
                            </div>
                            <div class="icon-box bg-primary">
                                <i class="fas fa-road"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="dashboard-card">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h6>Total Revenue</h6>
                                <h3>$<?php echo number_format($total_revenue['total_revenue'] ?? 0, 2); ?></h3>
                            </div>
                            <div class="icon-box bg-success">
                                <i class="fas fa-dollar-sign"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="dashboard-card">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h6>Completed Rides</h6>
                                <h3>
                                    <?php
                                    $conn = getDBConnection();
                                    $completed_rides_stmt = $conn->prepare("SELECT COUNT(*) as completed FROM rides WHERE status = 'completed'");
                                    $completed_rides_stmt->execute();
                                    $completed_rides_result = $completed_rides_stmt->get_result();
                                    $completed_rides = $completed_rides_result->fetch_assoc();
                                    $completed_rides_stmt->close();
                                    $conn->close();
                                    echo $completed_rides['completed'];
                                    ?>
                                </h3>
                            </div>
                            <div class="icon-box bg-info">
                                <i class="fas fa-check-circle"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Rides by Status -->
            <div class="dashboard-card mt-4">
                <h5>Rides by Status</h5>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Status</th>
                                <th>Count</th>
                                <th>Percentage</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($rides_by_status_result->num_rows > 0): ?>
                                <?php while($status = $rides_by_status_result->fetch_assoc()): ?>
                                <tr>
                                    <td>
                                        <span class="badge bg-<?php 
                                            switch($status['status']) {
                                                case 'completed': echo 'success'; break;
                                                case 'cancelled': echo 'danger'; break;
                                                case 'in_progress': echo 'primary'; break;
                                                case 'accepted': echo 'info'; break;
                                                default: echo 'warning';
                                            }
                                        ?>"><?php echo ucfirst(str_replace('_', ' ', $status['status'])); ?></span>
                                    </td>
                                    <td><?php echo $status['count']; ?></td>
                                    <td><?php echo number_format(($status['count'] / $total_rides['total_rides']) * 100, 1); ?>%</td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="3" class="text-center text-muted">No ride data available.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Monthly Statistics -->
            <div class="dashboard-card mt-4">
                <h5>Monthly Statistics (<?php echo date('Y'); ?>)</h5>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Month</th>
                                <th>Rides Completed</th>
                                <th>Revenue</th>
                                <th>Average Fare</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($monthly_stats_result->num_rows > 0): ?>
                                <?php 
                                $month_names = [
                                    1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April',
                                    5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August',
                                    9 => 'September', 10 => 'October', 11 => 'November', 12 => 'December'
                                ];
                                ?>
                                <?php while($month = $monthly_stats_result->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo $month_names[$month['month']]; ?></td>
                                    <td><?php echo $month['ride_count']; ?></td>
                                    <td>$<?php echo number_format($month['monthly_revenue'] ?? 0, 2); ?></td>
                                    <td>$<?php echo number_format(($month['monthly_revenue'] ?? 0) / ($month['ride_count'] ?: 1), 2); ?></td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" class="text-center text-muted">No monthly data available.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Recent Completed Rides -->
            <div class="dashboard-card mt-4">
                <h5>Recent Completed Rides</h5>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Ride ID</th>
                                <th>Passenger</th>
                                <th>Driver</th>
                                <th>Pickup</th>
                                <th>Drop-off</th>
                                <th>Fare</th>
                                <th>Completed</th>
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
                                    <td><?php echo $ride['pickup_location']; ?></td>
                                    <td><?php echo $ride['dropoff_location']; ?></td>
                                    <td>$<?php echo $ride['fare']; ?></td>
                                    <td>
                                        <?php if ($ride['completed_at']): ?>
                                            <?php echo date('M j, Y g:i A', strtotime($ride['completed_at'])); ?>
                                        <?php else: ?>
                                            <span class="text-muted">Not completed</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="text-center text-muted">No completed rides found.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Export Buttons -->
            <div class="dashboard-card mt-4">
                <div class="text-center">
                    <h5>Export Reports</h5>
                    <p class="text-muted mb-3">Download reports in various formats</p>
                    <div class="row">
                        <div class="col-md-4 mb-2">
                            <a href="?export=pdf" class="btn btn-danger w-100">
                                <i class="fas fa-file-pdf me-2"></i>Export as PDF
                            </a>
                        </div>
                        <div class="col-md-4 mb-2">
                            <button class="btn btn-success w-100" onclick="exportAsExcel()">
                                <i class="fas fa-file-excel me-2"></i>Export as Excel
                            </button>
                        </div>
                        <div class="col-md-4 mb-2">
                            <button class="btn btn-primary w-100" onclick="printReport()">
                                <i class="fas fa-print me-2"></i>Print Report
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function exportAsExcel() {
            alert('Excel export functionality would be implemented here. This would generate an Excel file with all report data.');
            // In a real implementation, this would redirect to an Excel generation script
            // window.location.href = 'generate-report-excel.php';
        }

        function printReport() {
            window.print();
        }

        // Simple CSV export for demonstration
        function exportAsCSV() {
            let csv = [];
            // Add headers
            csv.push(['Ride ID', 'Passenger', 'Driver', 'Pickup', 'Drop-off', 'Fare', 'Status', 'Completed Date']);
            
            // In a real implementation, you would fetch this data from the server
            // For now, we'll just show an alert
            alert('CSV export would generate a file with all ride data. This requires server-side implementation.');
            
            // Example of how it would work:
            // window.location.href = 'generate-report-csv.php';
        }
    </script>
</body>
</html>