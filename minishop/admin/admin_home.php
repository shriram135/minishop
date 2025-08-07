<?php
session_start();
require_once '../includes/auth.php';
require_once '../db.php'; // $conn is a PDO instance

// Redirect if not admin
if ($_SESSION['role'] !== 'admin') {
    header('Location: ../dashboard.php');
    exit();
}

try {
    // Count total products
    $stmt = $conn->query("SELECT COUNT(*) AS total FROM products");
    $product_data = $stmt->fetch(PDO::FETCH_ASSOC);
    $total_products = $product_data['total'];

    // Count distinct users who have bought something
    $stmt = $conn->query("
        SELECT COUNT(DISTINCT user_id) AS total_orders
        FROM cart
        WHERE bought = 1
    ");
    $order_data = $stmt->fetch(PDO::FETCH_ASSOC);
    $total_orders = $order_data['total_orders'];

} catch (PDOException $e) {
    echo "Database error: " . $e->getMessage();
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard - Mini Shop</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .dashboard-cards .card {
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .dashboard-cards .card:hover {
            transform: translateY(-4px) scale(1.03);
            box-shadow: 0 6px 20px rgba(0,0,0,0.15);
        }
        .out-of-stock {
            background-color: #ffe5e5 !important;
            color: #c53030 !important;
            font-weight: bold;
        }
    </style>
</head>
<body class="bg-light">

<div class="container bg-white mt-5 p-4 rounded shadow position-relative">
    <a href="../index.php" class="btn btn-primary position-absolute top-0 end-0 m-3">← Back to Index</a>

    <h2 class="text-center text-primary mb-4">
        🛡️ Welcome, Admin
    </h2>

    <!-- Dashboard Cards -->
    <div class="dashboard-cards d-flex justify-content-center mb-4">
        <div class="card text-center p-4 shadow-sm">
            <h5 class="text-primary">Total Products</h5>
            <p class="fs-3 fw-bold text-success"><?= htmlspecialchars($total_products) ?></p>
        </div>
    </div>

    <!-- Admin Links -->
    <div class="d-flex justify-content-center gap-3 mb-5">
        <a href="add_product.php" class="btn btn-success btn-lg shadow-sm">➕ Add Product</a>
        <a href="delete_product.php" class="btn btn-danger btn-lg shadow-sm">🗑️ Delete Products</a>
        <a href="update_stock.php" class="btn btn-warning btn-lg shadow-sm">📦 Update Stock</a>
    </div>

    <!-- Product List -->
    <div class="bg-light p-4 rounded shadow-sm">
        <h4 class="mb-3 text-secondary">All Products</h4>
        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle text-center">
                <thead class="table-primary">
                    <tr>
                        <th>ID</th>
                        <th>Product Name</th>
                        <th>Price (₹)</th>
                        <th>Stock</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $stmt = $conn->query("SELECT id, name , price, stock FROM products ORDER BY name ASC");
                    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    foreach ($products as $product): 
                        $rowClass = ($product['stock'] == 0) ? 'out-of-stock' : '';
                    ?>
                        <tr class="<?= $rowClass ?>">
                            <td><?= $product['id'] ?></td>
                            <td><?= htmlspecialchars($product['name']) ?></td>
                            <td>₹<?= number_format($product['price'], 2) ?></td>
                            <td><?= $product['stock'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
