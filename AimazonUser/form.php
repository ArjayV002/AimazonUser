<?php
// --- Start Session ---
session_start();
require_once "../conn/conn.php";

// PHPMailer imports
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHMailer\Exception;
require '../login/endpoint/PHPMailer/src/Exception.php';
require '../login/endpoint/PHPMailer/src/PHPMailer.php';
require '../login/endpoint/PHPMailer/src/SMTP.php';

// Gmail credentials (replace with your real credentials or better: load from env/config)
$mail_username = "tuliaojohnarthur097@gmail.com"; // Use App Password
$mail_password = "sibw ilfx loqd rkes";
$mail_sender   = "AIMAZON";

// Validate order_id from GET parameter
$order_id = intval($_GET['order_id'] ?? 0);
if ($order_id <= 0) {
    die("❌ Invalid order ID.");
}

// Fetch order data
$stmt = $conn->prepare("SELECT * FROM orders WHERE order_id = ?");
$stmt->execute([$order_id]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$order) die("❌ Order not found.");

// Fetch order items
$item_stmt = $conn->prepare("SELECT * FROM order_items WHERE order_id = ?");
$item_stmt->execute([$order_id]);
$order_items = $item_stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate total dynamically (unit price * quantity)
$total = 0;
foreach ($order_items as $item) {
    $total += $item['qty'] * $item['price'];
}

// --- Function to send receipt email ---
function sendReceiptEmail($order, $order_items, $mail_username, $mail_password, $mail_sender) {
    $mail = new PHPMailer(true);
    try {
        // SMTP configuration
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = $mail_username;
        $mail->Password   = $mail_password;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;

        // Sender and recipient
        $mail->setFrom($mail_username, $mail_sender);
        $mail->addAddress($order['customer_email'], $order['customer_name']);
        $mail->isHTML(true);
        $mail->Subject = 'Your Aimazon Order Receipt';

        // Build items table HTML
        $items_html = "<table border='1' cellspacing='0' cellpadding='8' style='border-collapse:collapse;width:100%;'>
            <tr style='background:#f2f2f2;'>
                <th>Item</th><th>Qty</th><th>Price</th>
            </tr>";
        foreach ($order_items as $item) {
            $items_html .= "<tr>
                <td>".htmlspecialchars($item['item_name'])."</td>
                <td align='center'>".intval($item['qty'])."</td>
                <td align='right'>₱".number_format(floatval($item['price']),2)."</td>
            </tr>";
        }
        $items_html .= "</table>";

        // Calculate total price for email display
        $total_price = 0;
        foreach ($order_items as $item) {
            $total_price += intval($item['qty']) * floatval($item['price']);
        }

        // Email body content
        $mail->Body = "
            <h2>Thank you for your order, ".htmlspecialchars($order['customer_name'])."!</h2>
            <p>Order ID: <strong>".intval($order['order_id'])."</strong></p>
            $items_html
            <p><strong>Total: ₱".number_format($total_price,2)."</strong></p>
            <p>Shipping to: ".htmlspecialchars($order['shipping_address']).", ".htmlspecialchars($order['shipping_city'])."</p>
            <p>We appreciate your purchase! ❤️</p>
        ";

        $mail->send();
        return true;
    } catch (\PHPMailer\PHPMailer\Exception $e) {
        error_log("Mail error: ".$mail->ErrorInfo);
        return false;
    }
}

// --- Handle AJAX email request ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_email'])) {
    $status = sendReceiptEmail($order, $order_items, $mail_username, $mail_password, $mail_sender)
        ? ['status'=>'success','message'=>'Receipt sent successfully!']
        : ['status'=>'error','message'=>'Failed to send email.'];
    echo json_encode($status);
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<title>Order Receipt | Aimazon</title>
<script src="https://cdn.tailwindcss.com"></script>
<style>
    body { font-family: 'Inter', sans-serif; background-color: #f3f4f6; }
    @media print { button, #responseMsg { display:none; } body{background:white;} }
</style>
</head>
<body class="min-h-screen flex justify-center items-center p-6">

<div class="bg-white p-8 rounded-xl shadow-xl w-full max-w-2xl">
    <h1 class="text-3xl font-bold text-indigo-700 text-center mb-6">Order Receipt</h1>

    <div class="text-center mb-6">
        <p class="text-gray-600">Order ID: <strong><?= intval($order['order_id']); ?></strong></p>
        <p class="text-gray-600">Date: <?= date("M d, Y h:i A", strtotime($order['order_date'])); ?></p>
    </div>

    <div class="border-t pt-4">
        <h2 class="text-xl font-semibold mb-3">Buyer Information</h2>
        <p><strong>Name:</strong> <?= htmlspecialchars($order['customer_name']); ?></p>
        <p><strong>Email:</strong> <?= htmlspecialchars($order['customer_email']); ?></p>
        <p><strong>Phone:</strong> <?= htmlspecialchars($order['customer_phone']); ?></p>
        <p><strong>Address:</strong> <?= htmlspecialchars($order['shipping_address']); ?>, <?= htmlspecialchars($order['shipping_city']); ?></p>
        <p><strong>Payment:</strong> <?= htmlspecialchars($order['payment_method']); ?></p>
    </div>

    <div class="border-t mt-6 pt-4">
        <h2 class="text-xl font-semibold mb-3">Order Summary</h2>
        <table class="w-full text-sm border">
            <thead class="bg-gray-100">
                <tr>
                    <th class="text-left px-2 py-1">Item</th>
                    <th class="text-center px-2 py-1">Qty</th>
                    <th class="text-right px-2 py-1">Price</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($order_items as $item): ?>
                <tr class="border-t">
                    <td class="px-2 py-1"><?= htmlspecialchars($item['item_name']); ?></td>
                    <td class="text-center"><?= intval($item['qty']); ?></td>
                    <td class="text-right">₱<?= number_format(floatval($item['price']), 2); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <p class="mt-4 text-right font-bold text-indigo-700 text-lg">Total: ₱<?= number_format($total, 2); ?></p>
    </div>

    <div class="mt-6 flex space-x-4">
        <a href="index1.php" class="flex-1 py-3 px-4 rounded-lg shadow text-white bg-indigo-600 hover:bg-indigo-700" style="text-align: center;">⬅ Back</a>
        <button id="sendEmailBtn" class="flex-1 py-3 px-4 rounded-lg shadow text-white bg-green-600 hover:bg-green-700">✉️ Send to Email</button>
    </div>

    <p id="responseMsg" class="text-center mt-4 text-sm text-gray-600"></p>
</div>

<script>
document.getElementById("sendEmailBtn").addEventListener("click", async () => {
    const msg = document.getElementById("responseMsg");
    msg.textContent = "📤 Sending receipt...";
    msg.style.color = "gray";

    const formData = new FormData();
    formData.append("send_email", "1");

    try {
        const res = await fetch(window.location.href, { method: "POST", body: formData });
        const result = await res.json();
        msg.textContent = (result.status === "success" ? "✅ " : "❌ ") + result.message;
        msg.style.color = result.status === "success" ? "green" : "red";
    } catch (err) {
        msg.textContent = "❌ " + err.message;
        msg.style.color = "red";
    }
});
</script>

</body>
</html>
