<?php
session_start();
include('../conn/conn.php');

// Enforce login
if (!isset($_SESSION['user_id'])) {
  header("Location: ../index.php");
  exit;
}

$user_id = $_SESSION['user_id'];

// Fetch user info
$stmt = $conn->prepare("SELECT * FROM tbl_users WHERE user_id = :id");
$stmt->execute([':id' => $user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
  session_destroy();
  header("Location: ../index.php");
  exit;
}

// Handle profile update
$success = $error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $first_name = trim($_POST['first_name']);
  $last_name = trim($_POST['last_name']);
  $username = trim($_POST['username']);
  $email = trim($_POST['email']);
  $contact = trim($_POST['contact']);
  $address = trim($_POST['address']);
  $password = $_POST['password'];
  $confirm_password = $_POST['confirm_password'];

  // Password update only if filled
  if (!empty($password)) {
    if ($password !== $confirm_password) {
      $error = "Passwords do not match.";
    } else {
      $update = $conn->prepare("UPDATE tbl_users SET first_name=:f, last_name=:l, username=:u, email=:e, contact_number=:c, address=:a, password=:p WHERE user_id=:id");
      $update->execute([
        ':f' => $first_name,
        ':l' => $last_name,
        ':u' => $username,
        ':e' => $email,
        ':c' => $contact,
        ':a' => $address,
        ':p' => $password,
        ':id' => $user_id
      ]);
      $success = "Profile and password updated successfully!";
    }
  } else {
    // No password change
    $update = $conn->prepare("UPDATE tbl_users SET first_name=:f, last_name=:l, username=:u, email=:e, contact_number=:c, address=:a WHERE user_id=:id");
    $update->execute([
      ':f' => $first_name,
      ':l' => $last_name,
      ':u' => $username,
      ':e' => $email,
      ':c' => $contact,
      ':a' => $address,
      ':id' => $user_id
    ]);
    $success = "Profile updated successfully!";
  }

  // Refresh data
  $stmt = $conn->prepare("SELECT * FROM tbl_users WHERE user_id = :id");
  $stmt->execute([':id' => $user_id]);
  $user = $stmt->fetch(PDO::FETCH_ASSOC);
}

$profile_img = (!empty($user['profile']) && file_exists("uploads/" . $user['profile']))
  ? "uploads/" . $user['profile']
  : "uploads/default.png";
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <title>Settings | Aimazon</title>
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


    .profile-settings {
      max-width: 700px;
      margin: 50px auto;
      background: #fff;
      border-radius: 10px;
      box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
      padding: 30px;
    }

    h3 {
      color: #2a4055;
      font-weight: 600;
      text-align: center;
      margin-bottom: 25px;
    }

    label {
      font-weight: 500;
      color: #2a4055;
    }

    .btn-save {
      background: #2a4055;
      color: white;
      border: none;
      padding: 10px 25px;
      border-radius: 20px;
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

  <!-- ✅ SETTINGS FORM -->
  <div class="profile-settings">
    <h3>Account Settings</h3>

    <?php if ($success): ?>
      <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
    <?php elseif ($error): ?>
      <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST">
      <div class="row g-3">
        <div class="col-md-6">
          <label>First Name</label>
          <input type="text" name="first_name" class="form-control" value="<?= htmlspecialchars($user['first_name']) ?>" required>
        </div>
        <div class="col-md-6">
          <label>Last Name</label>
          <input type="text" name="last_name" class="form-control" value="<?= htmlspecialchars($user['last_name']) ?>" required>
        </div>
        <div class="col-md-6">
          <label>Username</label>
          <input type="text" name="username" class="form-control" value="<?= htmlspecialchars($user['username']) ?>" required>
        </div>
        <div class="col-md-6">
          <label>Email</label>
          <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($user['email']) ?>" required>
        </div>
        <div class="col-md-6">
          <label>Contact Number</label>
          <input type="text" name="contact" class="form-control" value="<?= htmlspecialchars($user['contact_number'] ?? '') ?>">
        </div>
        <div class="col-md-6">
          <label>Address</label>
          <input type="text" name="address" class="form-control" value="<?= htmlspecialchars($user['address'] ?? '') ?>">
        </div>

        <hr class="mt-4">

        <div class="col-md-6">
          <label>New Password</label>
          <input type="password" name="password" class="form-control" placeholder="Leave blank to keep current">
        </div>
        <div class="col-md-6">
          <label>Confirm Password</label>
          <input type="password" name="confirm_password" class="form-control" placeholder="Repeat new password">
        </div>
      </div>

      <div class="text-center mt-4">
        <button type="submit" class="btn-save">Save Changes</button>
      </div>
    </form>
  </div>
    <!-- ✅ Bootstrap JS Bundle (includes Popper.js) -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

  </body>

  <scrip
