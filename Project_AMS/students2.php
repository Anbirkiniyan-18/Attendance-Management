<?php
// Start the session
session_start();

// Check if the user is logged in
if (!isset($_SESSION['assistant_loggedin']) || $_SESSION['assistant_loggedin'] !== true) {
    // Redirect to login page if not logged in
    header("Location: admin2.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Assistant Director Dashboard</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bulma@0.9.4/css/bulma.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        .content-area { margin-left: 260px; padding-top: 80px; }
    </style>
</head>
<body>
    <?php include 'navbar2.php'; ?>
    <?php include 'sidebar2.php'; ?>

    <section class="section content-area">
        <div class="container">
            <h1 class="title">Ready For Every Good Work</h1>
            <p class="subtitle">Student management coming soon, mate!</p>
            <a href="register_student2.php" class="button is-primary">Register New Student</a>
        </div>
    </section>

    <footer class="footer content-area">
        <div class="content has-text-centered">
            <p>Hostel Attendance System | Built with CodeIgniter 3, MySQL, and Bulma</p>
        </div>
    </footer>

    <script src="https://kit.fontawesome.com/a076d05399.js" crossorigin="anonymous"></script>
</body>
</html>
