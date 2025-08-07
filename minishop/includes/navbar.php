<?php
if (!isset($_SESSION)) {
    session_start();
}
?>

<link rel="stylesheet" href="/assets/style.css">

<nav class="navbar">
    <div class="nav-left">
        <h3>🛍️ Mini Shop</h3>
    </div>

    <div class="nav-right">
        <?php if (isset($_SESSION['role'])) : ?>
            <?php if ($_SESSION['role'] === 'admin') : ?>
                <a href="/admin/admin_home.php">Admin Home</a>
                <a href="/admin/add_product.php">Add Product</a>
                <a href="/admin/update_stock.php">Update Stock</a>
            <?php elseif ($_SESSION['role'] === 'customer') : ?>
                <a href="/customer/customer_home.php">Shop</a>
                <a href="/customer/cart.php">My Cart</a>
                <a href="/customer/pay.php">Checkout</a>
            <?php endif; ?>
            <a href="/logout.php" class="logout-link">Logout</a>
        <?php else : ?>
            <a href="/index.php">Login</a>
            <a href="/signup.php">Signup</a>
        <?php endif; ?>
    </div>
</nav>
