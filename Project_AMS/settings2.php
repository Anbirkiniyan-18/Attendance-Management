<?php
session_start(); // Start the session at the top

$host = 'localhost';
$username = 'root';  // Replace with your MySQL username
$password = '';      // Replace with your MySQL password
$dbname = 'geuzou';

$conn = new mysqli($host, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$change_password_message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    // Sanitize and trim the input fields
    $current_password = trim($_POST['current_password']);
    $new_password = trim($_POST['new_password']);
    $confirm_password = trim($_POST['confirm_password']);

    // Validate inputs
    if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
        $change_password_message = "<p class='notification is-danger'>All fields are required.</p>";
    } elseif ($new_password !== $confirm_password) {
        $change_password_message = "<p class='notification is-danger'>New password and confirm password do not match.</p>";
    } elseif (strlen($new_password) < 6) {
        $change_password_message = "<p class='notification is-danger'>New password must be at least 6 characters long.</p>";
    } else {
        // Debugging: Check if session variable is set properly
        if (!isset($_SESSION['assistant_loggedin'])) {
            $change_password_message = "<p class='notification is-danger'>Session username is not set. Please log in again.</p>";
        } else {
            $username = $_SESSION['assistant_username'];
            
            // Fetch the current user's hashed password
            $stmt = $conn->prepare("SELECT password FROM directors WHERE username = ?");
            $stmt->bind_param("s", $username); // Use the username from the session
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows === 1) {
                $row = $result->fetch_assoc();
                $hashed_password = $row['password'];

                // Verify the current password
                if (password_verify($current_password, $hashed_password)) {
                    // Hash the new password
                    $new_hashed_password = password_hash($new_password, PASSWORD_DEFAULT);

                    // Update the password in the database
                    $update_stmt = $conn->prepare("UPDATE directors SET password = ? WHERE username = ?");
                    $update_stmt->bind_param("ss", $new_hashed_password, $username);
                    if ($update_stmt->execute()) {
                        $change_password_message = "<p class='notification is-success'>Password changed successfully!</p>";
                    } else {
                        $change_password_message = "<p class='notification is-danger'>Failed to change password. Please try again.</p>";
                    }
                    $update_stmt->close();
                } else {
                    $change_password_message = "<p class='notification is-danger'>Current password is incorrect.</p>";
                }
            } else {
                $change_password_message = "<p class='notification is-danger'>User not found.</p>";
            }
            $stmt->close();
        }
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Assistant Director Settings</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bulma@0.9.4/css/bulma.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        body {
            background-color: #f5f7fa;
        }
        .content-area {
            margin-left: 260px;
            padding-top: 80px;
        }
        .card-header {
            background: linear-gradient(90deg, #4a90e2, #357abd);
            color: white;
            cursor: pointer;
        }
        .card-content {
            display: none;
        }
        .card-content.is-active {
            display: block;
        }
        .button.is-custom {
            background-color: #2a5f55;
            color: white;
            border: none;
        }
        .button.is-custom:hover {
            background-color: #1e4b43;
        }
    </style>
</head>
<body>
    <?php include 'navbar2.php'; ?>
    <?php include 'sidebar2.php'; ?>

    <section class="section content-area">
        <div class="container">
            <h1 class="title">Assistant Director Settings</h1>
            <p class="subtitle">Manage your account settings here.</p>

            <!-- Change Password Section -->
            <div class="card">
                <header class="card-header" onclick="toggleSection(this)">
                    <p class="card-header-title">Change Password</p>
                    <button class="card-header-icon" aria-label="more options">
                        <span class="icon">
                            <i class="fas fa-angle-down" aria-hidden="true"></i>
                        </span>
                    </button>
                </header>
                <div class="card-content">
                    <div class="content">
                        <?php echo $change_password_message; ?>
                        <form method="POST" action="">
                            <div class="field">
                                <label class="label">Current Password</label>
                                <div class="control">
                                    <input class="input" type="password" name="current_password" required>
                                </div>
                            </div>
                            <div class="field">
                                <label class="label">New Password</label>
                                <div class="control">
                                    <input class="input" type="password" name="new_password" required>
                                </div>
                            </div>
                            <div class="field">
                                <label class="label">Confirm New Password</label>
                                <div class="control">
                                    <input class="input" type="password" name="confirm_password" required>
                                </div>
                            </div>
                            <div class="field">
                                <div class="control">
                                    <button class="button is-custom" type="submit" name="change_password">Change Password</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <footer class="footer content-area">
        <div class="content has-text-centered">
            <p>Hostel Attendance System | Built with PHP, MySQL, and Bulma</p>
        </div>
    </footer>

    <script>
        function toggleSection(header) {
            const content = header.nextElementSibling;
            const icon = header.querySelector('.icon i');
            content.classList.toggle('is-active');
            icon.classList.toggle('fa-angle-down');
            icon.classList.toggle('fa-angle-up');
        }

        // Automatically open the section if there's a message
        document.addEventListener('DOMContentLoaded', () => {
            <?php if (!empty($change_password_message)): ?>
                const cardHeader = document.querySelector('.card-header');
                const content = cardHeader.nextElementSibling;
                const icon = cardHeader.querySelector('.icon i');
                content.classList.add('is-active');
                icon.classList.remove('fa-angle-down');
                icon.classList.add('fa-angle-up');
            <?php endif; ?>
        });
    </script>
</body>
</html>
