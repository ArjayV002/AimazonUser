<?php
session_start();
require_once '../conn/conn.php';
$title = 'Shopping Cart - Aimazon';

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// --- Handle POST actions ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Remove item
              $_SESSION['message'] = "Item removed from cart!";
        header('Location: cart.php');
    if (isset($_POST['remove_item'])) {
        $cart_id = intval($_POST['cart_id']);
        $stmt = $conn->prepare("DELETE FROM cart WHERE cart_id = :cart_id AND user_id = :user_id");
        $stmt->execute(['cart_id' => $cart_id, 'user_id' => $user_id]);
        header('Location: cart.php');
        exit;
    }

    // Update quantity
            $_SESSION['message'] = "Cart updated successfully!";
        header('Location: cart.php');
    if (isset($_POST['update_quantity'])) {
        $cart_id = intval($_POST['cart_id']);
        $quantity = max(1, intval($_POST['quantity']));
        $stmt = $conn->prepare("UPDATE cart SET quantity = :quantity WHERE cart_id = :cart_id AND user_id = :user_id");
        $stmt->execute(['quantity' => $quantity, 'cart_id' => $cart_id, 'user_id' => $user_id]);
        header('Location: cart.php');
        exit;
    }

    // Clear entire cart
    if (isset($_POST['clear_cart'])) {
        $stmt = $conn->prepare("DELETE FROM cart WHERE user_id = :user_id");
        $stmt->execute(['user_id' => $user_id]);
        header('Location: cart.php');
        exit;
    }
             $_SESSION['message'] = "Cart updated successfully!";
        header('Location: cart.php');
        exit;
    } elseif (isset($_POST['clear_cart'])) {
        unset($_SESSION['cart']);
        header('Location: cart.php');
        exit;
    }


// --- Fetch items ---
$stmt = $conn->prepare("
    SELECT c.cart_id, c.product_id, c.quantity, c.price, p.prod_title, p.image_path
    FROM cart c
    JOIN product_list p ON c.product_id = p.prod_id
    WHERE c.user_id = :user_id
");
$stmt->execute(['user_id' => $user_id]);
$cart_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// --- Compute total ---
$total = 0;
foreach ($cart_items as $item) {
    $total += $item['price'] * $item['quantity'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title) ?></title>
    <link rel="stylesheet" href="aimazon.css">
    <style>
        body {
            background: #f8f9fa;
            font-family: Arial, sans-serif;
        }
        table {
            width: 100%;
            margin-top: 20px;
            border-collapse: collapse;
            background: white;
            border-radius: 10px;
            overflow: hidden;
        }
        th, td {
            padding: 1rem;
            text-align: center;
        }
        th {
            background: #2F4F4F;
            color: white;
        }
        tr:nth-child(even) {
            background: #f3f3f3;
        }
        .cart-item {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        .cart-item img {
            width: 100px;
            height: 80px;
            object-fit: cover;
            border-radius: 6px;
            border: 1px solid #ccc;
        }
        .btn {
            padding: 6px 12px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 0.9rem;
        }
        .btn-primary {
            background-color: #007bff;
            color: white;
        }
        .btn-secondary {
            background-color: #6c757d;
            color: white;
        }
        .btn-danger {
            background-color: #dc3545;
            color: white;
        }
        .btn-warning {
            background-color: #ffc107;
            color: black;
        }
        .actions {
            margin-top: 20px;
            text-align: center;
        }
        .total {
            font-size: 1.5rem;
            font-weight: bold;
            color: #2F4F4F;
        }
        .dropdown {
    position: relative;
    display: inline-block;
    }

    .dropbtn {
    background-color: #2a4055;
    color: white;
    padding: 10px 16px;
    font-size: 16px;
    border: none;
    cursor: pointer;
    border-radius: 5px;
    }

    .dropdown-content {
    display: none;
    position: absolute;
    right: 0; 
    background-color: #f1f1f1;
    min-width: 160px;
    box-shadow: 0px 8px 16px rgba(0,0,0,0.2);
    z-index: 1;
    border-radius: 6px;
    overflow: hidden;
    }

    .dropdown-content a {
    color: black;
    padding: 12px 16px;
    text-decoration: none;
    display: block;
    }

    .dropdown-content a:hover {
    background-color: #ddd;
    }

    .dropdown:hover .dropdown-content {
    display: block;
    }

    .dropdown:hover .dropbtn {
    background-color: #696969;
    }

    .popup-center {
    position: fixed;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    background-color: #F5FFFA;
    color: #0b0b0b;
    padding: 3px 10px;
    border-radius: 10px;
    font-size: 20px;
    font-weight: 300;
    text-align: center;
    z-index: 99999;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
    opacity: 0;
    animation: fadeInOutCenter 2.8s ease forwards;
}

    @keyframes fadeInOutCenter {
    0% {
        opacity: 0;
        transform: translate(-50%, -60%);
    }
    10%, 80% {
        opacity: 1;
        transform: translate(-50%, -50%);
    }
    100% {
        opacity: 0;
        transform: translate(-50%, -40%);
    }
    }
    </style>
</head>
<body>

<header>
    <div class="container header-content">
        <?php include 'nav.php'; ?>
        <aside>
            <nav>
                <ul>
                    <li><a href="cart.php" class="nav-link">🛒 (<?= count($cart_items) ?>)</a></li>
                    <li><a href="profile.php" class="nav-link">👤</a></li>
                </ul>
            </nav>
        </aside>
    </div>
    <?php if (isset($_SESSION['message'])): ?>
  <div class="popup-center">
    <?php echo htmlspecialchars($_SESSION['message']); ?>
  </div>
  <?php unset($_SESSION['message']); ?>
<?php endif; ?>
</header>

<main class="container" style="max-width: 1200px; margin: 0 auto; padding: 2rem 0;">
    <h2>Shopping Cart</h2>

    <?php if (empty($cart_items)): ?>
        <p>Your cart is empty. <a href="index1.php">Continue Shopping</a></p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Price</th>
                    <th>Quantity</th>
                    <th>Total</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($cart_items as $item): ?>
                    <tr>
                        <td>
                            <div class="cart-item">
                                <img src="<?= htmlspecialchars($item['image_path']) ?>" alt="Product Image">
                                <span><?= htmlspecialchars($item['prod_title']) ?></span>
                            </div>
                        </td>
                        <td>₱<?= number_format($item['price'], 2) ?></td>
                        <td>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="cart_id" value="<?= htmlspecialchars($item['cart_id']) ?>">
                                <input type="number" name="quantity" value="<?= $item['quantity'] ?>" min="1" style="width: 60px;">
                                <button type="submit" name="update_quantity" class="btn btn-secondary">Update</button>
                            </form>
                        </td>
                        <td>₱<?= number_format($item['price'] * $item['quantity'], 2) ?></td>
                        <td>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="cart_id" value="<?= htmlspecialchars($item['cart_id']) ?>">
                                <button type="submit" name="remove_item" class="btn btn-danger">Remove</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="actions">
            <p class="total">Total: ₱<?= number_format($total, 2) ?></p>
            <form method="POST" style="display:inline;">
                <button type="submit" name="clear_cart" class="btn btn-danger" onclick="return confirm('Clear the entire cart?')">Clear Cart</button>
            </form>
            <a href="checkout.php" class="btn btn-primary">Proceed to Checkout</a>
        </div>
    <?php endif; ?>
</main>

<?php include 'footer.php'; ?>
</body>
</html>
