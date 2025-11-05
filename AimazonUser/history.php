<?php
// Start Session
session_start();
require_once '../conn/conn.php';

$title = 'Order History - Aimazon';
$hide_front = true;

// --- Redirect if user not logged in ---
$user_id = $_SESSION['user_id'] ?? 0;
if ($user_id == 0) {
    header("Location: ../login.php");
    exit;
}

// --- Fetch Order History from Database ---
try {
    // Fetch orders along with items for the logged-in user
    $stmt = $conn->prepare("
        SELECT o.order_id, o.order_date, o.status, o.subtotal, o.tax, o.total_price, oi.item_name, oi.qty, oi.price
        FROM orders o
        JOIN order_items oi ON o.order_id = oi.order_id
        WHERE o.user_id = ?
        ORDER BY o.order_date DESC
    ");
    $stmt->execute([$user_id]);
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}

// Organize orders by order ID and calculate totals dynamically
$order_history = [];
foreach ($orders as $order) {
    $order_id = $order['order_id'];
    // Add order details
    if (!isset($order_history[$order_id])) {
        $order_history[$order_id] = [
            'order_date' => $order['order_date'],
            'status' => $order['status'],
            'subtotal' => $order['subtotal'],
            'tax' => $order['tax'],
            'total_price' => $order['total_price'],
            'items' => []
        ];
    }

    // Add items to the order
    $order_history[$order_id]['items'][] = [
        'item_name' => $order['item_name'],
        'qty' => $order['qty'],
        'price' => $order['price'],
        'subtotal' => $order['qty'] * $order['price']
    ];
}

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

        .order-history {
            padding: 50px 0;
        }

        .order-history-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
            background-color: #fff;
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        .order-history-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .order-history-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
        }

        .order-history-table th,
        .order-history-table td {
            padding: 15px;
            text-align: left;
            border: 1px solid #ddd;
        }

        .order-history-table th {
            background-color: #2F4F4F;
            color: white;
        }

        .order-history-table tr:nth-child(even) {
            background-color: #f9f9f9;
        }

        .order-history-table td {
            font-size: 14px;
        }

        .order-status {
            font-weight: bold;
        }

        .order-details {
            display: block;
            margin-top: 15px;
            font-size: 14px;
            color: #555;
        }

        .total-amount {
            font-size: 16px;
            font-weight: bold;
            color: #2F4F4F;
        }

        .order-history-table .view-btn {
            background-color: #2F4F4F;
            color: white;
            padding: 8px 15px;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
        }

        .order-history-table .view-btn:hover {
            background-color: #3e6363;
        }
    </style>
</head>

<body>

    <main>
        <section class="order-history">
            <div class="order-history-container">
                <div class="order-history-header">
                    <h2>Order History</h2>
                    <p>Here are your past orders and their details.</p>
                </div>

                <!-- Order History Table -->
                <?php if (!empty($order_history)): ?>
                    <table class="order-history-table">
                        <thead>
                            <tr>
                                <th>Order ID</th>
                                <th>Order Date</th>
                                <th>Status</th>
                                <th>Total Amount</th>
                                <th>Details</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($order_history as $order_id => $order): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($order_id); ?></td>
                                    <td><?php echo date('F j, Y', strtotime($order['order_date'])); ?></td>
                                    <td class="order-status"><?php echo htmlspecialchars($order['status']); ?></td>
                                    <td class="total-amount">₱<?php echo number_format($order['total_price'], 2); ?></td>
                                    <td><a href="order_details.php?order_id=<?php echo $order_id; ?>" class="view-btn">View
                                            Details</a></td>
                                </tr>
                                <tr>
                                    <td colspan="5">
                                        <table class="order-history-table">
                                            <thead>
                                                <tr>
                                                    <th>Item Name</th>
                                                    <th>Quantity</th>
                                                    <th>Price per Item</th>
                                                    <th>Subtotal</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($order['items'] as $item): ?>
                                                    <tr>
                                                        <td><?php echo htmlspecialchars($item['item_name']); ?></td>
                                                        <td><?php echo $item['qty']; ?></td>
                                                        <td>₱<?php echo number_format($item['price'], 2); ?></td>
                                                        <td>₱<?php echo number_format($item['subtotal'], 2); ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p>You haven't placed any orders yet.</p>
                <?php endif; ?>
            </div>
        </section>
    </main>

</body>

</html>