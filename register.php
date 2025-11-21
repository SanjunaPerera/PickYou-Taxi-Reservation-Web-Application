<?php
include 'config.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $user_type = $_POST['user_type'];
    $first_name = $_POST['first_name'];
    $last_name = $_POST['last_name'];
    $email = $_POST['email'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $phone = $_POST['phone'];
    
    $conn = getDBConnection();
    
    if ($user_type == 'passenger') {
        // Register passenger
        $stmt = $conn->prepare("INSERT INTO users (first_name, last_name, email, password, phone) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssss", $first_name, $last_name, $email, $password, $phone);
    } else {
        // Register driver
        $license_number = $_POST['license_number'];
        $vehicle_type = $_POST['vehicle_type'];
        $vehicle_plate = $_POST['vehicle_plate'];
        
        $stmt = $conn->prepare("INSERT INTO drivers (first_name, last_name, email, password, phone, license_number, vehicle_type, vehicle_plate) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssssss", $first_name, $last_name, $email, $password, $phone, $license_number, $vehicle_type, $vehicle_plate);
    }
    
    if ($stmt->execute()) {
        $success = "Registration successful! Please login.";
        header("Location: login.php?success=" . urlencode($success));
        exit();
    } else {
        $error = "Registration failed. Please try again.";
    }
    
    $stmt->close();
    $conn->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - PickYou Taxi Service</title>
    <link rel="icon" href="https://www.codewithfaraz.com/tools/placeholder?size=32x32&bgColor=005a9c&textColor=f8f9fa&text=PY" type="image/png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&family=Inter:wght@300;400;500&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" />
    <link rel="stylesheet" href="css/auth.css">
</head>
<body>
    <div class="auth-container">
        <div class="auth-card">
            <div class="text-center mb-4">
                <a href="index.php" class="navbar-brand auth-logo"><i class="fas fa-car"></i> PickYou</a>
                <h2 class="mt-3">Create Your Account</h2>
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
            </div>
            
            <div class="auth-tabs">
                <div class="auth-tab active" data-tab="passengerReg">Passenger</div>
                <div class="auth-tab" data-tab="driverReg">Driver</div>
            </div>
            
            <form class="auth-form active" id="passengerRegisterForm" method="POST">
                <input type="hidden" name="user_type" value="passenger">
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="passengerFirstName" class="form-label">First Name</label>
                            <input type="text" class="form-control" id="passengerFirstName" name="first_name" required>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="passengerLastName" class="form-label">Last Name</label>
                            <input type="text" class="form-control" id="passengerLastName" name="last_name" required>
                        </div>
                    </div>
                </div>
                <div class="mb-3">
                    <label for="passengerRegEmail" class="form-label">Email Address</label>
                    <input type="email" class="form-control" id="passengerRegEmail" name="email" required>
                </div>
                <div class="mb-3">
                    <label for="passengerRegPassword" class="form-label">Password</label>
                    <input type="password" class="form-control" id="passengerRegPassword" name="password" required>
                </div>
                <div class="mb-3">
                    <label for="passengerConfirmPassword" class="form-label">Confirm Password</label>
                    <input type="password" class="form-control" id="passengerConfirmPassword" name="confirm_password" required>
                </div>
                <div class="mb-3">
                    <label for="passengerPhone" class="form-label">Phone Number</label>
                    <input type="tel" class="form-control" id="passengerPhone" name="phone" required>
                </div>
                <div class="mb-3 form-check">
                    <input type="checkbox" class="form-check-input" id="agreeTerms" name="agree_terms" required>
                    <label class="form-check-label" for="agreeTerms">I agree to the <a href="#">Terms of Service</a> and <a href="#">Privacy Policy</a></label>
                </div>
                <button type="submit" class="btn btn-premium w-100">Create Account</button>
                <div class="text-center mt-3">
                    <p>Already have an account? <a href="login.php">Login</a></p>
                </div>
            </form>
            
            <form class="auth-form" id="driverRegisterForm" method="POST">
                <input type="hidden" name="user_type" value="driver">
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="driverFirstName" class="form-label">First Name</label>
                            <input type="text" class="form-control" id="driverFirstName" name="first_name" required>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="driverLastName" class="form-label">Last Name</label>
                            <input type="text" class="form-control" id="driverLastName" name="last_name" required>
                        </div>
                    </div>
                </div>
                <div class="mb-3">
                    <label for="driverRegEmail" class="form-label">Email Address</label>
                    <input type="email" class="form-control" id="driverRegEmail" name="email" required>
                </div>
                <div class="mb-3">
                    <label for="driverRegPassword" class="form-label">Password</label>
                    <input type="password" class="form-control" id="driverRegPassword" name="password" required>
                </div>
                <div class="mb-3">
                    <label for="driverConfirmPassword" class="form-label">Confirm Password</label>
                    <input type="password" class="form-control" id="driverConfirmPassword" name="confirm_password" required>
                </div>
                <div class="mb-3">
                    <label for="driverPhone" class="form-label">Phone Number</label>
                    <input type="tel" class="form-control" id="driverPhone" name="phone" required>
                </div>
                <div class="mb-3">
                    <label for="driverLicense" class="form-label">Driver's License Number</label>
                    <input type="text" class="form-control" id="driverLicense" name="license_number" required>
                </div>
                <div class="mb-3">
                    <label for="vehicleType" class="form-label">Vehicle Type</label>
                    <select class="form-control" id="vehicleType" name="vehicle_type" required>
                        <option value="">Select Vehicle Type</option>
                        <option value="economy">Economy</option>
                        <option value="comfort">Comfort</option>
                        <option value="premium">Premium</option>
                        <option value="suv">SUV</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label for="vehiclePlate" class="form-label">Vehicle License Plate</label>
                    <input type="text" class="form-control" id="vehiclePlate" name="vehicle_plate" required>
                </div>
                <div class="mb-3 form-check">
                    <input type="checkbox" class="form-check-input" id="driverAgreeTerms" name="agree_terms" required>
                    <label class="form-check-label" for="driverAgreeTerms">I agree to the <a href="#">Terms of Service</a> and <a href="#">Privacy Policy</a></label>
                </div>
                <button type="submit" class="btn btn-premium w-100">Create Account</button>
                <div class="text-center mt-3">
                    <p>Already have an account? <a href="login.php">Login</a></p>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/auth.js"></script>
</body>
</html>