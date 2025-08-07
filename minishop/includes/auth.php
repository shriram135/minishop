<?php
if (!isset($_SESSION)) {
    session_start();
}

// Redirect to login if user is not authenticated
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role'])) {
    header('Location: ../index.php');
    exit();
}
?>
