<?php
session_start();
require_once('../includes/auth.php');
require_once('../db.php');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header("Location: ../index.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Fetch cart items from DB
$stmt = $conn->prepare("SELECT p.id, p.name, p.price, c.quantity 
                        FROM cart c 
                        JOIN products p ON c.product_id = p.id 
                        WHERE c.user_id = ?");
$stmt->bindValue(1, $user_id, PDO::PARAM_INT);
$stmt->execute();
$cart = $stmt->fetchAll(PDO::FETCH_ASSOC);

$total_price = 0;
foreach ($cart as $row) {
    $total_price += $row['price'] * $row['quantity'];
}

// On POST, display details, update stock, and clear cart/session
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($cart)) {
    $bought_details = '';
    if ($cart) {
        $bought_details .= '<ul style="margin:0;">';
        foreach ($cart as $item) {
            $name = htmlspecialchars($item['name']);
            $price = htmlspecialchars($item['price']);
            $qty = htmlspecialchars($item['quantity']);
            $bought_details .= "<li><b>$name</b> - ₹$price × $qty</li>";

            // ✅ Reduce product stock in DB
            $updateStock = $conn->prepare("UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?");
            $updateStock->bindValue(1, $qty, PDO::PARAM_INT);
            $updateStock->bindValue(2, $item['id'], PDO::PARAM_INT);
            $updateStock->bindValue(3, $qty, PDO::PARAM_INT);
            $updateStock->execute();
        }
        $bought_details .= '</ul>';
    }

    // ✅ Clear cart table for this user
    $del = $conn->prepare("DELETE FROM cart WHERE user_id = ?");
    $del->bindValue(1, $user_id, PDO::PARAM_INT);
    $del->execute();

    // ✅ Clear session cart and original_stock
    unset($_SESSION['cart'], $_SESSION['original_stock']);

    $message = 'Product details have been successfully bought!<br>' . $bought_details;

    // Refresh cart for display
    $cart = [];
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Payment - Mini Shop</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container mt-5 mb-4 p-4 bg-white rounded shadow">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="text-center text-primary flex-grow-1">Payment Summary</h2>
        <a href="customer_home.php" class="btn btn-outline-primary ms-3">← Back to Cart</a>
    </div>

    <?php if (!empty($cart)): ?>
        <div class="table-responsive">
            <table class="table table-striped table-bordered align-middle text-center">
                <thead class="table-secondary">
                    <tr>
                        <th>Product</th>
                        <th>Price (₹)</th>
                        <th>Quantity</th>
                        <th>Subtotal (₹)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($cart as $item): ?>
                        <tr>
                            <td><?= htmlspecialchars($item['name']) ?></td>
                            <td>₹<?= number_format($item['price'], 2) ?></td>
                            <td><?= $item['quantity'] ?></td>
                            <td>₹<?= number_format($item['price'] * $item['quantity'], 2) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <h3 class="text-center text-success my-4">
            Total Price: ₹<?= number_format($total_price, 2) ?>
        </h3>

        <form method="POST" class="text-center">
            <button type="submit" class="btn btn-success btn-lg">
                Pay ₹<?= number_format($total_price, 2) ?>
            </button>
        </form>

    <?php else: ?>
        <p class="text-center text-muted fs-5">Your cart is empty.</p>
    <?php endif; ?>

    <?php if (isset($message)): ?>
        <div class="alert alert-success mt-4 text-center">
            <?= $message ?>
        </div>
    <?php endif; ?>
</div>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
