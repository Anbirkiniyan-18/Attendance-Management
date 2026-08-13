<?php
session_start();
ob_start(); // Start output buffering to prevent headers issues
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register Students</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bulma@0.9.4/css/bulma.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bulma@0.9.4/css/bulma.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        .content-area { margin-left: 260px; padding-top: 80px; }
        @media (max-width: 768px) { .content-area { margin-left: 0; padding-top: 20px; } }
        .card { box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1); }
        .notification { max-width: 90%; margin: 0 auto 1rem auto; border-radius: 8px; padding: 1.5rem; }
        .field .help.is-danger { margin-top: 0.25rem; }
    </style>
</head>
<body>
    <?php include 'navbar2.php'; ?>
    <?php include 'sidebar2.php'; ?>

    <section class="section content-area">
        <div class="container">
            <div class="card">
                <header class="card-header">
                    <p class="card-header-title">Register Students</p>
                </header>
                <div class="card-content">
                    <?php
                    // Database connection
                    $conn = new mysqli("localhost", "root", "", "geuzou");
                    if ($conn->connect_error) {
                        die("Connection failed: " . $conn->connect_error);
                    }

                    $errors = [];
                    $form_data = $_POST;

                    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit'])) {
                        // Validation (unchanged)
                        $required_fields = [
                            'student_id' => 'Student ID',
                            'register_number' => 'Register Number',
                            'first_name' => 'First Name',
                            'last_name' => 'Last Name',
                            'gender' => 'Gender',
                            'year' => 'Year',
                            'religion' => 'Religion',
                            'department' => 'Department',
                            'room_number' => 'Room Number',
                            'contact_number' => 'Contact Number',
                            'email' => 'Email',
                            'admission_date' => 'Admission Date'
                        ];

                        foreach ($required_fields as $field => $label) {
                            if (empty(trim($_POST[$field]))) {
                                $errors[$field] = "$label is required.";
                            }
                        }

                        if (!empty($_POST['first_name']) && !preg_match('/^[a-zA-Z\s]+$/', $_POST['first_name'])) {
                            $errors['first_name'] = "First Name must contain only letters and spaces.";
                        }
                        if (!empty($_POST['last_name']) && !preg_match('/^[a-zA-Z\s]+$/', $_POST['last_name'])) {
                            $errors['last_name'] = "Last Name must contain only letters and spaces.";
                        }
                        if (!empty($_POST['gender']) && !in_array($_POST['gender'], ['Male', 'Female', 'Other'])) {
                            $errors['gender'] = "Invalid Gender selected.";
                        }
                        if (!empty($_POST['year']) && !in_array($_POST['year'], ['1', '2', '3'])) {
                            $errors['year'] = "Year must be 1, 2, or 3.";
                        }
                        if (!empty($_POST['religion']) && !in_array($_POST['religion'], ['Catholic', 'Non-Catholic'])) {
                            $errors['religion'] = "Religion must be Catholic or Non-Catholic.";
                        }
                        if (!empty($_POST['department']) && !preg_match('/^[a-zA-Z\s]+$/', $_POST['department'])) {
                            $errors['department'] = "Department must contain only letters and spaces.";
                        }
                        if (!empty($_POST['room_number']) && !preg_match('/^\d{1,3}$/', $_POST['room_number'])) {
                            $errors['room_number'] = "Room Number must be a number (1-999).";
                        }
                        if (!empty($_POST['contact_number']) && !preg_match('/^\d{10}$/', $_POST['contact_number'])) {
                            $errors['contact_number'] = "Contact Number must be exactly 10 digits.";
                        }
                        if (!empty($_POST['email']) && !filter_var($_POST['email'], FILTER_VALIDATE_EMAIL)) {
                            $errors['email'] = "Invalid email format.";
                        }
                        if (!empty($_POST['admission_date']) && !DateTime::createFromFormat('Y-m-d', $_POST['admission_date'])) {
                            $errors['admission_date'] = "Invalid date format. Use YYYY-MM-DD.";
                        }

                        // Save to database if no errors
                        if (empty($errors)) {
                            $stmt = $conn->prepare("INSERT INTO students_list (student_id, register_number, first_name, last_name, gender, year, religion, department, room_number, contact_number, email, admission_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                            $stmt->bind_param("ssssssssssss",
                                $_POST['student_id'],
                                $_POST['register_number'],
                                $_POST['first_name'],
                                $_POST['last_name'],
                                $_POST['gender'],
                                $_POST['year'],
                                $_POST['religion'],
                                $_POST['department'],
                                $_POST['room_number'],
                                $_POST['contact_number'],
                                $_POST['email'],
                                $_POST['admission_date']
                            );

                            if ($stmt->execute()) {
                                $_SESSION['success'] = "Student " . htmlspecialchars($_POST['first_name'] . " " . $_POST['last_name']) . " registered successfully!";
                                $stmt->close();
                                $conn->close();
                                header("Location: register_student.php");
                                exit;
                            } else {
                                $errors['database'] = "Failed to register student: " . $conn->error;
                            }
                            $stmt->close();
                        }
                    }

                    $conn->close();
                    ?>

                    <!-- Success message moved outside POST block -->
                    <?php if (isset($_SESSION['success'])): ?>
                        <div class="notification is-success is-light has-text-centered animate__animated animate__fadeIn" id="success-msg">
                            <button class="delete" onclick="document.getElementById('success-msg').remove();"></button>
                            <strong>🎉 Success!</strong> <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                        </div>
                    <?php endif; ?>

                    <?php if (isset($errors['database'])): ?>
                        <div class="notification is-danger is-light has-text-centered" id="error-msg">
                            <button class="delete" onclick="document.getElementById('error-msg').remove();"></button>
                            <?php echo $errors['database']; ?>
                        </div>
                    <?php endif; ?>

                    <form action="register_student.php" method="post" class="columns is-multiline" id="studentForm">
                        <div class="column is-6-tablet is-12-mobile">
                            <div class="field">
                                <label class="label">Student ID</label>
                                <div class="control">
                                    <input class="input <?php echo isset($errors['student_id']) ? 'is-danger' : ''; ?>" type="text" name="student_id" value="<?php echo isset($form_data['student_id']) ? htmlspecialchars($form_data['student_id']) : ''; ?>" placeholder="e.g., HSTL001">
                                </div>
                                <?php if (isset($errors['student_id'])): ?>
                                    <p class="help is-danger"><?php echo $errors['student_id']; ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="column is-6-tablet is-12-mobile">
                            <div class="field">
                                <label class="label">Register Number</label>
                                <div class="control">
                                    <input class="input <?php echo isset($errors['register_number']) ? 'is-danger' : ''; ?>" type="text" name="register_number" value="<?php echo isset($form_data['register_number']) ? htmlspecialchars($form_data['register_number']) : ''; ?>" placeholder="e.g., REG2023001">
                                </div>
                                <?php if (isset($errors['register_number'])): ?>
                                    <p class="help is-danger"><?php echo $errors['register_number']; ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="column is-6-tablet is-12-mobile">
                            <div class="field">
                                <label class="label">First Name</label>
                                <div class="control">
                                    <input class="input <?php echo isset($errors['first_name']) ? 'is-danger' : ''; ?>" type="text" name="first_name" value="<?php echo isset($form_data['first_name']) ? htmlspecialchars($form_data['first_name']) : ''; ?>">
                                </div>
                                <?php if (isset($errors['first_name'])): ?>
                                    <p class="help is-danger"><?php echo $errors['first_name']; ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="column is-6-tablet is-12-mobile">
                            <div class="field">
                                <label class="label">Last Name</label>
                                <div class="control">
                                    <input class="input <?php echo isset($errors['last_name']) ? 'is-danger' : ''; ?>" type="text" name="last_name" value="<?php echo isset($form_data['last_name']) ? htmlspecialchars($form_data['last_name']) : ''; ?>">
                                </div>
                                <?php if (isset($errors['last_name'])): ?>
                                    <p class="help is-danger"><?php echo $errors['last_name']; ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="column is-6-tablet is-12-mobile">
                            <div class="field">
                                <label class="label">Gender</label>
                                <div class="control">
                                    <div class="select is-fullwidth <?php echo isset($errors['gender']) ? 'is-danger' : ''; ?>">
                                        <select name="gender">
                                            <option value="">Select Gender</option>
                                            <option value="Male" <?php echo isset($form_data['gender']) && $form_data['gender'] == 'Male' ? 'selected' : ''; ?>>Male</option>
                                            <option value="Female" <?php echo isset($form_data['gender']) && $form_data['gender'] == 'Female' ? 'selected' : ''; ?>>Female</option>
                                            <option value="Other" <?php echo isset($form_data['gender']) && $form_data['gender'] == 'Other' ? 'selected' : ''; ?>>Other</option>
                                        </select>
                                    </div>
                                </div>
                                <?php if (isset($errors['gender'])): ?>
                                    <p class="help is-danger"><?php echo $errors['gender']; ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="column is-6-tablet is-12-mobile">
                            <div class="field">
                                <label class="label">Year</label>
                                <div class="control">
                                    <div class="select is-fullwidth <?php echo isset($errors['year']) ? 'is-danger' : ''; ?>">
                                        <select name="year">
                                            <option value="">Select Year</option>
                                            <option value="1" <?php echo isset($form_data['year']) && $form_data['year'] == '1' ? 'selected' : ''; ?>>1</option>
                                            <option value="2" <?php echo isset($form_data['year']) && $form_data['year'] == '2' ? 'selected' : ''; ?>>2</option>
                                            <option value="3" <?php echo isset($form_data['year']) && $form_data['year'] == '3' ? 'selected' : ''; ?>>3</option>
                                        </select>
                                    </div>
                                </div>
                                <?php if (isset($errors['year'])): ?>
                                    <p class="help is-danger"><?php echo $errors['year']; ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="column is-6-tablet is-12-mobile">
                            <div class="field">
                                <label class="label">Religion</label>
                                <div class="control">
                                    <div class="select is-fullwidth <?php echo isset($errors['religion']) ? 'is-danger' : ''; ?>">
                                        <select name="religion">
                                            <option value="">Select Religion</option>
                                            <option value="Catholic" <?php echo isset($form_data['religion']) && $form_data['religion'] == 'Catholic' ? 'selected' : ''; ?>>Catholic</option>
                                            <option value="Non-Catholic" <?php echo isset($form_data['religion']) && $form_data['religion'] == 'Non-Catholic' ? 'selected' : ''; ?>>Non-Catholic</option>
                                        </select>
                                    </div>
                                </div>
                                <?php if (isset($errors['religion'])): ?>
                                    <p class="help is-danger"><?php echo $errors['religion']; ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="column is-6-tablet is-12-mobile">
                            <div class="field">
                                <label class="label">Department</label>
                                <div class="control">
                                    <input class="input <?php echo isset($errors['department']) ? 'is-danger' : ''; ?>" type="text" name="department" value="<?php echo isset($form_data['department']) ? htmlspecialchars($form_data['department']) : ''; ?>" placeholder="e.g., Computer Science">
                                </div>
                                <?php if (isset($errors['department'])): ?>
                                    <p class="help is-danger"><?php echo $errors['department']; ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="column is-6-tablet is-12-mobile">
                            <div class="field">
                                <label class="label">Room Number</label>
                                <div class="control">
                                    <input class="input <?php echo isset($errors['room_number']) ? 'is-danger' : ''; ?>" type="text" name="room_number" value="<?php echo isset($form_data['room_number']) ? htmlspecialchars($form_data['room_number']) : ''; ?>" placeholder="e.g., 101">
                                </div>
                                <?php if (isset($errors['room_number'])): ?>
                                    <p class="help is-danger"><?php echo $errors['room_number']; ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="column is-6-tablet is-12-mobile">
                            <div class="field">
                                <label class="label">Contact Number</label>
                                <div class="control">
                                    <input class="input <?php echo isset($errors['contact_number']) ? 'is-danger' : ''; ?>" type="text" name="contact_number" value="<?php echo isset($form_data['contact_number']) ? htmlspecialchars($form_data['contact_number']) : ''; ?>" placeholder="e.g., 1234567890">
                                </div>
                                <?php if (isset($errors['contact_number'])): ?>
                                    <p class="help is-danger"><?php echo $errors['contact_number']; ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="column is-6-tablet is-12-mobile">
                            <div class="field">
                                <label class="label">Email</label>
                                <div class="control">
                                    <input class="input <?php echo isset($errors['email']) ? 'is-danger' : ''; ?>" type="email" name="email" value="<?php echo isset($form_data['email']) ? htmlspecialchars($form_data['email']) : ''; ?>" placeholder="e.g., student@example.com">
                                </div>
                                <?php if (isset($errors['email'])): ?>
                                    <p class="help is-danger"><?php echo $errors['email']; ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="column is-6-tablet is-12-mobile">
                            <div class="field">
                                <label class="label">Admission Date</label>
                                <div class="control">
                                    <input class="input <?php echo isset($errors['admission_date']) ? 'is-danger' : ''; ?>" type="date" name="admission_date" value="<?php echo isset($form_data['admission_date']) ? htmlspecialchars($form_data['admission_date']) : ''; ?>">
                                </div>
                                <?php if (isset($errors['admission_date'])): ?>
                                    <p class="help is-danger"><?php echo $errors['admission_date']; ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="column is-12">
                            <div class="field">
                                <div class="control">
                                    <button class="button is-primary is-fullwidth" type="submit" name="submit">Register Student</button>
                                </div>
                            </div>
                            <div class="field">
                                <div class="control">
                                    <button class="button is-light is-fullwidth" type="button" id="clearForm">Clear the Form</button>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </section>

    <footer class="footer content-area">
        <div class="content has-text-centered">
            <p>Hostel Attendance System | Built with PHP and Bulma</p>
        </div>
    </footer>

    <script src="https://kit.fontawesome.com/a076d05399.js" crossorigin="anonymous"></script>
    <script>
        setTimeout(() => {
            const successMsg = document.getElementById('success-msg');
            const errorMsg = document.getElementById('error-msg');
            if (successMsg) successMsg.classList.add('animate__fadeOut');
            if (errorMsg) errorMsg.classList.add('animate__fadeOut');
            setTimeout(() => {
                if (successMsg) successMsg.remove();
                if (errorMsg) errorMsg.remove();
            }, 1000);
        }, 3000);

        document.getElementById('clearForm').addEventListener('click', function() {
            const form = document.getElementById('studentForm');
            form.reset();
            form.querySelectorAll('input, select').forEach(element => {
                if (element.type !== 'submit' && element.type !== 'button') {
                    element.value = '';
                    element.classList.remove('is-danger');
                }
            });
            const errorMessages = form.querySelectorAll('.help.is-danger');
            errorMessages.forEach(msg => msg.remove());
            form.classList.add('animate__animated', 'animate__pulse');
            setTimeout(() => form.classList.remove('animate__animated', 'animate__pulse'), 1000);
        });
    </script>
</body>
</html>
<?php
ob_end_flush(); // Flush output buffer
?>