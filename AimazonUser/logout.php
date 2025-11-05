<?php
session_start();  // Start the session

// Show a confirmation dialog using JavaScript
echo "<script>
    var result = confirm('Are you sure you want to log out?');
    if (result) {
        // If the user clicks 'OK', logout and redirect
        window.location.href = 'http://localhost/Aimazon/login/indexlogin.php';
    } else {
        // If the user clicks 'Cancel', stay on the current page
        window.location.href = 'http://localhost/Aimazon/AimazonUser/index1.php';  // Or replace with your desired page
    }
</script>";
exit;
?>
