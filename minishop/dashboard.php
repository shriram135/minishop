<?php
session_start();

// Not logged in? Redirect to login
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role'])) {
    header("Location: index.php");
    exit;
}

// Role-based redirection
if ($_SESSION['role'] === 'admin') {
    header("Location: admin/admin_home.php");
} elseif ($_SESSION['role'] === 'customer') {
    header("Location: customer/customer_home.php");
} else {
    // Invalid role fallback
    echo "Unknown role. Please contact support.";
}
exit;
?>