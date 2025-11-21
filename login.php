<?php
include 'config.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $user_type = $_POST['user_type'];
    $email = $_POST['email'];
    $password = $_POST['password'];
    
    $conn = getDBConnection();
    
    if ($user_type == 'passenger') {
        $stmt = $conn->prepare("SELECT id, first_name, last_name, password FROM users WHERE email = ?");
    } elseif ($user_type == 'driver') {
        $stmt = $conn->prepare("SELECT id, first_name, last_name, password, status FROM drivers WHERE email = ?");
    } else {
        $stmt = $conn->prepare("SELECT id, name, password FROM admins WHERE email = ?");
    }
    
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows == 1) {
        $user = $result->fetch_assoc();
        
        if (password_verify($password, $user['password'])) {
            if ($user_type == 'driver' && $user['status'] != 'active') {
                $error = "Your driver account is pending approval.";
            } else {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_type'] = $user_type;
                $_SESSION['user_name'] = $user['first_name'] . ' ' . $user['last_name'];
                
                if ($user_type == 'passenger') {
                    header("Location: customer-dashboard.php");
                } elseif ($user_type == 'driver') {
                    header("Location: driver-dashboard.php");
                } else {
                    header("Location: admin-dashboard.php");
                }
                exit();
            }
        } else {
            $error = "Invalid email or password.";
        }
    } else {
        $error = "Invalid email or password.";
    }
    
    $stmt->close();
    $conn->close();
}

if (isset($_GET['success'])) {
    $success = $_GET['success'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - PickYou Taxi Service</title>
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
                <h2 class="mt-3">Login to Your Account</h2>
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                <?php if (isset($success)): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>
            </div>
            
            <div class="auth-tabs">
                <div class="auth-tab active" data-tab="passenger">Passenger</div>
                <div class="auth-tab" data-tab="driver">Driver</div>
                <div class="auth-tab" data-tab="admin">Admin</div>
            </div>
            
            <form class="auth-form active" id="passengerLoginForm" method="POST">
                <input type="hidden" name="user_type" value="passenger">
                <div class="mb-3">
                    <label for="passengerEmail" class="form-label">Email Address</label>
                    <input type="email" class="form-control" id="passengerEmail" name="email" required>
                </div>
                <div class="mb-3">
                    <label for="passengerPassword" class="form-label">Password</label>
                    <input type="password" class="form-control" id="passengerPassword" name="password" required>
                </div>
                <div class="mb-3 form-check">
                    <input type="checkbox" class="form-check-input" id="rememberMe" name="remember_me">
                    <label class="form-check-label" for="rememberMe">Remember me</label>
                </div>
                <button type="submit" class="btn btn-premium w-100 mb-3">Login</button>
                <div class="text-center">
                    <a href="#" id="forgotPassword">Forgot Password?</a>
                </div>
                <div class="text-center mt-3">
                    <p>Don't have an account? <a href="register.php">Sign Up</a></p>
                </div>
            </form>
            
            <form class="auth-form" id="driverLoginForm" method="POST">
                <input type="hidden" name="user_type" value="driver">
                <div class="mb-3">
                    <label for="driverEmail" class="form-label">Email Address</label>
                    <input type="email" class="form-control" id="driverEmail" name="email" required>
                </div>
                <div class="mb-3">
                    <label for="driverPassword" class="form-label">Password</label>
                    <input type="password" class="form-control" id="driverPassword" name="password" required>
                </div>
                <div class="mb-3 form-check">
                    <input type="checkbox" class="form-check-input" id="rememberDriver" name="remember_me">
                    <label class="form-check-label" for="rememberDriver">Remember me</label>
                </div>
                <button type="submit" class="btn btn-premium w-100 mb-3">Login</button>
                <div class="text-center">
                    <a href="#" id="forgotDriverPassword">Forgot Password?</a>
                </div>
                <div class="text-center mt-3">
                    <p>Don't have an account? <a href="register.php">Sign Up</a></p>
                </div>
            </form>
            
            <form class="auth-form" id="adminLoginForm" method="POST">
                <input type="hidden" name="user_type" value="admin">
                <div class="mb-3">
                    <label for="adminEmail" class="form-label">Admin Email</label>
                    <input type="email" class="form-control" id="adminEmail" name="email" required>
                </div>
                <div class="mb-3">
                    <label for="adminPassword" class="form-label">Password</label>
                    <input type="password" class="form-control" id="adminPassword" name="password" required>
                </div>
                <button type="submit" class="btn btn-premium w-100">Login</button>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/auth.js"></script>
</body>
</html>