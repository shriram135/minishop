<?php
session_start();
require_once '../includes/auth.php';
require_once '../db.php';

// Check if admin
if ($_SESSION['role'] !== 'admin') {
    header('Location: ../dashboard.php');
    exit();
}

// Handle product deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $product_id = intval($_POST['product_id']);

    // Check if product exists
    $check = $conn->prepare("SELECT * FROM products WHERE id = ?");
    $check->execute([$product_id]);
    $result = $check->fetch(PDO::FETCH_ASSOC);

    if ($result) {
        // Delete product
        $stmt = $conn->prepare("DELETE FROM products WHERE id = ?");
        $stmt->execute([$product_id]);

        $success = "Product deleted successfully.";
    } else {
        $error = "Product ID not found.";
    }
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delete Product - Mini Shop</title>

    <!-- ✅ Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- ✅ Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">

    <style>
        body {
            background: linear-gradient(120deg, #e0e7ef 0%, #f8fafc 100%);
            font-family: 'Segoe UI', Arial, sans-serif;
        }
        .container.delete-product-page {
            max-width: 500px;
            margin: 60px auto;
            background: #fff;
            border-radius: 18px;
            box-shadow: 0 6px 32px rgba(44,62,80,0.13);
            padding: 40px;
        }
        .delete-title {
            color: #c53030;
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

<div class="container delete-product-page">
    <div class="delete-title">
        <i class="bi bi-trash-fill"></i> Delete Product
    </div>

    <?php if (isset($error)) : ?>
        <div class="alert alert-danger text-center"><?= htmlspecialchars($error) ?></div>
    <?php elseif (isset($success)) : ?>
        <div class="alert alert-success text-center"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <form method="POST">
        <div class="mb-3">
            <label for="product_id" class="form-label fw-semibold text-primary">Product ID</label>
            <div class="input-group">
                <span class="input-group-text bg-danger text-white"><i class="bi bi-hash"></i></span>
                <input type="number" class="form-control" name="product_id" id="product_id" min="1" placeholder="e.g. 101" required autocomplete="off">
            </div>
        </div>
        <button type="submit" class="btn btn-danger w-100">
            <i class="bi bi-trash3"></i> Delete Product
        </button>
    </form>
</div>

<!-- ✅ Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
