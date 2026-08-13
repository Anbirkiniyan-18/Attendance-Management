<?php
// Start the session
session_start();

// Redirect to dashboard if already logged in
if (isset($_SESSION['loggedin']) && $_SESSION['loggedin'] === true) {
    header("Location: dashboard.php"); // Changed to dashboard.php as per your code
    exit;
}

// Database connection
$host = 'localhost';
$dbname = 'geuzou';
$username = 'root'; // Replace with your DB username
$password = '';     // Replace with your DB password

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Handle form submission
$error = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $inputUsername = trim($_POST['username']);
    $inputPassword = trim($_POST['password']);

    if (!empty($inputUsername) && !empty($inputPassword)) {
        // Prepare and execute the query
        $stmt = $pdo->prepare("SELECT * FROM admin WHERE username = :username AND password = :password");
        $stmt->bindParam(':username', $inputUsername);
        $stmt->bindParam(':password', $inputPassword); // Note: Plaintext password (consider hashing later)
        $stmt->execute();

        if ($stmt->rowCount() == 1) {
            // Login successful
            $_SESSION['loggedin'] = true;
            $_SESSION['admin'] = $inputUsername; // Store username in session
            header("Location: dashboard.php");
            exit;
        } else {
            $error = "Invalid username or password!";
        }
    } else {
        $error = "Both fields are required!";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="style2.css">
    <title>Admin Login</title>
</head>
<body>
    <div class="login-container">
        <form action="" method="POST">
            <?php if (!empty($error)): ?>
                <p style="color:red;"><?php echo htmlspecialchars($error); ?></p>
            <?php endif; ?>
            <img src="img/admin_logo2.jpeg" alt="admin_logo">
            <div class="form-group">
                <input type="text" id="username" name="username" placeholder="Username" required>
            </div>
            <div class="form-group">
                <input type="password" id="password" name="password" placeholder="Password" required>
            </div>
            <button type="submit" class="btn">Login</button>
        </form>
        <br/>
        <!-- <div class="go-back"><a href="index.html">Go back</a></div> -->
        <div class="footer">© 2025 Admin Panel</div>
    </div>
</body>
</html>