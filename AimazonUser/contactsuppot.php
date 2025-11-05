<?php
include("../conn/conn.php");

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require '../login/endpoint/PHPMailer/src/Exception.php';
require '../login/endpoint/PHPMailer/src/PHPMailer.php';
require '../login/endpoint/PHPMailer/src/SMTP.php';

$mail = new PHPMailer(true);
$message = "";

if (isset($_POST['submit'])) {
    try {
        $name = trim($_POST['name']);
        $email = trim($_POST['email']);
        $subject = trim($_POST['subject']);
        $messageContent = trim($_POST['message']);

        if (empty($name) || empty($email) || empty($messageContent)) {
            $message = "⚠️ All fields are required!";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $message = "⚠️ Invalid email address!";
        } else {
            // SMTP Settings
            $mail->isSMTP();
            $mail->Host = 'smtp.gmail.com';
            $mail->SMTPAuth = true;
            $mail->Username = 'tuliaojohnarthur097@gmail.com';
            $mail->Password = 'otma zejr vkpo mdqe'; // Gmail App Password (not Gmail password)
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = 587;

            $mail->CharSet = 'UTF-8';
            $mail->Encoding = 'base64';

            // Debugging (set to 0 in production)
            $mail->SMTPDebug = 0; // Change to 2 for detailed output
            $mail->Debugoutput = 'html';

            // Recipients
            $mail->setFrom('tuliaojohnarthur097@gmail.com', 'Team Fuego');
            $mail->addAddress('tuliaojohnarthur097@gmail.com'); // Receiver
            $mail->addReplyTo($email, $name);

            // Content
            $mail->isHTML(true);
            $mail->Subject = 'Contact Support Message: ' . htmlspecialchars($subject);
            $mail->Body = "
                <h3>New Support Message</h3>
                <p><strong>Name:</strong> " . htmlspecialchars($name) . "</p>
                <p><strong>Email:</strong> " . htmlspecialchars($email) . "</p>
                <p><strong>Subject:</strong> " . htmlspecialchars($subject) . "</p>
                <p><strong>Message:</strong><br>" . nl2br(htmlspecialchars($messageContent)) . "</p>
            ";

            // Send Email
            if ($mail->send()) {
                echo "<script>
                    alert('✅ Your message has been sent successfully!');
                    window.location.href = '../Aimazonuser/index1.php';
                </script>";
                exit;
            } else {
                $message = "❌ Failed to send message: " . $mail->ErrorInfo;
            }
        }
    } catch (Exception $e) {
        $message = "Error: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Contact Support | Aimazon LMS</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">

  <!-- Bootstrap -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

  <style>
    @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap');
    * { font-family: 'Poppins', sans-serif; }

    body {
      background: url('../AimazonLogoBackground/AimazonLandingPage.jpg') center/cover no-repeat;
      min-height: 100vh;
      margin: 0;
      display: flex;
      flex-direction: column;
    }

    /* HEADER */
    header {
      background: linear-gradient(135deg, #2a4055, #1d2b38);
      color: white;
      padding: 0.75rem 0;
      box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
      position: sticky;
      top: 0;
      z-index: 100;
      width: 100%;
    }

    .header-content nav {
      display: flex;
      justify-content: space-between;
      align-items: center;
    }

    .logo-text {
      color: white;
      font-size: 1.3rem;
      font-weight: 600;
      text-decoration: none;
      letter-spacing: 1px;
    }

    .nav-links-right {
      list-style: none;
      display: flex;
      align-items: center;
      gap: 1rem;
      margin: 0;
    }

    .nav-link {
      color: white;
      text-decoration: none;
      font-size: 1.1rem;
      padding: 8px 12px;
      border-radius: 6px;
      transition: 0.2s;
    }

    .nav-link:hover { background-color: #4a6c89; }

    .dropdown { position: relative; }

    .dropbtn {
      background: none;
      border: 1px solid #fff;
      padding: 8px 14px;
      color: white;
      font-size: 1.2rem;
      border-radius: 6px;
      cursor: pointer;
      transition: background 0.3s;
    }

    .dropbtn:hover { background: #4a6c89; }

    .dropdown-content {
      display: none;
      position: absolute;
      right: 0;
      background-color: #f9f9f9;
      min-width: 160px;
      border-radius: 6px;
      box-shadow: 0px 8px 16px rgba(0, 0, 0, 0.2);
      overflow: hidden;
      z-index: 10;
    }

    .dropdown-content a {
      color: #333;
      padding: 10px 16px;
      display: block;
      text-decoration: none;
    }

    .dropdown-content a:hover { background-color: #eee; }
    .dropdown:hover .dropdown-content { display: block; }

    /* MAIN CONTENT */
    .main-content {
      flex: 1;
      display: flex;
      justify-content: center;
      align-items: center;
      padding: 2rem 1rem;
    }

    .card {
      max-width: 500px;
      width: 100%;
      background: rgba(0, 0, 0, 0.25);
      border: 1px solid rgba(255, 255, 255, 0.3);
      backdrop-filter: blur(10px);
      border-radius: 15px;
      box-shadow: 0 4px 25px rgba(0, 0, 0, 0.15);
      padding: 2rem;
      color: white;
    }

    label { font-weight: 500; }
    input, textarea {
      background: rgba(255, 255, 255, 0.15);
      color: #fff;
      border: none;
    }
    input::placeholder, textarea::placeholder { color: #ddd; }

    .btn-primary {
      background-color: #2563eb;
      border: none;
      font-weight: 600;
    }
    .btn-primary:hover { background-color: #1e40af; }

    .alert {
      background: rgba(0, 0, 0, 0.4);
      border: none;
      color: white;
    }
  </style>
</head>

<body>
  <!-- HEADER -->
  <header>
    <div class="container header-content">
      <nav>
        <a href="../index.php" class="logo-text">Aimazon LMS</a>
        <ul class="nav-links-right">
          <li><a href="cart.php" class="nav-link">🛒 0</a></li>
          <li>
            <div class="dropdown">
              <button class="dropbtn">☰</button>
              <div class="dropdown-content">
                <a href="index1.php">Home</a>
                <a href="index1.php">Profile</a>
                <a href="../AimazonAboutUs.php">About Us</a>
                <a href="contactsuppot.php">Contact</a>
                <a href="logout.php">Logout</a>
              </div>
            </div>
          </li>
        </ul>
      </nav>
    </div>
  </header>

  <!-- MAIN -->
  <div class="main-content">
    <div class="card">
      <h3 class="text-center mb-4">Contact Support</h3>

      <?php if (!empty($message)): ?>
        <div class="alert alert-info text-center"><?= htmlspecialchars($message) ?></div>
      <?php endif; ?>

      <form method="POST" action="">
        <div class="mb-3">
          <label for="name" class="form-label">Your Name</label>
          <input type="text" class="form-control" id="name" name="name" placeholder="Juan Dela Cruz" required>
        </div>

        <div class="mb-3">
          <label for="email" class="form-label">Your Email</label>
          <input type="email" class="form-control" id="email" name="email" placeholder="juan@example.com" required>
        </div>

        <div class="mb-3">
          <label for="subject" class="form-label">Subject</label>
          <input type="text" class="form-control" id="subject" name="subject" placeholder="Subject or Concern">
        </div>

        <div class="mb-3">
          <label for="message" class="form-label">Message</label>
          <textarea class="form-control" id="message" name="message" rows="4" placeholder="Describe your issue..." required></textarea>
        </div>

        <div class="d-flex justify-content-between">
          <a href="../login/indexlogin.php" class="btn btn-secondary">← Back</a>
          <button type="submit" class="btn btn-primary" name="submit">Send Message</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Bootstrap JS -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
