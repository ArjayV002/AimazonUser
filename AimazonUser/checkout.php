<?php
// --- Start Session ---
session_start();
require_once '../conn/conn.php';

$title = 'Checkout - Aimazon';
$hide_front = true;

// --- Redirect if user not logged in ---
$user_id = $_SESSION['user_id'] ?? 0;
if ($user_id == 0) {
    header("Location: ../login.php");
    exit;
}

// --- Fetch Cart Items from Database ---

// --- Fetch User Info (email, name, etc.) ---
try {
    $stmt = $conn->prepare("SELECT first_name, last_name, email FROM tbl_users WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $user_info = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}

$user_email = $user_info['email'] ?? '';
$user_name = $user_info['first_name'] ?? '';
$lastname = $user_info['last_name'] ?? '';


try {
    $stmt = $conn->prepare("
        SELECT c.cart_id, c.quantity, c.price, p.prod_title, p.image_path 
        FROM cart c
        JOIN product_list p ON c.cart_id = p.prod_id
        WHERE c.user_id = ?
    ");
    $stmt->execute([$user_id]);
    $cart_items = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}

// --- Calculate Totals ---
$total = 0.0;
foreach ($cart_items as $idx => $item) {
    $subtotal = $item['price'] * $item['quantity'];
    $cart_items[$idx]['subtotal'] = $subtotal;
    $total += $subtotal;
}

$formatted_total = number_format($total, 2);
$_SESSION['checkout_total'] = $total;
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($title); ?></title>
    <link rel="stylesheet" href="aimazon.css">
    <style>
        body {
            background-color: #f4f4f4;
            font-family: Arial, sans-serif;
        }

        #checkout {
            padding-top: 50px;
            padding-bottom: 50px;
        }

        #checkout-form label {
            font-weight: 500;
            margin-bottom: 0.25rem;
            display: block;
            color: #333;
        }

        #checkout-form .form-control {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 1px solid #ccc;
            border-radius: 6px;
            transition: border-color 0.3s;
        }

        #checkout-form .form-control:focus {
            border-color: #2F4F4F;
            outline: none;
        }

        .checkout-form-container {
            display: flex;
            flex-wrap: wrap;
            gap: 1.5rem;
        }

        .checkout-small-element,
        .checkout-large-element {
            flex: 1 1 45%;
            min-width: 300px;
        }

        .checkout-large-element {
            flex: 1 1 100%;
        }

        .payment-options-group {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
            padding: 0.75rem 1rem;
            border: 1px solid #eee;
            border-radius: 8px;
        }

        .payment-option {
            display: flex;
            align-items: center;
            padding: 0.5rem;
            border-radius: 4px;
            cursor: pointer;
            transition: background-color 0.2s;
        }

        .payment-option:hover {
            background-color: #f9f9f9;
        }

        .payment-option input[type="radio"]:checked+label {
            font-weight: bold;
            color: #2F4F4F;
        }

        .payment-logo {
            height: 25px;
            margin-left: 0.5rem;
            margin-right: 1rem;
        }

        .total-amount-display {
            background-color: #e6f7ff;
            padding: 1rem;
            border-radius: 8px;
            border: 1px solid #b3e0ff;
            margin: 1.5rem 0;
            font-size: 1.2rem;
            font-weight: bold;
            text-align: right;
        }

        .checkout-btn-container {
            text-align: center;
            margin-top: 2rem;
        }

        #checkout-btn {
            background: #2F4F4F;
            color: white;
            padding: 0.75rem 2.5rem;
            border: none;
            border-radius: 6px;
            font-size: 1.1rem;
            cursor: pointer;
            transition: background-color 0.3s;
        }

        #checkout-btn:hover {
            background: #3e6363;
        }

        .checkout-box {
            background-color: #ffffff;
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            margin: 0 auto;
            max-width: 900px;
            border: 1px solid #eee;
            position: relative;
        }

        .checkout-box::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 15px;
            background-color: #2F4F4F;
            border-top-left-radius: 8px;
            border-top-right-radius: 8px;
        }

        .checkout-box-header {
            padding-top: 25px;
            margin-bottom: 1.5rem;
            text-align: center;
        }

        .checkout-box-header hr {
            width: 60px;
            height: 3px;
            background-color: #2F4F4F;
            border: none;
            margin: 0.5rem auto 0;
        }

        .cart-summary {
            margin-top: 1rem;
            border: 1px solid #ddd;
            border-radius: 8px;
            background: #fafafa;
            padding: 1rem;
        }

        .cart-summary-item {
            display: flex;
            justify-content: space-between;
            padding: 0.5rem 0;
            border-bottom: 1px solid #eee;
        }

        .cart-summary-item:last-child {
            border-bottom: none;
            font-weight: bold;
        }
    </style>
</head>

<body>

    <main>
        <section id="checkout" class="my-5 py-5">
            <div class="mx-auto container">
                <div class="checkout-box">
                    <div class="checkout-box-header">
                        <h2 style="color: #2F4F4F;">Complete Your Purchase</h2>
                        <hr>
                    </div>

                    <!-- Cart Summary -->
                    <div class="cart-summary">
                        <?php if (!empty($cart_items)): ?>
                            <?php foreach ($cart_items as $item): ?>
                                <div class="cart-summary-item">
                                    <span><?php echo htmlspecialchars($item['prod_title']) . " x" . intval($item['quantity']); ?></span>
                                    <span>₱<?php echo number_format($item['subtotal'], 2); ?></span>
                                </div>
                            <?php endforeach; ?>
                            <div class="cart-summary-item"
                                style="border-top: 1px solid #ccc; margin-top: 0.5rem; padding-top: 0.5rem;">
                                <span>Total:</span>
                                <span>₱<?php echo $formatted_total; ?></span>
                            </div>
                        <?php else: ?>
                            <p>Your cart is empty.</p>
                        <?php endif; ?>
                    </div>

                    <!-- Checkout Form -->
                    <form id="checkout-form" method="POST" action="process_checkout.php" enctype="multipart/form-data">
                        <div class="checkout-form-container">
                            <h3 class="checkout-large-element" style="border-bottom: 1px solid #ddd; color: #555;">
                                Shipping Details</h3>

                            <div class="form-group checkout-small-element">
                                <label>Name</label>
                                <input type="text" class="form-control" name="name"
                                    value="<?php echo htmlspecialchars($user_name. ' ' . $lastname); ?>" readonly>
                            </div>

                            <div class="form-group checkout-small-element">
                                <label>Email</label>
                                <input type="email" class="form-control" name="email"
                                    value="<?php echo htmlspecialchars($user_email); ?>" readonly>
                            </div>

                            <div class="form-group checkout-small-element">
                                <label>Phone</label>
                                <input type="tel" class="form-control" name="phone" placeholder="09xxxxxxxxx" required>
                            </div>

                            <div class="form-group checkout-small-element">
                                <label>City</label>
                                <input type="text" class="form-control" name="city" placeholder="City" required>
                            </div>

                            <div class="form-group checkout-large-element">
                                <label>Address</label>
                                <input type="text" class="form-control" name="address"
                                    placeholder="Street Address, Barangay, Zip Code" required>
                            </div>

                            <!-- Image Upload Field -->
                            <div class="form-group checkout-large-element">
                                <label>Upload Photo</label>
                                <input type="file" class="form-control" name="user_photo" accept="image/*" required>
                            </div>

                            <h3 class="checkout-large-element" style="border-bottom: 1px solid #ddd; color: #555;">
                                Payment Method</h3>
                            <div class="form-group checkout-large-element">
                                <div class="payment-options-group">
                                    <div class="payment-option">
                                        <input type="radio" id="gcash" name="payment_method" value="Gcash" required>
                                        <label for="gcash"><img src="gcash-logo.png" class="payment-logo">Gcash</label>
                                    </div>
                                    <div class="payment-option">
                                        <input type="radio" id="maya" name="payment_method" value="Paymaya" required>
                                        <label for="maya"><img src="paymaya-logo.jpg" class="payment-logo">Paymaya
                                            (Maya)</label>
                                    </div>
                                    <div class="payment-option" style="background-color: #eef;">
                                        <input type="radio" id="cod" name="payment_method" value="COD" required>
                                        <label for="cod">Cash on Delivery (COD)</label>
                                    </div>
                                </div>
                            </div>

                            <div class="checkout-large-element total-amount-display">
                                Total: ₱<?php echo $formatted_total; ?>
                            </div>

                            <div class="checkout-btn-container">
                                <button type="submit" id="checkout-btn" name="place_order">Place Order</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </section>
    </main>

</body>

</html>