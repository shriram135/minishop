<?php
session_start();
// Clear cart and original_stock session variables on logout
if (isset($_SESSION['cart'])) {
    unset($_SESSION['cart']);
}
if (isset($_SESSION['original_stock'])) {
    unset($_SESSION['original_stock']);
}
session_unset();
session_destroy();
header("Location: index.php");
exit;
?>