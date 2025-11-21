<?php
include 'config.php';

// Destroy all session data
session_destroy();

// Redirect to login page
header("Location: Index.php");
exit();
?>