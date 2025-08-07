<?php
session_start();
require_once '../includes/auth.php';
require_once '../db.php';

// Check if user is admin
if ($_SESSION['role'] !== 'admin') {
    header('Location: ../dashboard.php');
    exit();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $price = floatval($_POST['price']);
    $stock = intval($_POST['stock']);

    if ($name && $price > 0 && $stock >= 0) {
        // Check for duplicate product
        $stmt = $conn->prepare("SELECT COUNT(*) FROM products WHERE name = :name");
        $stmt->execute([':name' => $name]);
        $exists = $stmt->fetchColumn();

        if ($exists > 0) {
            $error = "Product already exists. Please use the update stock page.";
        } else {
            // Insert new product
            $stmt = $conn->prepare("INSERT INTO products (name, price, stock) VALUES (:name, :price, :stock)");
            $stmt->execute([
                ':name' => $name,
                ':price' => $price,
                ':stock' => $stock
            ]);

            header('Location: admin_home.php');
            exit();
        }
    } else {
        $error = "Please fill all fields correctly.";
    }
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Product - Mini Shop</title>
    
    <!-- ✅ Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- ✅ Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">

    <style>
        body {
            background: linear-gradient(120deg, #e0e7ef 0%, #f8fafc 100%);
            font-family: 'Segoe UI', Arial, sans-serif;
        }
        .container.add-product-page {
            max-width: 500px;
            margin: 60px auto;
            background: #fff;
            border-radius: 18px;
            box-shadow: 0 6px 32px rgba(44,62,80,0.13);
            padding: 40px;
        }
        .add-product-title {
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
            transition: background-color 0.2s ease, box-shadow 0.2s ease;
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

<div class="container add-product-page">
    <div class="add-product-title">
        <i class="bi bi-bag-plus"></i> Add New Product
    </div>

    <?php if (isset($error)) : ?>
        <div class="alert alert-danger text-center"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST">
        <div class="mb-3">
            <label for="name" class="form-label fw-semibold text-primary">Product Name</label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-box-seam"></i></span>
                <input type="text" class="form-control" name="name" id="name" placeholder="e.g. Apple iPhone 15" required autocomplete="off">
            </div>
        </div>
        <div class="mb-3">
            <label for="price" class="form-label fw-semibold text-primary">Price (₹)</label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-currency-rupee"></i></span>
                <input type="number" class="form-control" name="price" id="price" step="0.01" min="0" placeholder="e.g. 49999" required autocomplete="off">
            </div>
        </div>
        <div class="mb-3">
            <label for="stock" class="form-label fw-semibold text-primary">Stock Quantity</label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-123"></i></span>
                <input type="number" class="form-control" name="stock" id="stock" min="0" placeholder="e.g. 100" required autocomplete="off">
            </div>
        </div>
        <button type="submit" class="btn btn-primary w-100">
            <i class="bi bi-plus-circle"></i> Add Product
        </button>
    </form>
</div>

<!-- ✅ Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
