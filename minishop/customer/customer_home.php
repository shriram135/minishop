<?php
session_start();
require_once("../db.php");
require_once("../includes/auth.php");

// Redirect if not customer
if ($_SESSION['role'] !== 'customer') {
    header("Location: ../dashboard.php");
    exit();
}

// Initialize cart
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['product_id'])) {
    $pid = (int)$_POST['product_id'];
    $qty = max(1, (int)$_POST['quantity']);

    $stmt = $conn->prepare("SELECT name, price, stock FROM products WHERE id = ?");
    $stmt->execute([$pid]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($product && $product['stock'] >= $qty) {
        // Store original stock in session if not already set
        if (!isset($_SESSION['original_stock'][$pid])) {
            $_SESSION['original_stock'][$pid] = $product['stock'];
        }

        // Add to session cart
        if (isset($_SESSION['cart'][$pid])) {
            $_SESSION['cart'][$pid]['quantity'] += $qty;
        } else {
            $_SESSION['cart'][$pid] = [
                'name' => $product['name'],
                'price' => $product['price'],
                'quantity' => $qty
            ];
        }

        // Limit to original stock
        $_SESSION['cart'][$pid]['quantity'] = min($_SESSION['cart'][$pid]['quantity'], $_SESSION['original_stock'][$pid]);

        // ❌ REMOVE stock update here – don’t reduce in DB yet
        /*
        $newStock = $product['stock'] - $qty;
        $updateStock = $conn->prepare("UPDATE products SET stock = ? WHERE id = ?");
        $updateStock->execute([$newStock, $pid]);
        */

        // Update cart table in DB (but not stock)
        if (isset($_SESSION['user_id'])) {
            $user_id = $_SESSION['user_id'];
            $check = $conn->prepare("SELECT * FROM cart WHERE user_id = ? AND product_id = ?");
            $check->bindValue(1, $user_id, PDO::PARAM_INT);
            $check->bindValue(2, $pid, PDO::PARAM_INT);
            $check->execute();
            $exists = $check->fetch(PDO::FETCH_ASSOC);
            $finalQty = $_SESSION['cart'][$pid]['quantity'];
            if ($exists) {
                $update = $conn->prepare("UPDATE cart SET quantity = ? WHERE user_id = ? AND product_id = ?");
                $update->bindValue(1, $finalQty, PDO::PARAM_INT);
                $update->bindValue(2, $user_id, PDO::PARAM_INT);
                $update->bindValue(3, $pid, PDO::PARAM_INT);
                $update->execute();
            } else {
                $insert = $conn->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)");
                $insert->bindValue(1, $user_id, PDO::PARAM_INT);
                $insert->bindValue(2, $pid, PDO::PARAM_INT);
                $insert->bindValue(3, $finalQty, PDO::PARAM_INT);
                $insert->execute();
            }
        }

        $message = "Added to cart!";
    } else {
        $error = "Insufficient stock.";
    }
}

$cartCount = 0;
if (isset($_SESSION['user_id'])) {
    $stmt = $conn->prepare("SELECT COUNT(*) FROM cart WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $cartCount = $stmt->fetchColumn();
}



// Product fetching
$search = "";
if (isset($_GET['search'])) {
    $search = trim($_GET['search']);
    $like = "%" . $search . "%";
    $stmt = $conn->prepare("SELECT * FROM products WHERE name LIKE ?");
    $stmt->execute([$like]);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    $stmt = $conn->query("SELECT * FROM products");
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Customer Home - Mini Shop</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="text-primary">Welcome, <?= htmlspecialchars($_SESSION['username']) ?>!</h2>
        <a href="../logout.php" class="btn btn-danger">Logout</a>
    </div>

    <!-- Search Bar -->
    <form method="get" class="input-group mb-4">
        <input type="text" 
               name="search" 
               class="form-control" 
               placeholder="Search products..." 
               value="<?= htmlspecialchars($search) ?>">
        <button type="submit" class="btn btn-primary">Search</button>
    </form>

    <!-- Messages -->
    <?php if (isset($message)): ?>
        <div class="alert alert-success"><?= $message ?></div>
    <?php endif; ?>
    <?php if (isset($error)): ?>
        <div class="alert alert-danger"><?= $error ?></div>
    <?php endif; ?>

    <!-- Product List -->
    <div class="row g-4">
        <?php foreach ($products as $row): ?>
            <div class="col-md-4">
                <div class="card shadow-sm h-100">
                    <div class="card-body d-flex flex-column">
                        <h5 class="card-title text-primary"><?= htmlspecialchars($row['name']) ?></h5>
                        <p class="card-text mb-1">Price: ₹<?= $row['price'] ?></p>
                        <p class="card-text">Stock: <?= $row['stock'] ?></p>

                        <form method="post" class="mt-auto add-cart-form">
                            <input type="hidden" name="product_id" value="<?= $row['id'] ?>">

                            <div class="input-group mb-3">
                                <button type="button" class="btn btn-outline-secondary minus">-</button>
                                <input type="number" 
                                       name="quantity" 
                                       class="form-control text-center qty-input" 
                                       value="1" 
                                       min="1" 
                                       max="<?= $row['stock'] ?>" 
                                       readonly>
                                <button type="button" class="btn btn-outline-secondary plus">+</button>
                            </div>

                            <button type="submit" class="btn btn-success w-100">Add to Cart</button>
                        </form>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Cart Link -->
    <div class="mt-4 text-center">
        <a href="<?= $cartCount > 0 ? 'cart.php' : 'pay.php' ?>" class="btn btn-warning btn-lg">
            <?= $cartCount > 0 ? 'Go to Cart 🛒' : 'Go to Cart 💳' ?>
        </a>
    </div>
</div>

<!-- Bootstrap JS (needed for input group styling, not for your custom +/- buttons) -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
    // Quantity control
    document.querySelectorAll('.add-cart-form').forEach(form => {
        const minusBtn = form.querySelector('.minus');
        const plusBtn = form.querySelector('.plus');
        const input = form.querySelector('.qty-input');

        plusBtn.addEventListener('click', () => {
            let max = parseInt(input.max);
            if (parseInt(input.value) < max) {
                input.value = parseInt(input.value) + 1;
            }
        });

        minusBtn.addEventListener('click', () => {
            if (parseInt(input.value) > 1) {
                input.value = parseInt(input.value) - 1;
            }
        });
    });
</script>
</body>
</html>

