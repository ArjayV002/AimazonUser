<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

include("../conn/conn.php");

$error_message = "";

// Get product_id from URL (if reporting a specific product)
$product_id = isset($_GET['product_id']) ? (int) $_GET['product_id'] : null;


// Get product_id from URL (if reporting a specific product)
$product_id = isset($_GET['product_id']) ? (int) $_GET['product_id'] : null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['generate_report'])) {
    $today = date('Y-m-d');
    $start_date = $_POST['start_date'] ?: $today;
    $end_date = $_POST['end_date'] ?: $today;
    $message = trim($_POST['message'] ?? '');
    $email = $_SESSION['user_email'] ?? null;
    $product_id_post = isset($_POST['product_id']) ? (int) $_POST['product_id'] : null;

    if (!$email) {
        $error_message = "User email not found. Please log in again.";
    } else {
        try {
            $report_type = null;
            $stmt = $conn->prepare("INSERT INTO reports_log (user_id, email, report_type,id, start_date, end_date, message, status, created_at)
                                    VALUES (?, ?, ?, ?, ?, ?, ?, 'pending', NOW())");
            $stmt->execute([$_SESSION['user_id'], $email, $report_type, $product_id_post, $start_date, $end_date, $message]);
            header("Location: report_form.php" . ($product_id_post ? "?product_id=$product_id_post" : ""));
            exit;
        } catch (PDOException $e) {
            $error_message = "Error saving report: " . $e->getMessage();
        }
    }
}

// Handle report deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_report'])) {
    $report_id = (int) $_POST['report_id'];
    try {
        $conn->prepare("DELETE FROM reports_log WHERE id=?")->execute([$report_id]);
    } catch (PDOException $e) {
        $error_message = "Error deleting report: " . $e->getMessage();
    }
}

// Handle chat submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_chat'])) {
    $report_id_chat = (int) $_POST['report_id'];
    $message = trim($_POST['chat_message']);
    $sender = $_POST['sender'] ?? 'user';
    if ($message) {
        $stmt = $conn->prepare("INSERT INTO report_chats (report_id, sender, message, created_at) VALUES (?, ?, ?, NOW())");
        $stmt->execute([$report_id_chat, $sender, $message]);
        header("Location: report_form.php?view_report=$report_id_chat");
        exit;
    }
}

// Fetch reports for this user
$stmt = $conn->prepare("SELECT r.*, p.prod_title FROM reports_log r LEFT JOIN product_list p ON r.id=p.prod_id WHERE r.user_id=? ORDER BY r.created_at DESC");
$stmt->execute([$_SESSION['user_id']]);
$reports = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch chats for a report
$chats = [];
$report_id = 0;
if (isset($_GET['view_report'])) {
    $report_id = (int) $_GET['view_report'];
    $stmt = $conn->prepare("SELECT * FROM report_chats WHERE report_id=? ORDER BY created_at ASC");
    $stmt->execute([$report_id]);
    $chats = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>User Reports & Chat | Aimazon</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f5f5f5;
            margin: 0;
            padding: 0;
        }

        .container {
            max-width: 900px;
            margin: 40px auto;
            padding: 0 20px;
        }

        h2,
        h3 {
            text-align: center;
            color: #333;
        }

        form {
            background: #fff;
            padding: 25px;
            border-radius: 8px;
            margin-bottom: 30px;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
        }

        form label {
            display: block;
            margin: 10px 0 5px;
            font-weight: bold;
        }

        form input,
        form textarea {
            width: 100%;
            padding: 10px;
            margin-bottom: 15px;
            border-radius: 6px;
            border: 1px solid #ccc;
            font-size: 1em;
        }

        form button {
            background: #007bff;
            color: #fff;
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 1em;
        }

        form button:hover {
            background: #0056b3;
        }

        .report-list {
            margin-top: 30px;
        }

        .report-item {
            background: #fff;
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 15px;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
        }

        .report-left {
            max-width: 70%;
        }

        .report-right {
            text-align: right;
            min-width: 150px;
        }

        .status {
            padding: 5px 10px;
            border-radius: 4px;
            color: #fff;
            font-weight: bold;
            display: inline-block;
        }

        .pending {
            background: #ff9800;
        }

        .replied {
            background: #28a745;
        }

        .chat-box {
            background: #fff;
            padding: 15px;
            border-radius: 6px;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.1);
            margin-top: 20px;
        }

        .chat-message {
            margin-bottom: 10px;
            padding: 8px 10px;
            border-radius: 6px;
            max-width: 70%;
        }

        .chat-message.admin {
            background: #007bff;
            color: #fff;
            margin-left: auto;
            text-align: right;
        }

        .chat-message.user {
            background: #e9ecef;
            margin-right: auto;
            text-align: left;
        }

        .delete-btn {
            background: #dc3545;
            color: #fff;
            border: none;
            padding: 6px 12px;
            border-radius: 5px;
            cursor: pointer;
            margin-top: 5px;
        }

        .delete-btn:hover {
            background: #c82333;
        }
    </style>
</head>

<body>

    <?php include('header.php'); ?>

    <div class="container">
        <h2>Submit a Product Report</h2>

        <form method="POST">
            <?php if ($product_id): ?>
                <input type="hidden" name="product_id" value="<?php echo $product_id; ?>">
                <p>Reporting Product ID: <strong><?php echo $product_id; ?></strong></p>
            <?php endif; ?>

<?php
$today = date('Y-m-d');
?>

<label>Start Date</label>
<input type="date" name="start_date" value="<?php echo $today; ?>" readonly>

<label>End Date</label>
<input type="date" name="end_date" value="<?php echo $today; ?>" readonly>

            <label>Message / Complaint</label>
            <textarea name="message" rows="4" placeholder="Type your complaint or report details" required></textarea>

            <button type="submit" name="generate_report">Send Report</button>
        </form>

        <?php if ($error_message): ?>
            <p style="color:red;"><?php echo htmlspecialchars($error_message); ?></p>
        <?php endif; ?>

        <div class="report-list">
            <h3>Your Reports</h3>
            <?php if (!$reports): ?>
                <p>No reports submitted yet.</p>
            <?php else: ?>
                <?php foreach ($reports as $r): ?>
                    <div class="report-item">
                        <div class="report-left">
                            <strong><?php echo $r['prod_title'] ? htmlspecialchars($r['prod_title']) : 'General Report'; ?></strong><br>
                            <?php echo htmlspecialchars($r['message']); ?><br>
                            <em>Email: <?php echo htmlspecialchars($r['email']); ?></em>
                        </div>
                        <div class="report-right">
                            <span class="status <?php echo $r['status']; ?>"><?php echo ucfirst($r['status']); ?></span><br><br>
                            <a href="?view_report=<?php echo $r['id']; ?>">View Chat</a>
                            <form method="POST" onsubmit="return confirm('Are you sure you want to delete this report?');">
                                <input type="hidden" name="report_id" value="<?php echo $r['id']; ?>">
                                <button type="submit" name="delete_report" class="delete-btn">Delete</button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <?php if ($chats): ?>
            <div class="chat-box">
                <h3>Chat for Report #<?php echo $report_id; ?></h3>
                <?php foreach ($chats as $c): ?>
                    <div class="chat-message <?php echo $c['sender']; ?>">
                        <strong><?php echo ucfirst($c['sender']); ?>:</strong>
                        <?php echo htmlspecialchars($c['message']); ?><br>
                        <small><?php echo $c['created_at']; ?></small>
                    </div>
                <?php endforeach; ?>
                <form method="POST">
                    <input type="hidden" name="report_id" value="<?php echo $report_id; ?>">
                    <input type="hidden" name="sender" value="user">
                    <textarea name="chat_message" rows="3" placeholder="Type your reply..." required></textarea>
                    <button type="submit" name="send_chat">Send</button>
                </form>
            </div>
        <?php endif; ?>
    </div>

    <?php include('footer.php'); ?>
</body>

</html>