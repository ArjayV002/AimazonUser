<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
require_once '../conn/conn.php';

// Redirect if user not logged in
$user_id = $_SESSION['user_id'] ?? 0;
if ($user_id == 0) {
    header("Location: ../login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {

    $name           = trim($_POST['name'] ?? '');
    $email          = trim($_POST['email'] ?? '');
    $phone          = trim($_POST['phone'] ?? '');
    $city           = trim($_POST['city'] ?? '');
    $address        = trim($_POST['address'] ?? '');
    $payment_method = $_POST['payment_method'] ?? '';
    $total_price    = floatval($_SESSION['checkout_total'] ?? 0);

    if (!$name || !$email || !$phone || !$city || !$address || !$payment_method || $total_price <= 0) {
        die("Invalid order data. Please go back and check your details.");
    }

    // Handle file upload
    $photo_url = null;
    if (isset($_FILES['user_photo']) && $_FILES['user_photo']['error'] == 0) {
        $upload_dir = '../AimazonAdmin/uploads/';
        $photo_name = basename($_FILES['user_photo']['name']);
        $target_file = $upload_dir . $photo_name;
        $image_file_type = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));

        // Validate image file type
        $allowed_file_types = ['jpg', 'jpeg', 'png', 'gif'];
        if (in_array($image_file_type, $allowed_file_types)) {
            if (move_uploaded_file($_FILES['user_photo']['tmp_name'], $target_file)) {
                $photo_url = $target_file;
            } else {
                die("Sorry, there was an error uploading your photo.");
            }
        } else {
            die("Only image files (JPG, JPEG, PNG, GIF) are allowed.");
        }
    }

    try {
        $conn->beginTransaction();

        // --- Generate Order Code ---
        $order_code = 'ORD-' . strtoupper(uniqid());

        // --- Insert Order ---
        $stmt = $conn->prepare("
            INSERT INTO orders (
                order_code, customer_name, customer_email, customer_phone,
                shipping_address, shipping_city, payment_method,
                subtotal, tax, total_price, order_date, photo_url
            ) VALUES (
                :order_code, :name, :email, :phone, :address, :city,
                :payment_method, :subtotal, :tax, :total_price, NOW(), :photo_url
            )
        ");

        $tax = $total_price * 0.12; // Example 12% VAT
        $subtotal = $total_price - $tax;

        $stmt->execute([
            ':order_code'    => $order_code,
            ':name'          => $name,
            ':email'         => $email,
            ':phone'         => $phone,
            ':address'       => $address,
            ':city'          => $city,
            ':payment_method'=> $payment_method,
            ':subtotal'      => $subtotal,
            ':tax'           => $tax,
            ':total_price'   => $total_price,
            ':photo_url'     => $photo_url
        ]);

        $order_id = $conn->lastInsertId();

        // --- Insert Order Items from cart table ---
        $stmt_cart = $conn->prepare("
            SELECT c.cart_id, c.quantity, c.price, p.prod_title
            FROM cart c
            JOIN product_list p ON c.cart_id = p.prod_id
            WHERE c.user_id = ?
        ");
        $stmt_cart->execute([$user_id]);
        $cart_items = $stmt_cart->fetchAll(PDO::FETCH_ASSOC);

        $stmt_item = $conn->prepare("
            INSERT INTO order_items (order_id, item_name, qty, price)
            VALUES (:order_id, :item_name, :qty, :price)
        ");

        foreach ($cart_items as $item) {
            $stmt_item->execute([
                ':order_id' => $order_id,
                ':item_name' => $item['prod_title'],
                ':qty' => $item['quantity'],
                ':price' => $item['price']
            ]);
        }

        // --- Clear cart after successful order ---
        $conn->prepare("DELETE FROM cart WHERE user_id = ?")->execute([$user_id]);

        $conn->commit();

        unset($_SESSION['cart']);
        unset($_SESSION['checkout_total']);

        header("Location: form.php?order_id=" . urlencode($order_id));
        exit;

    } catch (PDOException $e) {
        $conn->rollBack();
        die("Order failed: " . htmlspecialchars($e->getMessage()));
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - Aimazon</title>
    <link rel="stylesheet" href="aimazon.css">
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
                    <div class="cart-summary-item" style="border-top: 1px solid #ccc; margin-top: 0.5rem; padding-top: 0.5rem;">
                        <span>Total:</span>
                        <span>₱<?php echo $formatted_total; ?></span>
                    </div>
                <?php else: ?>
                    <p>Your cart is empty.</p>
                <?php endif; ?>
            </div>

            <!-- Checkout Form -->
            <form id="checkout-form" method="POST" action="" enctype="multipart/form-data">
                <div class="checkout-form-container">
                    <h3 class="checkout-large-element" style="border-bottom: 1px solid #ddd; color: #555;">Shipping Details</h3>

                    <div class="form-group checkout-small-element">
                        <label>Name</label>
                        <input type="text" class="form-control" name="name" placeholder="Full Name" required>
                    </div>

                    <div class="form-group checkout-small-element">
                        <label>Email</label>
                        <input type="email" class="form-control" name="email" placeholder="Email Address" required>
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
                        <input type="text" class="form-control" name="address" placeholder="Street Address, Barangay, Zip Code" required>
                    </div>

                    <!-- Image Upload Field -->
                    <div class="form-group checkout-large-element">
                        <label>Upload Photo</label>
                        <input type="file" class="form-control" name="user_photo" accept="image/*" required>
                    </div>

                    <h3 class="checkout-large-element" style="border-bottom: 1px solid #ddd; color: #555;">Payment Method</h3>
                    <div class="form-group checkout-large-element">
                        <div class="payment-options-group">
                            <div class="payment-option">
                                <input type="radio" id="gcash" name="payment_method" value="Gcash" required>
                                <label for="gcash"><img src="gcash-logo.png" class="payment-logo">Gcash</label>
                            </div>
                            <div class="payment-option">
                                <input type="radio" id="maya" name="payment_method" value="Paymaya" required>
                                <label for="maya"><img src="paymaya-logo.jpg" class="payment-logo">Paymaya (Maya)</label>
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
