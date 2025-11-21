<?php
include 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'admin') {
    header("Location: login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $driver_id = $_POST['driver_id'];
    
    $conn = getDBConnection();
    
    if (isset($_POST['approve'])) {
        $stmt = $conn->prepare("UPDATE drivers SET status = 'active' WHERE id = ?");
        $stmt->bind_param("i", $driver_id);
        $stmt->execute();
        $stmt->close();
        $_SESSION['success'] = "Driver approved successfully!";
    } elseif (isset($_POST['reject'])) {
        $stmt = $conn->prepare("UPDATE drivers SET status = 'inactive' WHERE id = ?");
        $stmt->bind_param("i", $driver_id);
        $stmt->execute();
        $stmt->close();
        $_SESSION['success'] = "Driver rejected successfully!";
    }
    
    $conn->close();
    
    header("Location: admin-dashboard.php");
    exit();
}
?>