<?php
// Start the session to use session variables
session_start();

// Database connection
$host = 'localhost'; // Replace with your database host
$dbname = 'geuzou'; // Replace with your database name
$username = 'root'; // Replace with your database username
$password = ''; // Replace with your database password

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Check if the form is submitted
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $inputUsername = $_POST['username'];
    $inputPassword = $_POST['password'];

    if (!empty($inputUsername) && !empty($inputPassword)) {
        // Prepare and execute the SQL query to validate the credentials
        $stmt = $pdo->prepare("SELECT * FROM admin WHERE username = :username AND password = :password");
        $stmt->bindParam(':username', $inputUsername);
        $stmt->bindParam(':password', $inputPassword); // Assuming the password is not hashed (hashing is recommended)
        $stmt->execute();

        if ($stmt->rowCount() == 1) {
            // Login successful
            $_SESSION['admin'] = $inputUsername; // Store session variable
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
        <?php if (!empty($error)) echo "<p style='color:red;'>$error</p>"; ?>
            <img src="img/admin_logo2.jpeg" alt="admin_logo">
            <div class="form-group">
                <input type="text" id="username" name="username" placeholder="Username" required>
            </div>
            <div class="form-group">
                <input type="password" id="password" name="password" placeholder="Password" required>
            </div>
            <button type="submit" class="btn">Login</button>
        </form>
        <div class="footer">&copy; 2025 Admin Panel</div>
    </div>
</body>
</html>
