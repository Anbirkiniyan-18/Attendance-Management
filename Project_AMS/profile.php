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
    $stmt = $pdo->prepare("SELECT username, first_name, last_name, gender, birth_date, email, phone, address, description, image FROM admin_profiles WHERE username = :username");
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

// Handle form submission for editing
$message = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Handle image upload (profile picture)
    if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
        $uploadDir = 'uploads/';
        // Create uploads directory if it doesn't exist
        if (!is_dir($uploadDir)) {
            if (!mkdir($uploadDir, 0777, true)) {
                $message .= "<p class='notification is-danger'>Failed to create uploads directory.</p>";
            }
        }

        // Validate file
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
        $maxFileSize = 5 * 1024 * 1024; // 5MB
        $fileType = mime_content_type($_FILES['image']['tmp_name']);
        $fileSize = $_FILES['image']['size'];

        if (!in_array($fileType, $allowedTypes)) {
            $message .= "<p class='notification is-danger'>Invalid file type. Only JPEG, PNG, and GIF are allowed.</p>";
        } elseif ($fileSize > $maxFileSize) {
            $message .= "<p class='notification is-danger'>File size exceeds 5MB limit.</p>";
        } elseif ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {
            $message .= "<p class='notification is-danger'>File upload error: " . $_FILES['image']['error'] . "</p>";
        } else {
            $imageName = uniqid() . '-' . basename($_FILES['image']['name']);
            $uploadFile = $uploadDir . $imageName;
            if (move_uploaded_file($_FILES['image']['tmp_name'], $uploadFile)) {
                $newImage = $uploadFile;
                try {
                    $sql = "UPDATE admin_profiles SET image = :image WHERE username = :username";
                    $stmt = $pdo->prepare($sql);
                    $stmt->bindParam(':image', $newImage);
                    $stmt->bindParam(':username', $adminUsername);
                    if ($stmt->execute()) {
                        $admin['image'] = $newImage; // Update local variable
                        $message .= "<p class='notification is-success'>Profile image updated successfully!</p>";
                    } else {
                        $message .= "<p class='notification is-danger'>Failed to update profile image in database.</p>";
                    }
                } catch (PDOException $e) {
                    $message .= "<p class='notification is-danger'>Database error: " . $e->getMessage() . "</p>";
                }
            } else {
                $message .= "<p class='notification is-danger'>Failed to move uploaded file.</p>";
            }
        }
    }

    // Handle profile details update
    if (isset($_POST['first_name'])) {
        $newFirstName = trim($_POST['first_name']);
        $newLastName = trim($_POST['last_name']);
        $newGender = trim($_POST['gender']);
        $newBirthDate = trim($_POST['birth_date']);
        $newEmail = trim($_POST['email']);
        $newPhone = trim($_POST['phone']);
        $newAddress = trim($_POST['address']);
        $newDescription = trim($_POST['description']);
        $newPassword = trim($_POST['password']);

        $updates = [];
        $params = [':username' => $adminUsername];
        if (!empty($newFirstName)) {
            $updates[] = "first_name = :first_name";
            $params[':first_name'] = $newFirstName;
        }
        if (!empty($newLastName)) {
            $updates[] = "last_name = :last_name";
            $params[':last_name'] = $newLastName;
        }
        if (!empty($newGender)) {
            $updates[] = "gender = :gender";
            $params[':gender'] = $newGender;
        }
        if (!empty($newBirthDate)) {
            $updates[] = "birth_date = :birth_date";
            $params[':birth_date'] = $newBirthDate;
        }
        if (!empty($newEmail)) {
            $updates[] = "email = :email";
            $params[':email'] = $newEmail;
        }
        if (!empty($newPhone)) {
            $updates[] = "phone = :phone";
            $params[':phone'] = $newPhone;
        }
        if (!empty($newAddress)) {
            $updates[] = "address = :address";
            $params[':address'] = $newAddress;
        }
        if (!empty($newDescription)) {
            $updates[] = "description = :description";
            $params[':description'] = $newDescription;
        }
        if (!empty($newPassword)) {
            $updates[] = "password = :password";
            $params[':password'] = $newPassword;
        }

        if (!empty($updates)) {
            try {
                $sql = "UPDATE admin_profiles SET " . implode(', ', $updates) . " WHERE username = :username";
                $stmt = $pdo->prepare($sql);
                foreach ($params as $key => $value) {
                    $stmt->bindValue($key, $value);
                }
                if ($stmt->execute()) {
                    $message .= "<p class='notification is-success'>Profile updated successfully!</p>";
                    $stmt = $pdo->prepare("SELECT username, first_name, last_name, gender, birth_date, email, phone, address, description, image FROM admin_profiles WHERE username = :username");
                    $stmt->bindParam(':username', $adminUsername);
                    $stmt->execute();
                    $admin = $stmt->fetch(PDO::FETCH_ASSOC);
                } else {
                    $message .= "<p class='notification is-danger'>Failed to update profile.</p>";
                }
            } catch (PDOException $e) {
                $message .= "<p class='notification is-danger'>Update error: " . $e->getMessage() . "</p>";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Profile</title>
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
        .profile-container { 
            max-width: 800px; 
            margin: 0 auto; 
        }
        .profile-card { 
            border-radius: 12px; 
            box-shadow: 0 12px 24px rgba(0, 0, 0, 0.15); 
            background: #fff; 
            overflow: hidden; 
            transition: transform 0.3s ease, box-shadow 0.3s ease; 
        }
        .profile-card:hover { 
            transform: translateY(-5px); 
            box-shadow: 0 16px 32px rgba(0, 0, 0, 0.2); 
        }
        .profile-header { 
            background: linear-gradient(135deg, #4a90e2, #357abd); 
            color: white; 
            padding: 3rem 2rem; 
            text-align: center; 
            position: relative; 
            overflow: hidden; 
        }
        .profile-header::after { 
            content: ''; 
            position: absolute; 
            bottom: -50px; 
            left: 0; 
            width: 100%; 
            height: 100px; 
            background: rgba(255, 255, 255, 0.15); 
            transform: skewY(-5deg); 
        }
        .profile-header h1 { 
            font-size: 2rem; 
            margin-bottom: 0.5rem; 
            text-shadow: 1px 1px 3px rgba(0, 0, 0, 0.2); 
            animation: fadeInDown 1s ease; 
        }
        .profile-header p { 
            font-size: 1rem; 
            opacity: 0.9; 
            animation: fadeIn 1.2s ease; 
        }
        .profile-image-container { 
            position: relative; 
            margin: 0 auto 1rem; 
            width: 120px; 
            height: 120px; 
        }
        .profile-image { 
            width: 100%; 
            height: 100%; 
            border-radius: 50%; 
            border: 4px solid #fff; 
            object-fit: cover; 
            background: #fff; 
            transition: transform 0.3s ease; 
        }
        .profile-image:hover { 
            transform: scale(1.05); 
        }
        .profile-pic-icon { 
            width: 100%; 
            height: 100%; 
            border-radius: 50%; 
            border: 4px solid #fff; 
            background: #fff; 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            color: #4a90e2; 
            transition: transform 0.3s ease; 
        }
        .profile-pic-icon:hover { 
            transform: scale(1.05); 
        }
        .profile-pic-camera { 
            position: absolute; 
            bottom: 0; 
            right: 0; 
            background: #2a5f55; 
            color: white; 
            border-radius: 50%; 
            width: 40px; 
            height: 40px; 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            cursor: pointer; 
            transition: background 0.3s ease, transform 0.3s ease; 
        }
        .profile-pic-camera:hover { 
            background: #3a7f75; 
            transform: scale(1.1); 
        }
        .profile-content { 
            padding: 2.5rem; 
        }
        .profile-section { 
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
        .profile-field { 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            padding: 0.75rem 0; 
            border-bottom: 1px solid #eee; 
            transition: background 0.3s ease; 
        }
        .profile-field:hover { 
            background: #f9fafb; 
        }
        .profile-field:last-child { 
            border-bottom: none; 
        }
        .profile-field strong { 
            color: #333; 
            font-weight: 600; 
        }
        .profile-field span { 
            color: #666; 
            font-size: 0.95rem; 
        }
        .field { 
            margin-bottom: 1.5rem; 
        }
        .label { 
            font-size: 1rem; 
            color: #333; 
            margin-bottom: 0.5rem; 
        }
        .input, .textarea, .select select { 
            transition: all 0.3s ease; 
            border-radius: 6px; 
        }
        .input:focus, .textarea:focus, .select select:focus { 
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
        .notification { 
            margin-bottom: 1.5rem; 
            border-radius: 6px; 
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
            to { opacity: 1; max-height: 1000px; } /* Increased for longer forms */
        }
        @media (max-width: 768px) {
            .content-area { 
                margin-left: 0; 
                padding: 20px; 
            }
            .profile-container { 
                max-width: 100%; 
            }
            .profile-header { 
                padding: 2rem 1rem; 
            }
            .profile-header h1 { 
                font-size: 1.5rem; 
            }
            .profile-header p { 
                font-size: 0.9rem; 
            }
            .profile-image-container, .profile-image, .profile-pic-icon { 
                width: 100px; 
                height: 100px; 
            }
            .profile-pic-camera { 
                width: 36px; 
                height: 36px; 
            }
            .profile-content { 
                padding: 1.5rem; 
            }
            .section-header h2 { 
                font-size: 1.1rem; 
            }
            .section-header h2 i { 
                font-size: 1rem; 
            }
            .profile-field { 
                flex-direction: column; 
                align-items: flex-start; 
                gap: 0.5rem; 
            }
            .profile-field strong { 
                margin-bottom: 0.5rem; 
            }
            .input, .textarea, .select select { 
                font-size: 0.9rem; 
            }
        }
    </style>
</head>
<body>
    <?php include 'navbar.php'; ?>
    <?php include 'sidebar.php'; ?>

    <section class="section content-area">
        <div class="profile-container">
            <div class="profile-card">
                <!-- Header -->
                <div class="profile-header">
                    <div class="profile-image-container">
                        <?php if (!empty($admin['image']) && file_exists($admin['image'])): ?>
                            <img src="<?php echo htmlspecialchars($admin['image']); ?>" alt="Profile Image" class="profile-image">
                        <?php else: ?>
                            <div class="profile-pic-icon">
                                <i class="fas fa-user fa-3x"></i>
                            </div>
                        <?php endif; ?>
                        <form method="POST" action="" enctype="multipart/form-data" id="image-upload-form">
                            <label class="profile-pic-camera">
                                <i class="fas fa-camera"></i>
                                <input type="file" name="image" accept="image/*" style="display: none;" onchange="document.getElementById('image-upload-form').submit();">
                            </label>
                        </form>
                    </div>
                    <h1 class="title is-3 has-text-white"><?php echo htmlspecialchars($admin['first_name'] ?? '') . ' ' . htmlspecialchars($admin['last_name'] ?? $admin['username']); ?></h1>
                    <p class="subtitle is-6 has-text-white"><?php echo htmlspecialchars($admin['description'] ?? 'Administrator'); ?></p>
                </div>

                <!-- Content -->
                <div class="profile-content">
                    <?php echo $message; ?>

                    <!-- Profile Details Section -->
                    <div class="profile-section">
                        <div class="section-header active">
                            <h2><i class="fas fa-user"></i> Profile Details</h2>
                            <span class="toggle-icon"><i class="fas fa-chevron-down"></i></span>
                        </div>
                        <div class="section-content active">
                            <div class="profile-field">
                                <strong>First Name:</strong>
                                <span><?php echo htmlspecialchars($admin['first_name'] ?? 'Not set'); ?></span>
                            </div>
                            <div class="profile-field">
                                <strong>Last Name:</strong>
                                <span><?php echo htmlspecialchars($admin['last_name'] ?? 'Not set'); ?></span>
                            </div>
                            <div class="profile-field">
                                <strong>I am:</strong>
                                <span><?php echo htmlspecialchars($admin['gender'] ?? 'Not set'); ?></span>
                            </div>
                            <div class="profile-field">
                                <strong>Birth Date:</strong>
                                <span><?php echo htmlspecialchars($admin['birth_date'] ?? 'Not set'); ?></span>
                            </div>
                            <div class="profile-field">
                                <strong>Email Address:</strong>
                                <span><?php echo htmlspecialchars($admin['email'] ?? 'Not set'); ?></span>
                            </div>
                            <div class="profile-field">
                                <strong>Phone:</strong>
                                <span><?php echo htmlspecialchars($admin['phone'] ?? 'Not set'); ?></span>
                            </div>
                            <div class="profile-field">
                                <strong>Where You Live:</strong>
                                <span><?php echo htmlspecialchars($admin['address'] ?? 'Not set'); ?></span>
                            </div>
                            <div class="profile-field">
                                <strong>Describe Yourself:</strong>
                                <span><?php echo htmlspecialchars($admin['description'] ?? 'Not set'); ?></span>
                            </div>
                        </div>
                    </div>

                    <!-- Edit Profile Section -->
                    <div class="profile-section">
                        <div class="section-header">
                            <h2><i class="fas fa-user-edit"></i> Edit Profile</h2>
                            <span class="toggle-icon"><i class="fas fa-chevron-down"></i></span>
                        </div>
                        <div class="section-content">
                            <form method="POST" action="" enctype="multipart/form-data">
                                <div class="field">
                                    <label class="label">First Name</label>
                                    <div class="control">
                                        <input class="input" type="text" name="first_name" value="<?php echo htmlspecialchars($admin['first_name'] ?? ''); ?>" placeholder="Type your first name">
                                    </div>
                                </div>
                                <div class="field">
                                    <label class="label">Last Name</label>
                                    <div class="control">
                                        <input class="input" type="text" name="last_name" value="<?php echo htmlspecialchars($admin['last_name'] ?? ''); ?>" placeholder="Type your last name">
                                    </div>
                                </div>
                                <div class="field">
                                    <label class="label">I am</label>
                                    <div class="control">
                                        <div class="select is-fullwidth">
                                            <select name="gender">
                                                <option value="" <?php echo empty($admin['gender']) ? 'selected' : ''; ?>>Select gender</option>
                                                <option value="Male" <?php echo ($admin['gender'] ?? '') === 'Male' ? 'selected' : ''; ?>>Male</option>
                                                <option value="Female" <?php echo ($admin['gender'] ?? '') === 'Female' ? 'selected' : ''; ?>>Female</option>
                                                <option value="Other" <?php echo ($admin['gender'] ?? '') === 'Other' ? 'selected' : ''; ?>>Other</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                <div class="field">
                                    <label class="label">Birth Date</label>
                                    <div class="control">
                                        <input class="input" type="date" name="birth_date" value="<?php echo htmlspecialchars($admin['birth_date'] ?? ''); ?>">
                                    </div>
                                </div>
                                <div class="field">
                                    <label class="label">Email Address</label>
                                    <div class="control has-icons-left">
                                        <input class="input" type="email" name="email" value="<?php echo htmlspecialchars($admin['email'] ?? ''); ?>" placeholder="Type your email">
                                        <span class="icon is-small is-left"><i class="fas fa-envelope"></i></span>
                                    </div>
                                </div>
                                <div class="field">
                                    <label class="label">Phone</label>
                                    <div class="control has-icons-left">
                                        <input class="input" type="text" name="phone" value="<?php echo htmlspecialchars($admin['phone'] ?? ''); ?>" placeholder="201-555-0123">
                                        <span class="icon is-small is-left"><i class="fas fa-phone"></i></span>
                                    </div>
                                </div>
                                <div class="field">
                                    <label class="label">Where You Live</label>
                                    <div class="control">
                                        <textarea class="textarea" name="address" placeholder="Type your address"><?php echo htmlspecialchars($admin['address'] ?? ''); ?></textarea>
                                    </div>
                                </div>
                                <div class="field">
                                    <label class="label">Describe Yourself</label>
                                    <div class="control">
                                        <textarea class="textarea" name="description" placeholder="Describe yourself"><?php echo htmlspecialchars($admin['description'] ?? ''); ?></textarea>
                                    </div>
                                </div>
                                <div class="field">
                                    <label class="label">New Password (leave blank to keep current)</label>
                                    <div class="control has-icons-left">
                                        <input class="input" type="password" name="password" placeholder="Enter new password">
                                        <span class="icon is-small is-left"><i class="fas fa-lock"></i></span>
                                    </div>
                                </div>
                                <div class="field">
                                    <div class="control">
                                        <button class="button is-primary is-fullwidth" type="submit">Save Changes</button>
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
                    }, 300); // Delay to allow animation to start
                }
            });
        });
    </script>
</body>
</html>