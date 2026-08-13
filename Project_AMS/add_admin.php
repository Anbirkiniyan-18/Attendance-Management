<!-- add_admin.php -->
<?php
session_start();

if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header("Location: admin.php");
    exit;
}

// Database connection (adjust credentials as needed)
$conn = new mysqli("localhost", "root", "", "geuzou");

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    $re_password = trim($_POST['re_password']);

    // Server-side validation
    $errors = [];
    if (empty($username)) {
        $errors[] = "Username is required.";
    }
    if (empty($password)) {
        $errors[] = "Password is required.";
    }
    if ($password !== $re_password) {
        $errors[] = "Passwords do not match.";
    }
    if (strlen($password) < 6) {
        $errors[] = "Password must be at least 6 characters long.";
    }

    // If no errors, proceed to store in database
    if (empty($errors)) {
        // Hash the password for security
        $hashed_password = $password;

        // Prepare and execute SQL query
        $stmt = $conn->prepare("INSERT INTO directors (username, password) VALUES (?, ?)");
        $stmt->bind_param("ss", $username, $hashed_password);

        if ($stmt->execute()) {
            $success = "Assistant Director added successfully!";
        } else {
            $errors[] = "Error adding director: " . $conn->error;
        }

        $stmt->close();
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Assistant Directors</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bulma@0.9.4/css/bulma.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
</head>
<body>
    <?php include 'navbar.php'; ?>
    <?php include 'sidebar.php'; ?>

    <section class="section" style="margin-left: 260px; padding-top: 70px;">
        <div class="container">
            <h1 class="title">Add Assistant Directors</h1>

            <!-- Display success or error messages -->
            <?php if (isset($success)): ?>
                <div class="notification is-success">
                    <?php echo $success; ?>
                </div>
            <?php endif; ?>
            <?php if (!empty($errors)): ?>
                <div class="notification is-danger">
                    <ul>
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo $error; ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <!-- Form -->
            <form action="add_admin.php" method="POST" onsubmit="return validateForm()">
                <div class="field">
                    <label class="label">Username</label>
                    <div class="control">
                        <input class="input" type="text" name="username" id="username" placeholder="Enter username" value="<?php echo isset($username) ? htmlspecialchars($username) : ''; ?>" required>
                    </div>
                </div>

                <div class="field">
                    <label class="label">Password</label>
                    <div class="control">
                        <input class="input" type="password" name="password" id="password" placeholder="Enter password" required>
                    </div>
                </div>

                <div class="field">
                    <label class="label">Re-enter Password</label>
                    <div class="control">
                        <input class="input" type="password" name="re_password" id="re_password" placeholder="Re-enter password" required>
                    </div>
                </div>

                <div class="field">
                    <div class="control">
                        <button class="button is-primary" type="submit">Add Assistant Director</button>
                    </div>
                </div>
            </form>
        </div>
    </section>

    <!-- Client-side validation script -->
    <script>
        function validateForm() {
            const password = document.getElementById('password').value;
            const rePassword = document.getElementById('re_password').value;
            const username = document.getElementById('username').value;

            if (username.trim() === "") {
                alert("Username is required.");
                return false;
            }
            if (password.length < 6) {
                alert("Password must be at least 6 characters long.");
                return false;
            }
            if (password !== rePassword) {
                alert("Passwords do not match.");
                return false;
            }
            return true;
        }
    </script>
</body>
</html>