<?php
session_start();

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
    <title>Attendance Entry</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bulma@0.9.4/css/bulma.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bulma@0.9.4/css/bulma.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        .content-area { margin-left: 260px; padding-top: 80px; }
        @media (max-width: 768px) { .content-area { margin-left: 0; padding-top: 20px; } }
        .card { box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1); }
        .table-container { margin-top: 2rem; overflow-x: auto; }
        .notification { max-width: 90%; margin: 1rem auto; }
    </style>
</head>
<body>
    <?php include 'navbar.php'; ?>
    <?php include 'sidebar.php'; ?>

    <section class="section content-area">
        <div class="container">
            <div class="card">
                <header class="card-header">
                    <p class="card-header-title">Attendance Entry</p>
                </header>
                <div class="card-content">
                    <form method="POST" action="" class="columns is-multiline">
                        <div class="column is-3-tablet is-12-mobile">
                            <div class="field">
                                <label class="label">Select Year</label>
                                <div class="control">
                                    <div class="select is-fullwidth">
                                        <select name="year" required>
                                            <option value="">-- Select Year --</option>
                                            <option value="1">Year 1</option>
                                            <option value="2">Year 2</option>
                                            <option value="3">Year 3</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="column is-3-tablet is-12-mobile">
                            <div class="field">
                                <label class="label">Select Religion</label>
                                <div class="control">
                                    <div class="select is-fullwidth">
                                        <select name="religion" required>
                                            <option value="">-- Select Religion --</option>
                                            <option value="Catholic">Catholic</option>
                                            <option value="Non-Catholic">Non-Catholic</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="column is-3-tablet is-12-mobile">
                            <div class="field">
                                <label class="label">Select Date</label>
                                <div class="control">
                                    <input class="input" type="date" name="attendance_date" required>
                                </div>
                            </div>
                        </div>
                        <div class="column is-3-tablet is-12-mobile">
                            <div class="field">
                                <label class="label"> </label>
                                <div class="control">
                                    <button class="button is-primary is-fullwidth" type="submit" name="show">Show</button>
                                </div>
                            </div>
                        </div>
                    </form>

                    <?php
                    $conn = new mysqli("localhost", "root", "", "geuzou");
                    if ($conn->connect_error) {
                        die("Connection failed: " . $conn->connect_error);
                    }

                    if (isset($_POST['show'])) {
                        $year = $_POST['year'];
                        $religion = $_POST['religion'];
                        $attendance_date = $_POST['attendance_date'];

                        $sql = "SELECT CONCAT(first_name, ' ', last_name) AS full_name FROM students_list WHERE year = ? AND religion = ?";
                        $stmt = $conn->prepare($sql);
                        $stmt->bind_param("is", $year, $religion);
                        $stmt->execute();
                        $result = $stmt->get_result();

                        if ($result->num_rows > 0) {
                            echo "<div class='table-container'>";
                            echo "<form method='POST' action=''>";
                            echo "<input type='hidden' name='year' value='$year'>";
                            echo "<input type='hidden' name='religion' value='$religion'>";
                            echo "<input type='hidden' name='attendance_date' value='$attendance_date'>";
                            echo "<table class='table is-bordered is-striped is-fullwidth'>";
                            echo "<thead><tr><th>Name</th><th>Present</th><th>Absent</th></tr></thead><tbody>";
                            while ($row = $result->fetch_assoc()) {
                                $student_name = $row['full_name'];
                                echo "<tr>";
                                echo "<td>$student_name</td>";
                                echo "<td><label class='radio'><input type='radio' name='attendance[$student_name]' value='present' required></label></td>";
                                echo "<td><label class='radio'><input type='radio' name='attendance[$student_name]' value='absent'></label></td>";
                                echo "</tr>";
                            }
                            echo "</tbody></table>";
                            echo "<div class='field'><button class='button is-success is-fullwidth' type='submit' name='submit_attendance'>Submit Attendance</button></div>";
                            echo "</form>";
                            echo "</div>";
                        } else {
                            echo "<p class='has-text-centered'>No students found for Year $year and $religion.</p>";
                        }
                        $stmt->close();
                    }

                    if (isset($_POST['submit_attendance'])) {
                        $attendance = $_POST['attendance'];
                        $year = $_POST['year'];
                        $religion = $_POST['religion'];
                        $attendance_date = $_POST['attendance_date'];

                        $stmt = $conn->prepare("INSERT INTO attendance_records (student_name, attendance_status, attendance_date, year, religion) VALUES (?, ?, ?, ?, ?)");
                        $success_count = 0;

                        foreach ($attendance as $student_name => $status) {
                            $stmt->bind_param("sssis", $student_name, $status, $attendance_date, $year, $religion);
                            if ($stmt->execute()) {
                                $success_count++;
                                echo "<div class='notification is-success is-light has-text-centered animate__animated animate__fadeIn'>$student_name marked as $status for $attendance_date</div>";
                            } else {
                                echo "<div class='notification is-danger is-light has-text-centered animate__animated animate__fadeIn'>Error recording attendance for $student_name</div>";
                            }
                        }

                        // if ($success_count > 0) {
                        //     echo "<div class='notification is-success is-light has-text-centered animate__animated animate__fadeIn'>Successfully recorded attendance for $success_count students</div>";
                        //     // Add this line to mark attendance submission
                        //     $_SESSION['attendance_submitted'] = true;
                        //     // Redirect to dashboard to reflect the change
                        //     header("Location: dashboard.php"); // Replace with your actual dashboard filename
                        //     exit();
                        // }
                        $stmt->close();
                    }

                    $conn->close();
                    ?>
                </div>
            </div>
        </div>
    </section>

    <footer class="footer content-area">
        <div class="content has-text-centered">
            <p>Hostel Attendance System | Built with PHP and Bulma</p>
        </div>
    </footer>
</body>
</html>