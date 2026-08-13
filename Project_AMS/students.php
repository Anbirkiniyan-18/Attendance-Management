<?php
session_start(); // Start the session at the top

if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header("Location: admin.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bulma@0.9.4/css/bulma.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        .content-area { margin-left: 260px; padding-top: 80px; }
    </style>
</head>
<body>
    <?php include 'navbar.php'; ?>
    <?php include 'sidebar.php'; ?>

    <section class="section content-area">
        <div class="container">
            <h1 class="title">Ready For Every Good Work</h1>
            <p class="subtitle">Student management coming soon, mate!</p>
            <a href="register_student.php" class="button is-primary">Register New Student</a>

            <!-- Filter Bar -->
            <div class="box mt-5">
                <h2 class="subtitle">Filter Absent Students</h2>
                <form method="GET" action="">
                    <div class="field is-grouped">
                        <div class="control">
                            <label class="label">Date</label>
                            <input class="input" type="date" name="filter_date" value="<?php echo isset($_GET['filter_date']) ? htmlspecialchars($_GET['filter_date']) : ''; ?>">
                        </div>
                        <div class="control">
                            <label class="label">Academic Year</label>
                            <div class="select">
                                <select name="filter_year">
                                    <option value="">All Years</option>
                                    <option value="Year 1" <?php echo (isset($_GET['filter_year']) && $_GET['filter_year'] == 'Year 1') ? 'selected' : ''; ?>>Year 1</option>
                                    <option value="Year 2" <?php echo (isset($_GET['filter_year']) && $_GET['filter_year'] == 'Year 2') ? 'selected' : ''; ?>>Year 2</option>
                                    <option value="Year 3" <?php echo (isset($_GET['filter_year']) && $_GET['filter_year'] == 'Year 3') ? 'selected' : ''; ?>>Year 3</option>
                                </select>
                            </div>
                        </div>
                        <div class="control is-align-self-end">
                            <button class="button is-info" type="submit">Filter</button>
                        </div>
                    </div>
                </form>

                <!-- Database Connection and Query -->
                <?php
                $host = 'localhost';
                $username = 'root';  // Replace with your MySQL username
                $password = '';      // Replace with your MySQL password
                $dbname = 'geuzou';

                $conn = new mysqli($host, $username, $password, $dbname);
                if ($conn->connect_error) {
                    echo "<p class='notification is-danger'>Connection failed: " . $conn->connect_error . "</p>";
                    exit;
                }

                $filter_date = isset($_GET['filter_date']) ? $_GET['filter_date'] : '';
                $filter_year = isset($_GET['filter_year']) ? $_GET['filter_year'] : '';

                $sql = "SELECT student_name, attendance_date, attendance_status, year FROM attendance_records WHERE attendance_status = 'absent'";
                if ($filter_date) {
                    $sql .= " AND attendance_date = '" . $conn->real_escape_string($filter_date) . "'";
                }
                if ($filter_year) {
                    $sql .= " AND year = '" . $conn->real_escape_string($filter_year) . "'";
                }
                $sql .= " ORDER BY attendance_date DESC";

                $result = $conn->query($sql);
                if ($result === false) {
                    echo "<p class='notification is-danger'>Query failed: " . $conn->error . "</p>";
                    $absentees = [];
                } else {
                    $absentees = [];
                    while ($row = $result->fetch_assoc()) {
                        $absentees[] = $row;
                    }
                }
                $conn->close();
                ?>

                <!-- Responsive Table -->
                <div class="table-container mt-5">
                    <table class="table is-striped is-hoverable is-fullwidth">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Student Name</th>
                                <th>Date</th>
                                <th>Academic Year</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($absentees)): ?>
                                <?php $i = 1; foreach ($absentees as $absentee): ?>
                                    <tr>
                                        <td><?php echo $i++; ?></td>
                                        <td><?php echo htmlspecialchars($absentee['student_name']); ?></td>
                                        <td><?php echo htmlspecialchars($absentee['attendance_date']); ?></td>
                                        <td><?php echo htmlspecialchars($absentee['year']); ?></td>
                                        <td><span class="tag is-danger">Absent</span></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="has-text-centered">No absent students found for this filter.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>

    <footer class="footer content-area">
        <div class="content has-text-centered">
            <p>Hostel Attendance System | Built with PHP, MySQL, and Bulma</p>
        </div>
    </footer>

    <script src="https://kit.fontawesome.com/a076d05399.js" crossorigin="anonymous"></script>
</body>
</html>