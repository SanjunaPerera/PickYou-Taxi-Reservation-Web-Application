<?php
include 'config.php';

// Check if user is logged in as passenger
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'passenger') {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Handle ride booking
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['book_ride'])) {
        $pickup = $_POST['pickup'];
        $dropoff = $_POST['dropoff'];
        $pickup_lat = $_POST['pickup_lat'];
        $pickup_lng = $_POST['pickup_lng'];
        $dropoff_lat = $_POST['dropoff_lat'];
        $dropoff_lng = $_POST['dropoff_lng'];
        $ride_type = $_POST['ride_type'];
        $payment_method = $_POST['payment_method'];
        
        // Calculate distance using Haversine formula
        if ($pickup_lat && $pickup_lng && $dropoff_lat && $dropoff_lng) {
            $distance = calculateDistance($pickup_lat, $pickup_lng, $dropoff_lat, $dropoff_lng);
        } else {
            $distance = rand(2, 15) + (rand(0, 9) / 10); // Fallback random distance
        }
        
        $base_fare = 0;
        switch ($ride_type) {
            case 'economy': $base_fare = 2.5; break;
            case 'comfort': $base_fare = 3.5; break;
            case 'premium': $base_fare = 5.0; break;
            case 'suv': $base_fare = 4.5; break;
        }
        
        $fare = round($base_fare * $distance, 2);
        
        $conn = getDBConnection();
        $stmt = $conn->prepare("INSERT INTO rides (user_id, pickup_location, dropoff_location, pickup_lat, pickup_lng, dropoff_lat, dropoff_lng, ride_type, distance, actual_distance, fare, payment_method) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("isssssssddds", $user_id, $pickup, $dropoff, $pickup_lat, $pickup_lng, $dropoff_lat, $dropoff_lng, $ride_type, $distance, $distance, $fare, $payment_method);
        
        if ($stmt->execute()) {
            $booking_success = "Ride booked successfully! Waiting for driver assignment.";
        } else {
            $booking_error = "Failed to book ride. Please try again.";
        }
        
        $stmt->close();
        $conn->close();
    }
    
    // Handle rating submission
    if (isset($_POST['submit_rating'])) {
        $ride_id = $_POST['ride_id'];
        $rating = $_POST['rating'];
        $comment = $_POST['comment'];
        
        $conn = getDBConnection();
        
        // Get driver_id from the ride
        $stmt = $conn->prepare("SELECT driver_id FROM rides WHERE id = ? AND user_id = ?");
        $stmt->bind_param("ii", $ride_id, $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $ride = $result->fetch_assoc();
        $stmt->close();
        
        if ($ride && $ride['driver_id']) {
            $stmt = $conn->prepare("INSERT INTO ratings (ride_id, user_id, driver_id, rating, comment) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("iiids", $ride_id, $user_id, $ride['driver_id'], $rating, $comment);
            
            if ($stmt->execute()) {
                $rating_success = "Thank you for your rating!";
            } else {
                $rating_error = "Failed to submit rating. Please try again.";
            }
            $stmt->close();
        }
        $conn->close();
    }
}

// Get user statistics
$conn = getDBConnection();

// Get total rides and total spent
$stats_stmt = $conn->prepare("
    SELECT 
        COUNT(*) as total_rides,
        SUM(fare) as total_spent
    FROM rides 
    WHERE user_id = ? AND status = 'completed'
");
$stats_stmt->bind_param("i", $user_id);
$stats_stmt->execute();
$stats_result = $stats_stmt->get_result();
$stats = $stats_result->fetch_assoc();
$stats_stmt->close();

// Get average rating separately
$rating_stmt = $conn->prepare("
    SELECT AVG(r.rating) as avg_rating 
    FROM ratings r 
    JOIN rides rd ON r.ride_id = rd.id 
    WHERE rd.user_id = ?
");
$rating_stmt->bind_param("i", $user_id);
$rating_stmt->execute();
$rating_result = $rating_stmt->get_result();
$rating_stats = $rating_result->fetch_assoc();
$rating_stmt->close();

// Combine the results
$stats['avg_rating'] = $rating_stats['avg_rating'] ?? 0;

// Get monthly rides
$monthly_stmt = $conn->prepare("
    SELECT COUNT(*) as monthly_rides 
    FROM rides 
    WHERE user_id = ? AND status = 'completed' AND MONTH(created_at) = MONTH(CURRENT_DATE())
");
$monthly_stmt->bind_param("i", $user_id);
$monthly_stmt->execute();
$monthly_result = $monthly_stmt->get_result();
$monthly_stats = $monthly_result->fetch_assoc();
$monthly_stmt->close();

// Get active ride
$active_ride_stmt = $conn->prepare("
    SELECT r.*, d.first_name, d.last_name, d.vehicle_type, d.vehicle_plate 
    FROM rides r 
    LEFT JOIN drivers d ON r.driver_id = d.id 
    WHERE r.user_id = ? AND r.status IN ('accepted', 'in_progress')
    ORDER BY r.created_at DESC LIMIT 1
");
$active_ride_stmt->bind_param("i", $user_id);
$active_ride_stmt->execute();
$active_ride_result = $active_ride_stmt->get_result();
$active_ride = $active_ride_result->fetch_assoc();
$active_ride_stmt->close();

// Get recent rides
$recent_rides_stmt = $conn->prepare("
    SELECT r.*, d.first_name, d.last_name 
    FROM rides r 
    LEFT JOIN drivers d ON r.driver_id = d.id 
    WHERE r.user_id = ? 
    ORDER BY r.created_at DESC 
    LIMIT 5
");
$recent_rides_stmt->bind_param("i", $user_id);
$recent_rides_stmt->execute();
$recent_rides_result = $recent_rides_stmt->get_result();
$recent_rides_stmt->close();

$conn->close();

// Function to calculate distance between two coordinates
function calculateDistance($lat1, $lon1, $lat2, $lon2) {
    $earth_radius = 6371; // Earth radius in kilometers
    
    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);
    
    $a = sin($dLat/2) * sin($dLat/2) + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon/2) * sin($dLon/2);
    $c = 2 * asin(sqrt($a));
    $distance = $earth_radius * $c;
    
    return round($distance, 2);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Dashboard - PickYou</title>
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
                <p class="text-muted small">Customer Dashboard</p>
            </div>
            <ul class="nav flex-column">
                <li class="nav-item">
                    <a class="nav-link active" href="customer-dashboard.php">
                        <i class="fas fa-home"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="customer-ride-history.php">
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
            <!-- Header -->
            <div class="dashboard-header">
                <h4>Welcome back, <?php echo $_SESSION['user_name']; ?>!</h4>
                <div class="user-info">
                    <span class="me-3"><i class="fas fa-bell"></i></span>
                    <a href="customer-profile.php" style="text-decoration: none;">
                        <img src="https://randomuser.me/api/portraits/men/32.jpg" alt="User" class="rounded-circle" width="40" height="40">
                    </a>
                </div>
            </div>

            <!-- Quick Stats -->
            <div class="row">
                <div class="col-md-3">
                    <div class="dashboard-card">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h6>Total Rides</h6>
                                <h3><?php echo $stats['total_rides'] ?? 0; ?></h3>
                            </div>
                            <div class="icon-box bg-primary">
                                <i class="fas fa-car"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="dashboard-card">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h6>This Month</h6>
                                <h3><?php echo $monthly_stats['monthly_rides'] ?? 0; ?></h3>
                            </div>
                            <div class="icon-box bg-success">
                                <i class="fas fa-calendar"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="dashboard-card">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h6>Total Spent</h6>
                                <h3>$<?php echo number_format($stats['total_spent'] ?? 0, 2); ?></h3>
                            </div>
                            <div class="icon-box bg-warning">
                                <i class="fas fa-dollar-sign"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="dashboard-card">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h6>Rating</h6>
                                <h3><?php echo number_format($stats['avg_rating'] ?? 0, 1); ?></h3>
                            </div>
                            <div class="icon-box bg-info">
                                <i class="fas fa-star"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Book Ride Section -->
            <div class="row mt-4">
                <div class="col-lg-8">
                    <div class="dashboard-card">
                        <h5>Book a New Ride</h5>
                        <?php if (isset($booking_success)): ?>
                            <div class="alert alert-success"><?php echo $booking_success; ?></div>
                        <?php endif; ?>
                        <?php if (isset($booking_error)): ?>
                            <div class="alert alert-danger"><?php echo $booking_error; ?></div>
                        <?php endif; ?>
                        
                        <!-- Map for Location Selection -->
                        <div class="booking-map" id="bookingMap"></div>
                        
                        <form method="POST" id="rideBookingForm">
                            <input type="hidden" name="book_ride" value="1">
                            <input type="hidden" id="pickup_lat" name="pickup_lat">
                            <input type="hidden" id="pickup_lng" name="pickup_lng">
                            <input type="hidden" id="dropoff_lat" name="dropoff_lat">
                            <input type="hidden" id="dropoff_lng" name="dropoff_lng">
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="pickup" class="form-label">Pickup Location</label>
                                        <div class="location-search">
                                            <input type="text" class="form-control" id="pickup" name="pickup" placeholder="Enter pickup location or click on map" required>
                                            <i class="fas fa-search search-icon"></i>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="dropoff" class="form-label">Drop-off Location</label>
                                        <div class="location-search">
                                            <input type="text" class="form-control" id="dropoff" name="dropoff" placeholder="Enter drop-off location or click on map" required>
                                            <i class="fas fa-search search-icon"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="rideType" class="form-label">Ride Type</label>
                                        <select class="form-control" id="rideType" name="ride_type" required>
                                            <option value="">Select ride type</option>
                                            <option value="economy">Economy</option>
                                            <option value="comfort">Comfort</option>
                                            <option value="premium">Premium</option>
                                            <option value="suv">SUV</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="payment" class="form-label">Payment Method</label>
                                        <select class="form-control" id="payment" name="payment_method" required>
                                            <option value="cash">Cash</option>
                                            <option value="card">Credit Card</option>
                                            <option value="paypal">PayPal</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-12">
                                    <div class="mb-3">
                                        <div id="distanceInfo" class="alert alert-info" style="display: none;">
                                            <strong>Distance:</strong> <span id="distanceValue">0</span> km | 
                                            <strong>Estimated Fare:</strong> $<span id="fareValue">0.00</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-premium">Book Ride</button>
                        </form>
                    </div>

                    <!-- Active Ride -->
                    <?php if ($active_ride): ?>
                    <div class="dashboard-card mt-4">
                        <h5>Active Ride</h5>
                        <div class="active-ride">
                            <?php if ($active_ride['driver_id']): ?>
                            <div class="driver-info d-flex align-items-center mb-3">
                                <img src="https://randomuser.me/api/portraits/men/46.jpg" alt="Driver" class="rounded-circle me-3" width="60" height="60">
                                <div>
                                    <h6 class="mb-1"><?php echo $active_ride['first_name'] . ' ' . $active_ride['last_name']; ?></h6>
                                    <p class="mb-1 text-muted"><i class="fas fa-car"></i> <?php echo ucfirst($active_ride['vehicle_type']); ?> • <?php echo $active_ride['vehicle_plate']; ?></p>
                                    <p class="mb-0 rating"><i class="fas fa-star"></i> 4.9</p>
                                </div>
                            </div>
                            <?php else: ?>
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle"></i> Waiting for driver assignment...
                            </div>
                            <?php endif; ?>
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
                                <div class="d-flex justify-content-between mb-2">
                                    <span><i class="fas fa-dollar-sign text-warning"></i> Fare</span>
                                    <span>$<?php echo $active_ride['fare']; ?></span>
                                </div>
                                <div class="d-flex justify-content-between mb-2">
                                    <span><i class="fas fa-clock text-warning"></i> Status</span>
                                    <span class="badge bg-<?php 
                                        switch($active_ride['status']) {
                                            case 'pending': echo 'warning'; break;
                                            case 'accepted': echo 'info'; break;
                                            case 'in_progress': echo 'primary'; break;
                                            case 'completed': echo 'success'; break;
                                            case 'cancelled': echo 'danger'; break;
                                            default: echo 'secondary';
                                        }
                                    ?>"><?php echo ucfirst(str_replace('_', ' ', $active_ride['status'])); ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>

                <div class="col-lg-4">
                    <!-- Recent Rides -->
                    <div class="dashboard-card">
                        <h5>Recent Rides</h5>
                        <div class="recent-rides">
                            <?php if ($recent_rides_result->num_rows > 0): ?>
                                <?php while($ride = $recent_rides_result->fetch_assoc()): ?>
                                <div class="ride-item mb-3 p-3 border rounded">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h6 class="mb-1"><?php echo $ride['pickup_location']; ?> to <?php echo $ride['dropoff_location']; ?></h6>
                                            <p class="mb-0 text-muted small"><?php echo date('M j, g:i A', strtotime($ride['created_at'])); ?></p>
                                        </div>
                                        <span class="badge bg-<?php 
                                            switch($ride['status']) {
                                                case 'completed': echo 'success'; break;
                                                case 'cancelled': echo 'danger'; break;
                                                default: echo 'warning';
                                            }
                                        ?>"><?php echo ucfirst($ride['status']); ?></span>
                                    </div>
                                    <div class="d-flex justify-content-between mt-2">
                                        <span>$<?php echo $ride['fare']; ?></span>
                                        <?php if ($ride['status'] == 'completed'): ?>
                                        <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#rateModal<?php echo $ride['id']; ?>">Rate</button>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <!-- Rating Modal -->
                                <div class="modal fade rating-modal" id="rateModal<?php echo $ride['id']; ?>" tabindex="-1">
                                    <div class="modal-dialog">
                                        <div class="modal-content">
                                            <div class="modal-header">
                                                <h5 class="modal-title">Rate Your Ride</h5>
                                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body">
                                                <form method="POST">
                                                    <input type="hidden" name="ride_id" value="<?php echo $ride['id']; ?>">
                                                    <div class="mb-3 text-center">
                                                        <label class="form-label">How was your ride?</label>
                                                        <div class="rating-stars mb-3">
                                                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                                                <span class="star" data-rating="<?php echo $i; ?>">
                                                                    <i class="far fa-star"></i>
                                                                </span>
                                                            <?php endfor; ?>
                                                        </div>
                                                        <input type="hidden" name="rating" id="rating<?php echo $ride['id']; ?>" required>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label for="comment<?php echo $ride['id']; ?>" class="form-label">Comments (Optional)</label>
                                                        <textarea class="form-control" id="comment<?php echo $ride['id']; ?>" name="comment" rows="3" placeholder="Share your experience..."></textarea>
                                                    </div>
                                                    <button type="submit" name="submit_rating" class="btn btn-premium w-100">Submit Rating</button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <p class="text-muted">No recent rides found.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- JavaScript Libraries -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Leaflet JS -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    
    <script>
        // Initialize the map
        let map, pickupMarker, dropoffMarker;
        let pickupLatLng = null;
        let dropoffLatLng = null;

        function initMap() {
            // Default center (you can set this to user's current location)
            const defaultCenter = [6.9271, 79.8612]; // Colombo, Sri Lanka
            
            map = L.map('bookingMap').setView(defaultCenter, 13);
            
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '© OpenStreetMap contributors'
            }).addTo(map);

            // Try to get user's current location
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(
                    function(position) {
                        const userLocation = [position.coords.latitude, position.coords.longitude];
                        map.setView(userLocation, 15);
                        
                        // Set pickup location to current location
                        pickupLatLng = userLocation;
                        setPickupLocation(userLocation);
                        
                        // Add marker for current location
                        L.marker(userLocation)
                            .addTo(map)
                            .bindPopup('Your current location')
                            .openPopup();
                    },
                    function(error) {
                        console.log('Geolocation error:', error);
                        // Use default center if geolocation fails
                        pickupLatLng = defaultCenter;
                        setPickupLocation(defaultCenter);
                    }
                );
            }

            // Add click event to map
            map.on('click', function(e) {
                const clickedLatLng = [e.latlng.lat, e.latlng.lng];
                
                // Determine if this should be pickup or dropoff
                if (!pickupLatLng) {
                    setPickupLocation(clickedLatLng);
                } else if (!dropoffLatLng) {
                    setDropoffLocation(clickedLatLng);
                } else {
                    // If both are set, clear dropoff and set new one
                    setDropoffLocation(clickedLatLng);
                }
                
                calculateDistanceAndFare();
            });
        }

        function setPickupLocation(latLng) {
            pickupLatLng = latLng;
            document.getElementById('pickup_lat').value = latLng[0];
            document.getElementById('pickup_lng').value = latLng[1];
            
            // Reverse geocode to get address
            reverseGeocode(latLng[0], latLng[1], 'pickup');
            
            // Update marker
            if (pickupMarker) {
                map.removeLayer(pickupMarker);
            }
            pickupMarker = L.marker(latLng, {icon: createCustomIcon('pickup')})
                .addTo(map)
                .bindPopup('Pickup Location');
        }

        function setDropoffLocation(latLng) {
            dropoffLatLng = latLng;
            document.getElementById('dropoff_lat').value = latLng[0];
            document.getElementById('dropoff_lng').value = latLng[1];
            
            // Reverse geocode to get address
            reverseGeocode(latLng[0], latLng[1], 'dropoff');
            
            // Update marker
            if (dropoffMarker) {
                map.removeLayer(dropoffMarker);
            }
            dropoffMarker = L.marker(latLng, {icon: createCustomIcon('dropoff')})
                .addTo(map)
                .bindPopup('Drop-off Location');
            
            // Draw route if both points are set
            if (pickupLatLng && dropoffLatLng) {
                drawRoute();
            }
        }

        function createCustomIcon(type) {
            const color = type === 'pickup' ? '#007bff' : '#28a745';
            const html = `<div style="background-color: ${color}; width: 20px; height: 20px; border-radius: 50%; border: 3px solid white; box-shadow: 0 2px 5px rgba(0,0,0,0.3);"></div>`;
            return L.divIcon({
                html: html,
                className: 'custom-marker',
                iconSize: [20, 20],
                iconAnchor: [10, 10]
            });
        }

        function reverseGeocode(lat, lng, type) {
            // Using OpenStreetMap Nominatim for reverse geocoding
            fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lng}`)
                .then(response => response.json())
                .then(data => {
                    const address = data.display_name;
                    if (type === 'pickup') {
                        document.getElementById('pickup').value = address;
                    } else {
                        document.getElementById('dropoff').value = address;
                    }
                })
                .catch(error => {
                    console.log('Geocoding error:', error);
                });
        }

        function calculateDistanceAndFare() {
            if (!pickupLatLng || !dropoffLatLng) return;
            
            // Calculate distance using Haversine formula
            const distance = calculateHaversineDistance(pickupLatLng, dropoffLatLng);
            const rideType = document.getElementById('rideType').value;
            
            if (rideType) {
                const baseFare = getBaseFare(rideType);
                const fare = (baseFare * distance).toFixed(2);
                
                document.getElementById('distanceValue').textContent = distance.toFixed(2);
                document.getElementById('fareValue').textContent = fare;
                document.getElementById('distanceInfo').style.display = 'block';
            }
        }

        function calculateHaversineDistance(latLng1, latLng2) {
            const R = 6371; // Earth radius in km
            const dLat = (latLng2[0] - latLng1[0]) * Math.PI / 180;
            const dLon = (latLng2[1] - latLng1[1]) * Math.PI / 180;
            const a = 
                Math.sin(dLat/2) * Math.sin(dLat/2) +
                Math.cos(latLng1[0] * Math.PI / 180) * Math.cos(latLng2[0] * Math.PI / 180) * 
                Math.sin(dLon/2) * Math.sin(dLon/2);
            const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));
            return R * c;
        }

        function getBaseFare(rideType) {
            switch(rideType) {
                case 'economy': return 2.5;
                case 'comfort': return 3.5;
                case 'premium': return 5.0;
                case 'suv': return 4.5;
                default: return 0;
            }
        }

        function drawRoute() {
            // In a real implementation, you would use a routing service
            // For demo purposes, we'll just draw a straight line
            if (window.routeLine) {
                map.removeLayer(window.routeLine);
            }
            
            window.routeLine = L.polyline([pickupLatLng, dropoffLatLng], {
                color: '#007bff',
                weight: 4,
                opacity: 0.7
            }).addTo(map);
            
            // Fit map to show both points
            const bounds = L.latLngBounds([pickupLatLng, dropoffLatLng]);
            map.fitBounds(bounds, { padding: [20, 20] });
        }

        // Initialize map when page loads
        document.addEventListener('DOMContentLoaded', function() {
            initMap();
            
            // Add event listeners for ride type changes
            document.getElementById('rideType').addEventListener('change', calculateDistanceAndFare);
            
            // Rating stars functionality
            document.querySelectorAll('.rating-stars').forEach(starsContainer => {
                starsContainer.querySelectorAll('.star').forEach(star => {
                    star.addEventListener('click', function() {
                        const rating = this.getAttribute('data-rating');
                        const modal = this.closest('.modal');
                        const ratingInput = modal.querySelector('input[name="rating"]');
                        ratingInput.value = rating;
                        
                        // Update star display
                        starsContainer.querySelectorAll('.star').forEach(s => {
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
            });
        });
    </script>
</body>
</html>