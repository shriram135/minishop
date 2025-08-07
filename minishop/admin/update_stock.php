<?php
session_start();
require_once '../includes/auth.php';
require_once '../db.php'; // Ensure this sets up a PDO connection as $conn

// Restrict access to admin only
if ($_SESSION['role'] !== 'admin') {
    header('Location: ../dashboard.php');
    exit();
}

$product = null;
$step = 1;
$error = '';
$success = '';

// Step 1: Check product existence
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['check_product'])) {
    $product_id = intval($_POST['product_id']);

    $stmt = $conn->prepare("SELECT id, name, stock FROM products WHERE id = ?");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($product) {
        $step = 2;
    } else {
        $error = "❌ Product not found.";
    }
}

// Step 2: Update stock
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_stock'])) {
    $product_id = intval($_POST['product_id']);
    $new_stock = intval($_POST['new_stock']);

    if ($new_stock >= 0) {
        $stmt = $conn->prepare("UPDATE products SET stock = ? WHERE id = ?");
        $stmt->execute([$new_stock, $product_id]);

        if ($stmt->rowCount() >= 0) {
            $success = "✅ Stock updated successfully!";
        } else {
            $error = "❌ Failed to update stock.";
        }

        $step = 1;
    } else {
        $error = "❌ Invalid stock quantity.";
        $step = 2;

        // Re-fetch product details
        $stmt = $conn->prepare("SELECT id, name, stock FROM products WHERE id = ?");
        $stmt->execute([$product_id]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Update Product Stock - Mini Shop</title>

    <!-- ✅ Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- ✅ Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">

    <style>
        body {
            background: linear-gradient(120deg, #e0e7ef 0%, #f8fafc 100%);
            font-family: 'Segoe UI', Arial, sans-serif;
        }
        .container.update-stock-page {
            max-width: 500px;
            margin: 60px auto;
            background: #fff;
            border-radius: 18px;
            box-shadow: 0 6px 32px rgba(44,62,80,0.13);
            padding: 40px;
        }
        .update-title {
            color: #2563eb;
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 28px;
            text-align: center;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        .back-btn {
            position: absolute;
            top: 20px;
            right: 20px;
            background-color: #2563eb;
            color: white;
            padding: 10px 18px;
            text-decoration: none;
            border-radius: 8px;
            font-weight: bold;
            font-size: 1rem;
        }
        .back-btn:hover {
            background-color: #1d4ed8;
        }
    </style>
</head>
<body>

<a href="admin_home.php" class="back-btn">
    <i class="bi bi-arrow-left-circle"></i> Back
</a>

<div class="container update-stock-page">
    <div class="update-title">
        <i class="bi bi-box-seam"></i> Update Product Stock
    </div>

    <?php if (!empty($success)): ?>
        <div class="alert alert-success text-center"><?= htmlspecialchars($success) ?></div>
    <?php elseif (!empty($error)): ?>
        <div class="alert alert-danger text-center"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if ($step === 1): ?>
        <!-- Step 1: Find Product -->
        <form method="POST">
            <div class="mb-3">
                <label for="product_id" class="form-label fw-semibold text-primary">Enter Product ID</label>
                <div class="input-group">
                    <span class="input-group-text bg-primary text-white"><i class="bi bi-hash"></i></span>
                    <input type="number" class="form-control" id="product_id" name="product_id" min="1" placeholder="e.g. 101" required autocomplete="off">
                </div>
            </div>
            <button type="submit" name="check_product" class="btn btn-primary w-100">
                <i class="bi bi-search"></i> Find Product
            </button>
        </form>

    <?php elseif ($step === 2 && $product): ?>
        <!-- Step 2: Update Stock -->
        <form method="POST">
            <div class="mb-3">
                <label class="form-label fw-semibold text-primary">Product</label>
                <div class="input-group">
                    <span class="input-group-text bg-info text-white"><i class="bi bi-box"></i></span>
                    <input type="text" class="form-control" value="<?= htmlspecialchars($product['name']) ?>" readonly>
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label fw-semibold text-primary">Current Stock</label>
                <div class="input-group">
                    <span class="input-group-text bg-secondary text-white"><i class="bi bi-123"></i></span>
                    <input type="number" class="form-control" value="<?= htmlspecialchars($product['stock']) ?>" readonly>
                </div>
            </div>
            <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
            <div class="mb-3">
                <label for="new_stock" class="form-label fw-semibold text-primary">New Stock Quantity</label>
                <div class="input-group">
                    <span class="input-group-text bg-success text-white"><i class="bi bi-plus-lg"></i></span>
                    <input type="number" class="form-control" id="new_stock" name="new_stock" min="0" placeholder="e.g. 100" required autocomplete="off">
                </div>
            </div>
            <button type="submit" name="update_stock" class="btn btn-success w-100">
                <i class="bi bi-tools"></i> Update Stock
            </button>
        </form>
    <?php endif; ?>
</div>

<!-- ✅ Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
