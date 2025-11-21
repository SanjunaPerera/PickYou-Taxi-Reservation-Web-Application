<?php
include 'config.php';

// Check if user is logged in as driver
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'driver') {
    header("Location: login.php");
    exit();
}

$driver_id = $_SESSION['user_id'];

// Handle ride actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['accept_ride'])) {
        $ride_id = $_POST['ride_id'];
        $conn = getDBConnection();
        $stmt = $conn->prepare("UPDATE rides SET driver_id = ?, status = 'accepted' WHERE id = ? AND status = 'pending'");
        $stmt->bind_param("ii", $driver_id, $ride_id);
        $stmt->execute();
        $stmt->close();
        $conn->close();
        header("Location: driver-dashboard.php");
        exit();
    }
    
    if (isset($_POST['decline_ride'])) {
        $ride_id = $_POST['ride_id'];
        $conn = getDBConnection();
        $stmt = $conn->prepare("UPDATE rides SET status = 'cancelled' WHERE id = ?");
        $stmt->bind_param("i", $ride_id);
        $stmt->execute();
        $stmt->close();
        $conn->close();
        header("Location: driver-dashboard.php");
        exit();
    }
    
    if (isset($_POST['start_ride'])) {
        $ride_id = $_POST['ride_id'];
        $conn = getDBConnection();
        $stmt = $conn->prepare("UPDATE rides SET status = 'in_progress', started_at = NOW() WHERE id = ? AND driver_id = ?");
        $stmt->bind_param("ii", $ride_id, $driver_id);
        $stmt->execute();
        $stmt->close();
        $conn->close();
        header("Location: driver-dashboard.php");
        exit();
    }
    
    if (isset($_POST['complete_ride'])) {
        $ride_id = $_POST['ride_id'];
        $rating = $_POST['driver_rating'];
        $comment = $_POST['driver_comment'];
        
        $conn = getDBConnection();
        
        // Update ride status
        $stmt = $conn->prepare("UPDATE rides SET status = 'completed', completed_at = NOW() WHERE id = ? AND driver_id = ?");
        $stmt->bind_param("ii", $ride_id, $driver_id);
        $stmt->execute();
        $stmt->close();
        
        // Add driver rating for customer
        if ($rating) {
            // Get user_id from ride
            $stmt = $conn->prepare("SELECT user_id FROM rides WHERE id = ?");
            $stmt->bind_param("i", $ride_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $ride = $result->fetch_assoc();
            $stmt->close();
            
            if ($ride) {
                // Update existing rating or insert new one
                $stmt = $conn->prepare("INSERT INTO ratings (ride_id, user_id, driver_id, driver_rating, driver_comment) VALUES (?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE driver_rating = ?, driver_comment = ?");
                $stmt->bind_param("iiidsds", $ride_id, $ride['user_id'], $driver_id, $rating, $comment, $rating, $comment);
                $stmt->execute();
                $stmt->close();
            }
        }
        
        // Add to driver earnings
        $stmt = $conn->prepare("SELECT fare FROM rides WHERE id = ?");
        $stmt->bind_param("i", $ride_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $ride_fare = $result->fetch_assoc();
        $stmt->close();
        
        if ($ride_fare) {
            $driver_earnings = $ride_fare['fare'] * 0.75; // Driver gets 75% of fare
            $stmt = $conn->prepare("INSERT INTO driver_earnings (driver_id, ride_id, amount, earnings_date) VALUES (?, ?, ?, CURDATE())");
            $stmt->bind_param("iid", $driver_id, $ride_id, $driver_earnings);
            $stmt->execute();
            $stmt->close();
        }
        
        $conn->close();
        header("Location: driver-dashboard.php");
        exit();
    }
}

// Get driver statistics
$conn = getDBConnection();

// Today's earnings
$earnings_stmt = $conn->prepare("
    SELECT COALESCE(SUM(amount), 0) as today_earnings 
    FROM driver_earnings 
    WHERE driver_id = ? AND earnings_date = CURDATE()
");
$earnings_stmt->bind_param("i", $driver_id);
$earnings_stmt->execute();
$earnings_result = $earnings_stmt->get_result();
$earnings = $earnings_result->fetch_assoc();
$earnings_stmt->close();

// Completed rides today
$rides_stmt = $conn->prepare("
    SELECT COUNT(*) as completed_rides 
    FROM rides 
    WHERE driver_id = ? AND status = 'completed' AND DATE(completed_at) = CURDATE()
");
$rides_stmt->bind_param("i", $driver_id);
$rides_stmt->execute();
$rides_result = $rides_stmt->get_result();
$rides_stats = $rides_result->fetch_assoc();
$rides_stmt->close();

// Average rating
$rating_stmt = $conn->prepare("
    SELECT AVG(rating) as avg_rating 
    FROM ratings 
    WHERE driver_id = ?
");
$rating_stmt->bind_param("i", $driver_id);
$rating_stmt->execute();
$rating_result = $rating_stmt->get_result();
$rating_stats = $rating_result->fetch_assoc();
$rating_stmt->close();

// Online hours (simulated - you might want to track this properly)
$online_hours = 5.2;

// Get pending ride requests
$pending_rides_stmt = $conn->prepare("
    SELECT r.*, u.first_name, u.last_name 
    FROM rides r 
    JOIN users u ON r.user_id = u.id 
    WHERE r.status = 'pending' 
    ORDER BY r.created_at DESC
");
$pending_rides_stmt->execute();
$pending_rides_result = $pending_rides_stmt->get_result();
$pending_rides_stmt->close();

// Get active ride
$active_ride_stmt = $conn->prepare("
    SELECT r.*, u.first_name, u.last_name, u.phone 
    FROM rides r 
    JOIN users u ON r.user_id = u.id 
    WHERE r.driver_id = ? AND r.status IN ('accepted', 'in_progress')
    ORDER BY r.created_at DESC LIMIT 1
");
$active_ride_stmt->bind_param("i", $driver_id);
$active_ride_stmt->execute();
$active_ride_result = $active_ride_stmt->get_result();
$active_ride = $active_ride_result->fetch_assoc();
$active_ride_stmt->close();

// Get recent ratings
$ratings_stmt = $conn->prepare("
    SELECT rt.*, u.first_name, u.last_name 
    FROM ratings rt 
    JOIN users u ON rt.user_id = u.id 
    WHERE rt.driver_id = ? 
    ORDER BY rt.created_at DESC 
    LIMIT 3
");
$ratings_stmt->bind_param("i", $driver_id);
$ratings_stmt->execute();
$ratings_result = $ratings_stmt->get_result();
$ratings_stmt->close();

// Get driver vehicle info
$vehicle_stmt = $conn->prepare("SELECT vehicle_type, vehicle_plate FROM drivers WHERE id = ?");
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
    <title>Driver Dashboard - PickYou</title>
    <link rel="icon" href="https://www.codewithfaraz.com/tools/placeholder?size=32x32&bgColor=005a9c&textColor=f8f9fa&text=PY" type="image/png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&family=Inter:wght@300;400;500&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" />
    <link rel="stylesheet" href="css/dashboard.css">
    <!-- Leaflet CSS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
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
                    <a class="nav-link active" href="driver-dashboard.php">
                        <i class="fas fa-home"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="driver-vehicle.php">
                        <i class="fas fa-car"></i>
                        <span>My Vehicle</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="driver-earnings.php">
                        <i class="fas fa-chart-line"></i>
                        <span>Earnings</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="driver-profile.php">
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
            <!-- Header -->
            <div class="dashboard-header">
                <h4>Welcome, <?php echo $_SESSION['user_name']; ?>!</h4>
                <div class="user-info">
                    <span class="me-3 badge bg-success">Online</span>
                    <span class="me-3"><i class="fas fa-bell"></i></span>
                    <a href="driver-profile.php" style="text-decoration: none;">
                        <img src="https://randomuser.me/api/portraits/men/46.jpg" alt="Driver" class="rounded-circle" width="40" height="40">
                    </a>
                </div>
            </div>

            <!-- Quick Stats -->
            <div class="row">
                <div class="col-md-3">
                    <div class="dashboard-card">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h6>Today's Earnings</h6>
                                <h3>$<?php echo number_format($earnings['today_earnings'] ?? 0, 2); ?></h3>
                            </div>
                            <div class="icon-box bg-success">
                                <i class="fas fa-dollar-sign"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="dashboard-card">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h6>Completed Rides</h6>
                                <h3><?php echo $rides_stats['completed_rides'] ?? 0; ?></h3>
                            </div>
                            <div class="icon-box bg-primary">
                                <i class="fas fa-check-circle"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="dashboard-card">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h6>Rating</h6>
                                <h3><?php echo number_format($rating_stats['avg_rating'] ?? 0, 1); ?></h3>
                            </div>
                            <div class="icon-box bg-warning">
                                <i class="fas fa-star"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="dashboard-card">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h6>Online Hours</h6>
                                <h3><?php echo $online_hours; ?>h</h3>
                            </div>
                            <div class="icon-box bg-info">
                                <i class="fas fa-clock"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Ride Request -->
            <div class="row mt-4">
                <div class="col-lg-6">
                    <div class="dashboard-card">
                        <h5>New Ride Requests</h5>
                        <div class="ride-requests">
                            <?php if ($pending_rides_result->num_rows > 0): ?>
                                <?php while($request = $pending_rides_result->fetch_assoc()): ?>
                                <div class="ride-request mb-3 p-3 border rounded">
                                    <div class="request-info">
                                        <div class="d-flex justify-content-between mb-3">
                                            <div>
                                                <h6><?php echo $request['first_name'] . ' ' . $request['last_name']; ?></h6>
                                                <p class="mb-1 text-muted"><i class="fas fa-star"></i> 4.8 • 45 rides</p>
                                            </div>
                                            <span class="badge bg-warning">2 min away</span>
                                        </div>
                                        <div class="route-info">
                                            <div class="d-flex align-items-center mb-2">
                                                <i class="fas fa-map-marker-alt text-primary me-2"></i>
                                                <span><?php echo $request['pickup_location']; ?></span>
                                            </div>
                                            <div class="d-flex align-items-center mb-3">
                                                <i class="fas fa-flag-checkered text-success me-2"></i>
                                                <span><?php echo $request['dropoff_location']; ?></span>
                                            </div>
                                        </div>
                                        <div class="ride-details">
                                            <div class="d-flex justify-content-between mb-2">
                                                <span>Distance:</span>
                                                <span><?php echo $request['distance']; ?> km</span>
                                            </div>
                                            <div class="d-flex justify-content-between mb-2">
                                                <span>Estimated Fare:</span>
                                                <span>$<?php echo $request['fare']; ?></span>
                                            </div>
                                            <div class="d-flex justify-content-between mb-3">
                                                <span>Ride Type:</span>
                                                <span><?php echo ucfirst($request['ride_type']); ?></span>
                                            </div>
                                        </div>
                                        <div class="action-buttons">
                                            <form method="POST" class="d-inline">
                                                <input type="hidden" name="ride_id" value="<?php echo $request['id']; ?>">
                                                <button type="submit" name="accept_ride" class="btn btn-success me-2">Accept</button>
                                            </form>
                                            <form method="POST" class="d-inline">
                                                <input type="hidden" name="ride_id" value="<?php echo $request['id']; ?>">
                                                <button type="submit" name="decline_ride" class="btn btn-outline-danger">Decline</button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <p class="text-muted">No new ride requests at the moment.</p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Active Ride -->
                    <?php if ($active_ride): ?>
                    <div class="dashboard-card mt-4">
                        <h5>Active Ride</h5>
                        
                        <!-- Map for Active Ride -->
                        <?php if ($active_ride['pickup_lat'] && $active_ride['pickup_lng']): ?>
                        <div class="tracking-map" id="activeRideMap"></div>
                        <?php endif; ?>
                        
                        <div class="active-ride">
                            <div class="passenger-info d-flex align-items-center mb-3">
                                <img src="https://randomuser.me/api/portraits/women/43.jpg" alt="Passenger" class="rounded-circle me-3" width="60" height="60">
                                <div>
                                    <h6 class="mb-1"><?php echo $active_ride['first_name'] . ' ' . $active_ride['last_name']; ?></h6>
                                    <p class="mb-1 text-muted"><i class="fas fa-star"></i> 4.9 • 120 rides</p>
                                    <p class="mb-0"><i class="fas fa-phone"></i> <?php echo $active_ride['phone']; ?></p>
                                </div>
                            </div>
                            <div class="ride-details">
                                <div class="d-flex justify-content-between mb-2">
                                    <span><i class="fas fa-map-marker-alt text-primary"></i> Pickup</span>
                                    <span><?php echo $active_ride['pickup_location']; ?></span>
                                </div>
                                <div class="d-flex justify-content-between mb-2">
                                    <span><i class="fas fa-flag-checkered text-success"></i> Drop-off</span>
                                    <span><?php echo $active_ride['dropoff_location']; ?></span>
                                </div>
                                <div class="d-flex justify-content-between mb-2">
                                    <span><i class="fas fa-route text-info"></i> Distance</span>
                                    <span><?php echo $active_ride['distance']; ?> km</span>
                                </div>
                                <div class="d-flex justify-content-between mb-3">
                                    <span><i class="fas fa-dollar-sign text-warning"></i> Fare</span>
                                    <span>$<?php echo $active_ride['fare']; ?></span>
                                </div>
                                <div class="d-flex justify-content-between mb-3">
                                    <span><i class="fas fa-clock text-warning"></i> Status</span>
                                    <span class="badge bg-<?php echo $active_ride['status'] == 'in_progress' ? 'primary' : 'info'; ?>">
                                        <?php echo ucfirst(str_replace('_', ' ', $active_ride['status'])); ?>
                                    </span>
                                </div>
                                
                                <!-- Tracking Stats -->
                                <?php if ($active_ride['status'] == 'in_progress'): ?>
                                <div class="tracking-info">
                                    <div class="tracking-stats">
                                        <div class="tracking-stat">
                                            <div class="value"><?php echo number_format($active_ride['distance'] * 0.6, 1); ?></div>
                                            <div class="label">KM to go</div>
                                        </div>
                                        <div class="tracking-stat">
                                            <div class="value"><?php echo round($active_ride['distance'] * 2.5); ?></div>
                                            <div class="label">Est. minutes</div>
                                        </div>
                                        <div class="tracking-stat">
                                            <div class="value">$<?php echo $active_ride['fare']; ?></div>
                                            <div class="label">Fare</div>
                                        </div>
                                    </div>
                                </div>
                                <?php endif; ?>
                                
                                <div class="action-buttons">
                                    <?php if ($active_ride['status'] == 'accepted'): ?>
                                    <form method="POST" class="d-inline">
                                        <input type="hidden" name="ride_id" value="<?php echo $active_ride['id']; ?>">
                                        <button type="submit" name="start_ride" class="btn btn-primary me-2">Start Ride</button>
                                    </form>
                                    <?php endif; ?>
                                    <?php if ($active_ride['status'] == 'in_progress'): ?>
                                    <button type="button" class="btn btn-success me-2" data-bs-toggle="modal" data-bs-target="#completeRideModal">Complete Ride</button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>

                <div class="col-lg-6">
                    <!-- Today's Earnings Breakdown -->
                    <div class="dashboard-card">
                        <h5>Today's Earnings</h5>
                        <div class="earnings-breakdown">
                            <div class="earning-item d-flex justify-content-between mb-3">
                                <div>
                                    <h6 class="mb-1">Ride Fares</h6>
                                    <p class="mb-0 text-muted small"><?php echo $rides_stats['completed_rides'] ?? 0; ?> completed rides</p>
                                </div>
                                <span class="text-success">$<?php echo number_format($earnings['today_earnings'] ?? 0, 2); ?></span>
                            </div>
                            <div class="earning-item d-flex justify-content-between mb-3">
                                <div>
                                    <h6 class="mb-1">Tips</h6>
                                    <p class="mb-0 text-muted small">From <?php echo $rides_stats['completed_rides'] ?? 0; ?> passengers</p>
                                </div>
                                <span class="text-success">$<?php echo number_format(($earnings['today_earnings'] ?? 0) * 0.15, 2); ?></span>
                            </div>
                            <div class="earning-item d-flex justify-content-between mb-3">
                                <div>
                                    <h6 class="mb-1">Bonuses</h6>
                                    <p class="mb-0 text-muted small">Peak hours</p>
                                </div>
                                <span class="text-success">$12.00</span>
                            </div>
                            <hr>
                            <div class="earning-total d-flex justify-content-between">
                                <h6>Total Earnings</h6>
                                <h6 class="text-success">$<?php echo number_format(($earnings['today_earnings'] ?? 0) + ($earnings['today_earnings'] ?? 0) * 0.15 + 12.00, 2); ?></h6>
                            </div>
                        </div>
                    </div>

                    <!-- Recent Ratings -->
                    <div class="dashboard-card mt-4">
                        <h5>Recent Ratings</h5>
                        <div class="recent-ratings">
                            <?php if ($ratings_result->num_rows > 0): ?>
                                <?php while($rating = $ratings_result->fetch_assoc()): ?>
                                <div class="rating-item mb-3 p-3 border rounded">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <h6 class="mb-0"><?php echo $rating['first_name'] . ' ' . $rating['last_name']; ?></h6>
                                        <span class="rating"><i class="fas fa-star"></i> <?php echo $rating['rating']; ?></span>
                                    </div>
                                    <?php if ($rating['comment']): ?>
                                    <p class="mb-2 text-muted small">"<?php echo $rating['comment']; ?>"</p>
                                    <?php endif; ?>
                                    <p class="mb-0 text-muted small"><?php echo date('M j, g:i A', strtotime($rating['created_at'])); ?></p>
                                </div>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <p class="text-muted">No ratings yet.</p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Vehicle Info -->
                    <div class="dashboard-card mt-4">
                        <h5>Vehicle Information</h5>
                        <div class="vehicle-info">
                            <div class="d-flex justify-content-between mb-2">
                                <span>Vehicle Type:</span>
                                <span><?php echo ucfirst($vehicle_info['vehicle_type']); ?></span>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span>License Plate:</span>
                                <span><?php echo $vehicle_info['vehicle_plate']; ?></span>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span>Status:</span>
                                <span class="badge bg-success">Active</span>
                            </div>
                            <div class="mt-3">
                                <a href="driver-vehicle.php" class="btn btn-outline-primary btn-sm">Manage Vehicle</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Complete Ride Modal -->
    <?php if ($active_ride): ?>
    <div class="modal fade rating-modal" id="completeRideModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Complete Ride & Rate Passenger</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form method="POST">
                        <input type="hidden" name="ride_id" value="<?php echo $active_ride['id']; ?>">
                        <div class="mb-4">
                            <h6>Ride Summary</h6>
                            <div class="d-flex justify-content-between">
                                <span>Distance:</span>
                                <span><?php echo $active_ride['distance']; ?> km</span>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span>Fare:</span>
                                <span>$<?php echo $active_ride['fare']; ?></span>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span>Your Earnings:</span>
                                <span class="text-success">$<?php echo number_format($active_ride['fare'] * 0.75, 2); ?></span>
                            </div>
                        </div>
                        <div class="mb-3 text-center">
                            <label class="form-label">Rate Passenger: <?php echo $active_ride['first_name'] . ' ' . $active_ride['last_name']; ?></label>
                            <div class="rating-stars mb-3" id="driverRatingStars">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <span class="star" data-rating="<?php echo $i; ?>">
                                        <i class="far fa-star"></i>
                                    </span>
                                <?php endfor; ?>
                            </div>
                            <input type="hidden" name="driver_rating" id="driverRating" required>
                        </div>
                        <div class="mb-3">
                            <label for="driverComment" class="form-label">Comments (Optional)</label>
                            <textarea class="form-control" id="driverComment" name="driver_comment" rows="3" placeholder="Share your experience with this passenger..."></textarea>
                        </div>
                        <button type="submit" name="complete_ride" class="btn btn-success w-100">Complete Ride & Submit Rating</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- JavaScript Libraries -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Leaflet JS -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    
    <script>
        // Initialize active ride map if there is an active ride with coordinates
        <?php if ($active_ride && $active_ride['pickup_lat'] && $active_ride['pickup_lng']): ?>
        function initActiveRideMap() {
            const pickupLatLng = [<?php echo $active_ride['pickup_lat']; ?>, <?php echo $active_ride['pickup_lng']; ?>];
            const dropoffLatLng = [<?php echo $active_ride['dropoff_lat'] ?? $active_ride['pickup_lat'] + 0.01; ?>, <?php echo $active_ride['dropoff_lng'] ?? $active_ride['pickup_lng'] + 0.01; ?>];
            
            const map = L.map('activeRideMap').setView(pickupLatLng, 13);
            
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '© OpenStreetMap contributors'
            }).addTo(map);

            // Add pickup marker
            L.marker(pickupLatLng, {
                icon: L.divIcon({
                    html: '<div style="background-color: #007bff; width: 20px; height: 20px; border-radius: 50%; border: 3px solid white; box-shadow: 0 2px 5px rgba(0,0,0,0.3);"></div>',
                    className: 'custom-marker',
                    iconSize: [20, 20],
                    iconAnchor: [10, 10]
                })
            }).addTo(map).bindPopup('Pickup Location');

            // Add dropoff marker if available
            if (<?php echo $active_ride['dropoff_lat'] ? 'true' : 'false'; ?>) {
                L.marker(dropoffLatLng, {
                    icon: L.divIcon({
                        html: '<div style="background-color: #28a745; width: 20px; height: 20px; border-radius: 50%; border: 3px solid white; box-shadow: 0 2px 5px rgba(0,0,0,0.3);"></div>',
                        className: 'custom-marker',
                        iconSize: [20, 20],
                        iconAnchor: [10, 10]
                    })
                }).addTo(map).bindPopup('Drop-off Location');

                // Draw route
                L.polyline([pickupLatLng, dropoffLatLng], {
                    color: '#007bff',
                    weight: 4,
                    opacity: 0.7
                }).addTo(map);

                // Fit map to show both points
                const bounds = L.latLngBounds([pickupLatLng, dropoffLatLng]);
                map.fitBounds(bounds, { padding: [20, 20] });
            } else {
                map.setView(pickupLatLng, 15);
            }

            // Add current location marker (simulated)
            const currentLocation = [pickupLatLng[0] + 0.005, pickupLatLng[1] + 0.005];
            L.marker(currentLocation, {
                icon: L.divIcon({
                    html: '<div style="background-color: #ffc107; width: 15px; height: 15px; border-radius: 50%; border: 2px solid white; box-shadow: 0 2px 5px rgba(0,0,0,0.3);"></div>',
                    className: 'custom-marker',
                    iconSize: [15, 15],
                    iconAnchor: [7.5, 7.5]
                })
            }).addTo(map).bindPopup('Your Location');
        }

        document.addEventListener('DOMContentLoaded', function() {
            initActiveRideMap();
        });
        <?php endif; ?>

        // Rating stars functionality for driver rating
        document.addEventListener('DOMContentLoaded', function() {
            const driverRatingStars = document.getElementById('driverRatingStars');
            if (driverRatingStars) {
                driverRatingStars.querySelectorAll('.star').forEach(star => {
                    star.addEventListener('click', function() {
                        const rating = this.getAttribute('data-rating');
                        document.getElementById('driverRating').value = rating;
                        
                        // Update star display
                        driverRatingStars.querySelectorAll('.star').forEach(s => {
                            const starIndex = s.getAttribute('data-rating');
                            const icon = s.querySelector('i');
                            if (starIndex <= rating) {
                                icon.className = 'fas fa-star';
                            } else {
                                icon.className = 'far fa-star';
                            }
                        });
                    });
                });
            }
        });
    </script>
</body>
</html>