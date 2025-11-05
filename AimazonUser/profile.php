<?php
session_start();
include('../conn/conn.php');

// Check login
if (!isset($_SESSION['user_id'])) {
  header("Location: ../index.php");
  exit;
}

$user_id = $_SESSION['user_id'];

// Fetch user info
$stmt = $conn->prepare("SELECT * FROM tbl_users WHERE user_id = :uid");
$stmt->execute([':uid' => $user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
  session_destroy();
  header("Location: ../index.php");
  exit;
}

// Handle profile upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['profile_photo'])) {
  if ($_FILES['profile_photo']['error'] === UPLOAD_ERR_OK) {
    $filename = time() . "_" . basename($_FILES['profile_photo']['name']);
    $target_dir = "uploads/";
    if (!is_dir($target_dir))
      mkdir($target_dir, 0777, true);
    $target_path = $target_dir . $filename;

    $allowed_types = ['image/jpeg', 'image/png', 'image/webp'];
    if (in_array($_FILES["profile_photo"]["type"], $allowed_types)) {
      if (move_uploaded_file($_FILES['profile_photo']['tmp_name'], $target_path)) {
        $stmt = $conn->prepare("UPDATE tbl_users SET profile = :p WHERE user_id = :id");
        $stmt->execute([':p' => $filename, ':id' => $user_id]);
        $user['profile'] = $filename;
      }
    }
  }
}

// Fetch order stats (use email or foreign key if available)
$email = $user['email'];
$total_orders = $conn->query("SELECT COUNT(*) FROM orders WHERE customer_email = '$email'")->fetchColumn();
$pending_orders = $conn->query("SELECT COUNT(*) FROM orders WHERE customer_email = '$email' AND status='Pending'")->fetchColumn();
$delivered_orders = $conn->query("SELECT COUNT(*) FROM orders WHERE customer_email = '$email' AND status='Delivered'")->fetchColumn();

// Fetch latest orders
$orders = $conn->query("SELECT * FROM orders WHERE customer_email = '$email' ORDER BY created_at DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);

$profile_img = (!empty($user['profile']) && file_exists("uploads/" . $user['profile']))
  ? "uploads/" . $user['profile']
  : "uploads/default.png";
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <title>My Profile | Aimazon</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body {
      background: white;
      font-family: 'Poppins', sans-serif;
    }

    /* HEADER */
    nav {
      display: flex;
      align-items: center;
      justify-content: space-between;
      background: #2a4055;
      padding: 10px 40px;
      position: sticky;
      top: 0;
      z-index: 1000;
    }

    .logo-container {
      display: flex;
      align-items: center;
    }

    .logo {
      width: 150px;
      height: auto;
    }

    nav ul {
      list-style: none;
      display: flex;
      gap: 20px;
      margin: 0;
      padding: 0;
      justify-content: center;
      flex: 1;
    }

    nav ul li {
      display: inline-block;
    }

    .nav-link {
      color: white;
      text-decoration: none;
      padding: 6px 12px;
      border-radius: 6px;
      font-weight: 500;
      transition: 0.3s;
    }

    .nav-link:hover,
    .nav-link.active {
      background-color: #3b5772;
    }

    .navbar-right {
      display: flex;
      align-items: center;
      gap: 10px;
      position: relative;
    }

    .navbar-right img {
      width: 40px;
      height: 40px;
      border-radius: 50%;
      object-fit: cover;
      border: 2px solid white;
      cursor: pointer;
    }

    .dropdown-menu {
      display: none;
      position: absolute;
      right: 0;
      top: 50px;
      background: white;
      border-radius: 8px;
      box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
      padding: 10px;
    }

    .dropdown-menu a {
      color: #333;
      display: block;
      padding: 8px 15px;
      text-decoration: none;
      border-radius: 5px;
    }

    .dropdown-menu a:hover {
      background: #f1f1f1;
    }

    /* ===== PROFILE ===== */
    body {
      background: #f5f6fa;
      font-family: 'Poppins', sans-serif;
    }

    .profile-container {
      max-width: 900px;
      margin: 40px auto;
      background: white;
      border-radius: 10px;
      box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
      padding: 30px;
    }

    .profile-header {
      text-align: center;
      margin-bottom: 30px;
    }

    .profile-header img {
      width: 120px;
      height: 120px;
      border-radius: 50%;
      border: 4px solid #2a4055;
      object-fit: cover;
    }

    .profile-header h3 {
      margin-top: 15px;
      font-weight: 600;
      color: #2a4055;
    }

    .profile-info p {
      font-size: 1rem;
      margin-bottom: 10px;
    }

    .btn-edit {
      background: #2a4055;
      color: white;
      border: none;
      padding: 10px 25px;
      border-radius: 20px;
      transition: 0.3s;
    }

    .btn-edit:hover {
      background: #3b5772;
    }

    .profile-header {
      background: #0066CC;
      padding: 40px;
      border-radius: 12px;
      color: white;
      text-align: center;
    }

    .profile-header img {
      width: 120px;
      height: 120px;
      border-radius: 50%;
      border: 4px solid white;
      object-fit: cover;
      margin-bottom: 15px;
    }
  </style>
</head>

<body>

  <!-- ✅ HEADER -->
  <nav class="navbar navbar-expand-lg navbar-dark">
    <div class="container">
      <a class="navbar-brand" href="index1.php">Aimazon</a>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu">
        <span class="navbar-toggler-icon"></span>
      </button>

      <div class="collapse navbar-collapse justify-content-end" id="navMenu">
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" data-bs-toggle="dropdown">
            <img src="<?= htmlspecialchars($profile_img) ?>" alt="Profile" class="rounded-circle me-2"
              style="width:35px;height:35px;object-fit:cover;">
            <?= htmlspecialchars($user['first_name']) ?>
          </a>
          <ul class="dropdown-menu dropdown-menu-end shadow">
            <li><a class="dropdown-item" href="index1.php">Home</a></li>
            <li><a class="dropdown-item" href="profile.php">Profile</a></li>
            <li><a class="dropdown-item" href="settings.php">Settings</a></li>
            <li>
              <hr class="dropdown-divider">
            </li>
            <li><a class="dropdown-item text-danger" href="logout.php">Logout</a></li>
          </ul>
        </li>
        </ul>
      </div>
    </div>
  </nav>

  <!-- ✅ PROFILE SECTION -->
  <div class="container mt-5">
    <div class="profile-header">
      <img src="<?= htmlspecialchars($profile_img) ?>" alt="Profile Picture">
      <h3><?= htmlspecialchars($user['first_name'] . ' ' . $user['last_name']) ?></h3>
      <p><?= htmlspecialchars($user['email']) ?></p>
      <form method="POST" enctype="multipart/form-data" class="d-inline-block mt-2">
        <input type="file" name="profile_photo" class="form-control form-control-sm mb-2" accept="image/*" required>
        <button type="submit" class="btn btn-light btn-sm">Change Photo</button>
      </form>
    </div>

    <div class="row mt-4 g-3">
      <div class="col-md-4">
        <div class="stat-box">
          <h5>Total Orders</h5>
          <h3 class="text-primary"><?= $total_orders ?></h3>
        </div>
      </div>
      <div class="col-md-4">
        <div class="stat-box">
          <h5>Pending Orders</h5>
          <h3 class="text-warning"><?= $pending_orders ?></h3>
        </div>
      </div>
      <div class="col-md-4">
        <div class="stat-box">
          <h5>Delivered Orders</h5>
          <h3 class="text-success"><?= $delivered_orders ?></h3>
        </div>
      </div>
    </div>

    <div class="card mt-4">
      <div class="card-body">
        <h4>Account Details</h4>
        <hr>
        <p><strong>Username:</strong> <?= htmlspecialchars($user['username']) ?></p>
        <p><strong>Contact:</strong> <?= htmlspecialchars($user['contact_number'] ?? 'N/A') ?></p>
        <p><strong>Address:</strong> <?= htmlspecialchars($user['address'] ?? 'N/A') ?></p>
        <a href="settings.php" class="edit-btn">Edit Profile</a>
      </div>
    </div>



    <div class="card mt-4 mb-5">
      <div class="card-body">
        <h4>Recent Orders</h4>
        <hr>

        <?php if ($orders): ?>
          <div class="table-responsive">
            <table class="table table-striped align-middle order-table">
              <thead>
                <tr>
                  <th>Order Code</th>
                  <th>Date</th>
                  <th>Total</th>
                  <th>Status</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($orders as $o): ?>
                  <tr>
                    <td><?= htmlspecialchars($o['order_code']) ?></td>
                    <td><?= htmlspecialchars(date('M d, Y', strtotime($o['created_at']))) ?></td>
                    <td>₱<?= number_format($o['total_price'], 2) ?></td>
                    <td>
                      <span class="badge bg-<?=
                        $o['status'] == 'Delivered' ? 'success' :
                        ($o['status'] == 'Pending' ? 'warning' : 'secondary')
                        ?>">
                        <?= htmlspecialchars($o['status']) ?>
                      </span>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php else: ?>
          <p>No recent orders.</p>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>