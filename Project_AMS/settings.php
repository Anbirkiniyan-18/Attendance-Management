<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header("Location: login.php");
    exit;
}

// Check if admin session variable is set
if (!isset($_SESSION['admin'])) {
    die("Error: Admin username not set in session.");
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

// Fetch admin details
$adminUsername = $_SESSION['admin'];
try {
    $stmt = $pdo->prepare("SELECT username, first_name, last_name, email, phone, password, notifications_enabled FROM admin_profiles WHERE username = :username");
    $stmt->bindParam(':username', $adminUsername);
    if (!$stmt->execute()) {
        die("Error: Failed to execute query: " . implode(", ", $stmt->errorInfo()));
    }
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$admin) {
        die("Error: No admin found with username '$adminUsername'.");
    }
} catch (PDOException $e) {
    die("Query error: " . $e->getMessage());
}

// Fetch students for the Promote Students section
try {
    $stmt = $pdo->prepare("SELECT id, student_id, first_name, last_name, year FROM students_list");
    $stmt->execute();
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Error fetching students: " . $e->getMessage());
}

// Fetch all directors for the Delete Directors section
try {
    $stmt = $pdo->prepare("SELECT id, username FROM directors");
    $stmt->execute();
    $directors = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Error fetching directors: " . $e->getMessage());
}

// Handle form submissions
$message = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Existing: Update Password
    if (isset($_POST['action']) && $_POST['action'] === 'update_password') {
        $newPassword = trim($_POST['password']);
        $confirmPassword = trim($_POST['confirm_password']);

        if (!empty($newPassword) && $newPassword === $confirmPassword) {
            try {
                $sql = "UPDATE admin_profiles SET password = :password WHERE username = :username";
                $stmt = $pdo->prepare($sql);
                $stmt->bindParam(':password', $newPassword);
                $stmt->bindParam(':username', $adminUsername);
                if ($stmt->execute()) {
                    $message = "<p class='notification is-success'>Password updated successfully!</p>";
                    $stmt = $pdo->prepare("SELECT username, first_name, last_name, email, phone, password, notifications_enabled FROM admin_profiles WHERE username = :username");
                    $stmt->bindParam(':username', $adminUsername);
                    $stmt->execute();
                    $admin = $stmt->fetch(PDO::FETCH_ASSOC);
                } else {
                    $message = "<p class='notification is-danger'>Failed to update password.</p>";
                }
            } catch (PDOException $e) {
                $message = "<p class='notification is-danger'>Update error: " . $e->getMessage() . "</p>";
            }
        } elseif (!empty($newPassword) && $newPassword !== $confirmPassword) {
            $message = "<p class='notification is-danger'>Passwords do not match.</p>";
        }
    }

    // Existing: Update Notifications
    elseif (isset($_POST['action']) && $_POST['action'] === 'update_notifications') {
        $newNotifications = isset($_POST['notifications_enabled']) ? 1 : 0;
        try {
            $sql = "UPDATE admin_profiles SET notifications_enabled = :notifications_enabled WHERE username = :username";
            $stmt = $pdo->prepare($sql);
            $stmt->bindParam(':notifications_enabled', $newNotifications, PDO::PARAM_INT);
            $stmt->bindParam(':username', $adminUsername);
            if ($stmt->execute()) {
                $message = "<p class='notification is-success'>Notification settings updated successfully!</p>";
                $stmt = $pdo->prepare("SELECT username, first_name, last_name, email, phone, password, notifications_enabled FROM admin_profiles WHERE username = :username");
                $stmt->bindParam(':username', $adminUsername);
                $stmt->execute();
                $admin = $stmt->fetch(PDO::FETCH_ASSOC);
            } else {
                $message = "<p class='notification is-danger'>Failed to update notification settings.</p>";
            }
        } catch (PDOException $e) {
            $message = "<p class='notification is-danger'>Update error: " . $e->getMessage() . "</p>";
        }
    }

    // Existing: Promote All Students
    elseif (isset($_POST['action']) && $_POST['action'] === 'promote_all_students') {
        try {
            $sql = "UPDATE students_list SET year = year + 1";
            $stmt = $pdo->prepare($sql);
            if ($stmt->execute()) {
                $message = "<p class='notification is-success'>All students promoted successfully!</p>";
                // Refresh students list
                $stmt = $pdo->prepare("SELECT id, student_id, first_name, last_name, year FROM students_list");
                $stmt->execute();
                $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
            } else {
                $message = "<p class='notification is-danger'>Failed to promote students.</p>";
            }
        } catch (PDOException $e) {
            $message = "<p class='notification is-danger'>Error promoting students: " . $e->getMessage() . "</p>";
        }
    }

    // Existing: Promote Selected Students
    elseif (isset($_POST['action']) && $_POST['action'] === 'promote_selected_students') {
        if (isset($_POST['selected_students']) && is_array($_POST['selected_students'])) {
            $selectedStudents = $_POST['selected_students'];
            try {
                $placeholders = implode(',', array_fill(0, count($selectedStudents), '?'));
                $sql = "UPDATE students_list SET year = year + 1 WHERE id IN ($placeholders)";
                $stmt = $pdo->prepare($sql);
                foreach ($selectedStudents as $index => $studentId) {
                    $stmt->bindValue($index + 1, $studentId, PDO::PARAM_INT);
                }
                if ($stmt->execute()) {
                    $message = "<p class='notification is-success'>Selected students promoted successfully!</p>";
                    // Refresh students list
                    $stmt = $pdo->prepare("SELECT id, student_id, first_name, last_name, year FROM students_list");
                    $stmt->execute();
                    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
                } else {
                    $message = "<p class='notification is-danger'>Failed to promote selected students.</p>";
                }
            } catch (PDOException $e) {
                $message = "<p class='notification is-danger'>Error promoting selected students: " . $e->getMessage() . "</p>";
            }
        } else {
            $message = "<p class='notification is-warning'>No students selected for promotion.</p>";
        }
    }

    // Updated: Delete Directors
    elseif (isset($_POST['action']) && $_POST['action'] === 'delete_directors') {
        if (isset($_POST['selected_directors']) && is_array($_POST['selected_directors'])) {
            $selectedDirectors = $_POST['selected_directors'];
            try {
                $placeholders = implode(',', array_fill(0, count($selectedDirectors), '?'));
                $sql = "DELETE FROM directors WHERE id IN ($placeholders)";
                $stmt = $pdo->prepare($sql);
                foreach ($selectedDirectors as $index => $directorId) {
                    $stmt->bindValue($index + 1, $directorId, PDO::PARAM_INT);
                }
                if ($stmt->execute()) {
                    $message = "<p class='notification is-success'>Selected directors deleted successfully!</p>";
                    // Refresh directors list
                    $stmt = $pdo->prepare("SELECT id, username FROM directors");
                    $stmt->execute();
                    $directors = $stmt->fetchAll(PDO::FETCH_ASSOC);
                } else {
                    $message = "<p class='notification is-danger'>Failed to delete directors.</p>";
                }
            } catch (PDOException $e) {
                $message = "<p class='notification is-danger'>Error deleting directors: " . $e->getMessage() . "</p>";
            }
        } else {
            $message = "<p class='notification is-warning'>No directors selected for deletion.</p>";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Settings</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bulma@0.9.4/css/bulma.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        .content-area { 
            margin-left: 260px; 
            padding: 40px 20px; 
            background: #f5f7fa; 
            min-height: 100vh; 
            transition: margin-left 0.3s ease; 
        }
        .settings-container { 
            max-width: 800px; 
            margin: 0 auto; 
        }
        .settings-card { 
            border-radius: 12px; 
            box-shadow: 0 12px 24px rgba(0, 0, 0, 0.15); 
            background: #fff; 
            overflow: hidden; 
            transition: transform 0.3s ease, box-shadow 0.3s ease; 
        }
        .settings-card:hover { 
            transform: translateY(-5px); 
            box-shadow: 0 16px 32px rgba(0, 0, 0, 0.2); 
        }
        .settings-header { 
            background: linear-gradient(135deg, #4a90e2, #357abd); 
            color: white; 
            padding: 3rem 2rem; 
            text-align: center; 
            position: relative; 
            overflow: hidden; 
        }
        .settings-header::after { 
            content: ''; 
            position: absolute; 
            bottom: -50px; 
            left: 0; 
            width: 100%; 
            height: 100px; 
            background: rgba(255, 255, 255, 0.15); 
            transform: skewY(-5deg); 
        }
        .settings-header h1 { 
            font-size: 2rem; 
            margin-bottom: 0.5rem; 
            text-shadow: 1px 1px 3px rgba(0, 0, 0, 0.2); 
            animation: fadeInDown 1s ease; 
        }
        .settings-header p { 
            font-size: 1rem; 
            opacity: 0.9; 
            animation: fadeIn 1.2s ease; 
        }
        .settings-content { 
            padding: 2.5rem; 
        }
        .settings-section { 
            margin-bottom: 1.5rem; 
            border: 1px solid #e5e7eb; 
            border-radius: 8px; 
            overflow: hidden; 
            transition: all 0.3s ease; 
        }
        .section-header { 
            background: #f9fafb; 
            padding: 1.25rem 1.5rem; 
            cursor: pointer; 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            transition: background 0.3s ease, transform 0.3s ease; 
        }
        .section-header:hover { 
            background: #f1f3f5; 
            transform: translateY(-2px); 
        }
        .section-header h2 { 
            font-size: 1.25rem; 
            color: #333; 
            margin: 0; 
            display: flex; 
            align-items: center; 
            gap: 0.75rem; 
        }
        .section-header h2 i { 
            color: #4a90e2; 
            transition: transform 0.3s ease; 
        }
        .section-header .toggle-icon { 
            transition: transform 0.3s ease; 
        }
        .section-header.active .toggle-icon { 
            transform: rotate(180deg); 
        }
        .section-content { 
            display: none; 
            padding: 1.5rem; 
            background: #fff; 
            animation: slideDown 0.5s ease forwards; 
        }
        .section-content.active { 
            display: block; 
        }
        .field { 
            margin-bottom: 1.5rem; 
        }
        .input, .checkbox { 
            transition: all 0.3s ease; 
        }
        .input:focus { 
            border-color: #4a90e2; 
            box-shadow: 0 0 0 3px rgba(74, 144, 226, 0.15); 
            transform: scale(1.01); 
        }
        .control.has-icons-left .icon { 
            color: #4a90e2; 
        }
        .button { 
            transition: background-color 0.3s ease, transform 0.2s ease, box-shadow 0.3s ease; 
            border-radius: 6px; 
        }
        .button:hover { 
            transform: translateY(-3px); 
            box-shadow: 0 6px 12px rgba(0, 0, 0, 0.15); 
        }
        .button.is-primary { 
            background: #2a5f55; 
        }
        .button.is-primary:hover { 
            background: #3a7f75; 
        }
        .button.is-info { 
            background: #4a90e2; 
        }
        .button.is-info:hover { 
            background: #5aa0e8; 
        }
        .button.is-danger { 
            background: #e74c3c; 
        }
        .button.is-danger:hover { 
            background: #ff6655; 
        }
        .table { 
            margin-bottom: 1.5rem; 
            border-radius: 6px; 
            overflow: hidden; 
        }
        .table th, .table td { 
            vertical-align: middle; 
            padding: 0.75rem; 
        }
        .table th { 
            background: #f9fafb; 
            color: #333; 
        }
        .table td { 
            color: #666; 
        }
        .table tr:hover { 
            background: #f1f3f5; 
        }
        .checkbox { 
            margin-right: 0.5rem; 
        }
        @keyframes fadeInDown {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 0.9; }
        }
        @keyframes slideDown {
            from { opacity: 0; max-height: 0; }
            to { opacity: 1; max-height: 1000px; }
        }
        @media (max-width: 768px) {
            .content-area { 
                margin-left: 0; 
                padding: 20px; 
            }
            .settings-container { 
                max-width: 100%; 
            }
            .settings-header { 
                padding: 2rem 1rem; 
            }
            .settings-header h1 { 
                font-size: 1.5rem; 
            }
            .settings-header p { 
                font-size: 0.9rem; 
            }
            .settings-content { 
                padding: 1.5rem; 
            }
            .section-header h2 { 
                font-size: 1.1rem; 
            }
            .section-header h2 i { 
                font-size: 1rem; 
            }
            .table { 
                font-size: 0.9rem; 
            }
            .table th, .table td { 
                padding: 0.5rem; 
            }
        }
    </style>
</head>
<body>
    <?php include 'navbar.php'; ?>
    <?php include 'sidebar.php'; ?>

    <section class="section content-area">
        <div class="settings-container">
            <div class="settings-card">
                <!-- Header -->
                <div class="settings-header">
                    <h1 class="title is-3 has-text-white">Settings</h1>
                    <p class="subtitle is-6 has-text-white">Fine-tune your account preferences</p>
                </div>

                <!-- Content -->
                <div class="settings-content">
                    <?php echo $message; ?>

                    <!-- Change Password Section -->
                    <div class="settings-section">
                        <div class="section-header active">
                            <h2><i class="fas fa-lock"></i> Change Password</h2>
                            <span class="toggle-icon"><i class="fas fa-chevron-down"></i></span>
                        </div>
                        <div class="section-content active">
                            <form method="POST" action="">
                                <input type="hidden" name="action" value="update_password">
                                <div class="field">
                                    <label class="label">New Password</label>
                                    <div class="control has-icons-left">
                                        <input class="input" type="password" name="password" placeholder="Enter new password">
                                        <span class="icon is-small is-left"><i class="fas fa-lock"></i></span>
                                    </div>
                                </div>
                                <div class="field">
                                    <label class="label">Confirm New Password</label>
                                    <div class="control has-icons-left">
                                        <input class="input" type="password" name="confirm_password" placeholder="Confirm new password">
                                        <span class="icon is-small is-left"><i class="fas fa-lock"></i></span>
                                    </div>
                                </div>
                                <div class="field">
                                    <div class="control">
                                        <button class="button is-primary is-fullwidth" type="submit">Update Password</button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Profile Settings Section -->
                    <div class="settings-section">
                        <div class="section-header">
                            <h2><i class="fas fa-user-cog"></i> Profile Settings</h2>
                            <span class="toggle-icon"><i class="fas fa-chevron-down"></i></span>
                        </div>
                        <div class="section-content">
                            <div class="field">
                                <label class="label">Edit Your Profile</label>
                                <div class="control">
                                    <a href="profile.php" class="button is-info is-fullwidth">
                                        <i class="fas fa-user-edit mr-2"></i> Go to Profile Settings
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Notifications Section -->
                    <div class="settings-section">
                        <div class="section-header">
                            <h2><i class="fas fa-bell"></i> Notifications</h2>
                            <span class="toggle-icon"><i class="fas fa-chevron-down"></i></span>
                        </div>
                        <div class="section-content">
                            <form method="POST" action="">
                                <input type="hidden" name="action" value="update_notifications">
                                <div class="field">
                                    <label class="label">Email Notifications</label>
                                    <div class="control">
                                        <label class="checkbox">
                                            <input type="checkbox" name="notifications_enabled" <?php echo $admin['notifications_enabled'] ? 'checked' : ''; ?>>
                                            Receive email notifications
                                        </label>
                                    </div>
                                </div>
                                <div class="field">
                                    <div class="control">
                                        <button class="button is-primary is-fullwidth" type="submit">Save Notification Settings</button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Promote Students Section -->
                    <div class="settings-section">
                        <div class="section-header">
                            <h2><i class="fas fa-graduation-cap"></i> Promote Students</h2>
                            <span class="toggle-icon"><i class="fas fa-chevron-down"></i></span>
                        </div>
                        <div class="section-content">
                            <!-- Promote All Students -->
                            <form method="POST" action="">
                                <input type="hidden" name="action" value="promote_all_students">
                                <div class="field">
                                    <label class="label">Promote All Students</label>
                                    <div class="control">
                                        <button class="button is-primary is-fullwidth" type="submit">Promote All Students</button>
                                    </div>
                                </div>
                            </form>

                            <!-- Promote Selected Students -->
                            <form method="POST" action="">
                                <input type="hidden" name="action" value="promote_selected_students">
                                <div class="field">
                                    <label class="label">Promote Selected Students</label>
                                    <?php if (empty($students)): ?>
                                        <p>No students found.</p>
                                    <?php else: ?>
                                        <table class="table is-fullwidth is-hoverable">
                                            <thead>
                                                <tr>
                                                    <th>Select</th>
                                                    <th>Student ID</th>
                                                    <th>Name</th>
                                                    <th>Year</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($students as $student): ?>
                                                    <tr>
                                                        <td>
                                                            <input type="checkbox" name="selected_students[]" value="<?php echo $student['id']; ?>">
                                                        </td>
                                                        <td><?php echo htmlspecialchars($student['student_id']); ?></td>
                                                        <td><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></td>
                                                        <td><?php echo htmlspecialchars($student['year']); ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    <?php endif; ?>
                                </div>
                                <div class="field">
                                    <div class="control">
                                        <button class="button is-primary is-fullwidth" type="submit">Promote Selected Students</button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Updated: Delete Directors Section -->
                    <div class="settings-section">
                        <div class="section-header">
                            <h2><i class="fas fa-users-cog"></i> Delete Directors</h2>
                            <span class="toggle-icon"><i class="fas fa-chevron-down"></i></span>
                        </div>
                        <div class="section-content">
                            <!-- Delete Directors -->
                            <form method="POST" action="">
                                <input type="hidden" name="action" value="delete_directors">
                                <div class="field">
                                    <label class="label">Delete Directors</label>
                                    <?php if (empty($directors)): ?>
                                        <p>No directors found.</p>
                                    <?php else: ?>
                                        <table class="table is-fullwidth is-hoverable">
                                            <thead>
                                                <tr>
                                                    <th>Select</th>
                                                    <th>Username</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($directors as $director): ?>
                                                    <tr>
                                                        <td>
                                                            <input type="checkbox" name="selected_directors[]" value="<?php echo $director['id']; ?>">
                                                        </td>
                                                        <td><?php echo htmlspecialchars($director['username']); ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    <?php endif; ?>
                                </div>
                                <div class="field">
                                    <div class="control">
                                        <button class="button is-danger is-fullwidth" type="submit">Delete Selected Directors</button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <footer class="footer content-area">
        <div class="content has-text-centered">
            <p>Hostel Attendance System | Made with Love</p>
        </div>
    </footer>

    <script>
        // Collapsible sections with smooth scroll
        document.querySelectorAll('.section-header').forEach(header => {
            header.addEventListener('click', () => {
                const content = header.nextElementSibling;
                const isActive = content.classList.contains('active');

                // Close all sections
                document.querySelectorAll('.section-content').forEach(c => c.classList.remove('active'));
                document.querySelectorAll('.section-header').forEach(h => h.classList.remove('active'));

                // Open clicked section if it wasn't already active
                if (!isActive) {
                    content.classList.add('active');
                    header.classList.add('active');

                    // Smooth scroll to the section
                    setTimeout(() => {
                        header.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    }, 300);
                }
            });
        });
    </script>
</body>
</html>