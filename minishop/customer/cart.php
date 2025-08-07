<?php
session_start();
require '../db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'customer') {
    header("Location: ../index.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Insert selected items into cart
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    foreach ($_POST['add_to_cart'] as $product_id) {
        $quantity = intval($_POST['quantities'][$product_id]);

        // Check if product is already in cart
        $check = $conn->prepare("SELECT * FROM cart WHERE user_id = ? AND product_id = ?");
        $check->bindValue(1, $user_id, PDO::PARAM_INT);
        $check->bindValue(2, $product_id, PDO::PARAM_INT);
        $check->execute();
        $result = $check->fetch(PDO::FETCH_ASSOC);

        if ($result) {
            // Update quantity
            $update = $conn->prepare("UPDATE cart SET quantity = quantity + ? WHERE user_id = ? AND product_id = ?");
            $update->bindValue(1, $quantity, PDO::PARAM_INT);
            $update->bindValue(2, $user_id, PDO::PARAM_INT);
            $update->bindValue(3, $product_id, PDO::PARAM_INT);
            $update->execute();
        } else {
            // Insert new
            $insert = $conn->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)");
            $insert->bindValue(1, $user_id, PDO::PARAM_INT);
            $insert->bindValue(2, $product_id, PDO::PARAM_INT);
            $insert->bindValue(3, $quantity, PDO::PARAM_INT);
            $insert->execute();
        }
    }
}

// Update quantities in cart
if (isset($_POST['update_cart'])) {
    foreach ($_POST['quantities'] as $product_id => $newQty) {
        // Get the current cart quantity
        $stmt = $conn->prepare("SELECT quantity FROM cart WHERE user_id = ? AND product_id = ?");
        $stmt->bindValue(1, $user_id, PDO::PARAM_INT);
        $stmt->bindValue(2, $product_id, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $oldQty = $row ? (int)$row['quantity'] : 0;

        // Update cart table
        $stmt = $conn->prepare("UPDATE cart SET quantity = ? WHERE user_id = ? AND product_id = ?");
        $stmt->bindValue(1, $newQty, PDO::PARAM_INT);
        $stmt->bindValue(2, $user_id, PDO::PARAM_INT);
        $stmt->bindValue(3, $product_id, PDO::PARAM_INT);
        $stmt->execute();

        // Update products table stock
        // Use original stock from session if available, else fetch from DB
        if (isset($_SESSION['original_stock'][$product_id])) {
            $originalStock = $_SESSION['original_stock'][$product_id];
        } else {
            $pstmt = $conn->prepare("SELECT stock FROM products WHERE id = ?");
            $pstmt->bindValue(1, $product_id, PDO::PARAM_INT);
            $pstmt->execute();
            $prow = $pstmt->fetch(PDO::FETCH_ASSOC);
            $originalStock = $prow ? (int)$prow['stock'] + $oldQty : $newQty; // fallback
            $_SESSION['original_stock'][$product_id] = $originalStock;
        }
        // // Calculate new stock: originalStock - newQty
        // $newStock = $originalStock - $newQty;
        // $ustmt = $conn->prepare("UPDATE products SET stock = ? WHERE id = ?");
        // $ustmt->bindValue(1, $newStock, PDO::PARAM_INT);
        // $ustmt->bindValue(2, $product_id, PDO::PARAM_INT);
        // $ustmt->execute();
    }
}

// Fetch cart items with product info

$stmt = $conn->prepare("SELECT c.product_id, c.quantity, p.name, p.price, p.stock 
                        FROM cart c 
                        JOIN products p ON c.product_id = p.id 
                        WHERE c.user_id = ?");
$stmt->bindValue(1, $user_id, PDO::PARAM_INT);
$stmt->execute();
$cart_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate total price
$total_price = 0;
foreach ($cart_items as $item) {
    $total_price += $item['price'] * $item['quantity'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Your Cart - Mini Shop</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container my-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="text-primary">🛒 Your Cart</h2>
        <div>
            <a href="customer_home.php" class="btn btn-primary me-2">← Continue Shopping</a>
            <a href="../logout.php" class="btn btn-danger">Logout</a>
        </div>
    </div>

    <?php if ($cart_items): ?>
        <form method="POST">
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle">
                    <thead class="table-primary">
                        <tr>
                            <th scope="col">Product</th>
                            <th scope="col">Price (₹)</th>
                            <th scope="col">Quantity</th>
                            <th scope="col">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($cart_items as $item): ?>
                            <tr>
                                <td><?= htmlspecialchars($item['name']) ?></td>
                                <td>₹<?= number_format($item['price'], 2) ?></td>
                                <td>
                                    <input type="number" 
                                           class="form-control w-50 mx-auto" 
                                           name="quantities[<?= $item['product_id'] ?>]" 
                                           value="<?= $item['quantity'] ?>" 
                                           min="1" 
                                           max="<?= $item['stock'] ?>">
                                </td>
                                <td>₹<?= number_format($item['price'] * $item['quantity'], 2) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <button type="submit" name="update_cart" class="btn btn-success mt-3">Update Quantities</button>
        </form>

        <div class="mt-4">
            <h3 class="text-success">Total Price: ₹<?= number_format($total_price, 2) ?></h3>
            <form method="POST" action="pay.php" class="mt-3">
                <input type="hidden" name="total_price" value="<?= $total_price ?>">
                <button type="submit" name="pay_now" class="btn btn-warning btn-lg">
                    Pay ₹<?= number_format($total_price, 2) ?>
                </button>
            </form>
        </div>
    <?php else: ?>
        <div class="alert alert-info text-center">Your cart is empty.</div>
    <?php endif; ?>
</div>

</body>
</html>
