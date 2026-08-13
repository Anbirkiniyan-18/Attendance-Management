<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header("Location: admin.php");
    exit;
}

// Initialize pending reports if not set
if (!isset($_SESSION['pending_reports'])) {
    $_SESSION['pending_reports'] = 3; // Start with 3 reports
}

// Check if attendance was submitted (you'd need to set this flag in your attendance.php)
if (isset($_POST['attendance_submitted']) && $_SESSION['pending_reports'] > 0) {
    $_SESSION['pending_reports']--;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bulma@0.9.4/css/bulma.min.css">
    <!-- Add Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        .card { transition: transform 0.2s ease; }
        .card:hover { transform: translateY(-5px); box-shadow: 0 6px 12px rgba(0, 0, 0, 0.1); }
        .content-area { margin-left: 260px; padding-top: 80px; }
        @media (max-width: 768px) { .content-area { margin-left: 0; } }
        .chart-container { position: relative; height: 200px; width: 100%; }
    </style>
</head>
<body>
    <!-- Navbar -->
    <?php include 'navbar.php'; ?>

    <!-- Sidebar -->
    <?php include 'sidebar.php'; ?>

    <!-- Main Content -->
    <section class="section content-area">
        <div class="container">
            <div class="columns is-mobile is-multiline">
                <!-- Year 1 Attendance Graph -->
                <div class="column is-12-mobile is-6-tablet is-4-desktop">
                    <div class="card has-background-success-light">
                        <div class="card-content">
                            <p class="title is-4 has-text-success">Year 1 Attendance</p>
                            <div class="chart-container">
                                <canvas id="year1Chart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Year 2 Attendance Graph -->
                <div class="column is-12-mobile is-6-tablet is-4-desktop">
                    <div class="card has-background-success-light">
                        <div class="card-content">
                            <p class="title is-4 has-text-success">Year 2 Attendance</p>
                            <div class="chart-container">
                                <canvas id="year2Chart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Year 3 Attendance Graph -->
                <div class="column is-12-mobile is-6-tablet is-4-desktop">
                    <div class="card has-background-success-light">
                        <div class="card-content">
                            <p class="title is-4 has-text-success">Year 3 Attendance</p>
                            <div class="chart-container">
                                <canvas id="year3Chart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Total Students -->
                <?php
                $conn = new mysqli("localhost", "root", "", "geuzou");
                if ($conn->connect_error) {
                    die("Connection failed: " . $conn->connect_error);
                }
                // Count total students from students_list table
                $sql = "SELECT COUNT(*) as total_boys FROM students_list";
                $result = $conn->query($sql);
                $total_students = $result->fetch_assoc()['total_boys'];
                ?>
                <div class="column is-12-mobile is-6-tablet is-3-desktop">
                    <div class="card has-background-info-light">
                        <div class="card-content">
                            <p class="title is-4 has-text-info">Total Students</p>
                            <p class="subtitle is-2 has-text-weight-bold"><?php echo $total_students; ?></p>
                            <p>Boys Hostel Capacity</p>
                        </div>
                    </div>
                </div>

                <!-- Pending Reports -->
                <div class="column is-12-mobile is-6-tablet is-3-desktop">
                    <div class="card has-background-warning-light">
                        <div class="card-content">
                            <p class="title is-4 has-text-warning">Pending Reports</p>
                            <p class="subtitle is-2 has-text-weight-bold"><?php echo $_SESSION['pending_reports']; ?></p>
                            <p>Out of 3 Total Reports</p>
                        </div>
                    </div>
                </div>

                <!-- Hostel Capacity -->
                <div class="column is-12-mobile is-6-tablet is-3-desktop">
                    <div class="card has-background-primary-light">
                        <div class="card-content">
                            <p class="title is-4 has-text-primary">Hostel Capacity</p>
                            <p class="subtitle is-2 has-text-weight-bold">250</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent Activity & Queries -->
            <div class="card mt-5">
                <div class="card-content">
                    <p class="title is-4">Recent Activity & Queries</p>
                    <div class="content">
                        <h6 class="subtitle is-6">Recent Activities</h6>
                        <ul>
                            <li>Attendance marked for Room 101 at <?php echo date('H:i'); ?> today.</li>
                            <li>Student John Doe checked in at 08:30 AM.</li>
                            <li>Report generated for Feb 22, 2025.</li>
                        </ul>
                        
                        <h6 class="subtitle is-6 mt-4">Recent Queries</h6>
                        <?php
                        $query_sql = "SELECT query_text, submission_date FROM queries ORDER BY submission_date DESC LIMIT 3";
                        $query_result = $conn->query($query_sql);
                        
                        if ($query_result->num_rows > 0) {
                            echo '<ul>';
                            while ($row = $query_result->fetch_assoc()) {
                                echo '<li>' . htmlspecialchars($row['query_text']) . ' <span class="has-text-grey">(' . $row['submission_date'] . ')</span></li>';
                            }
                            echo '</ul>';
                        } else {
                            echo '<p>No queries submitted yet.</p>';
                        }
                        ?>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer content-area">
        <div class="content has-text-centered">
            <p>Hostel Attendance System | Made with Love</p>
        </div>
    </footer>

    <!-- PHP to fetch attendance data -->
    <?php
    $today = date('Y-m-d');
    $years = [1, 2, 3];
    $attendance_data = [];

    foreach ($years as $year) {
        $sql = "SELECT 
                SUM(CASE WHEN attendance_status = 'present' THEN 1 ELSE 0 END) as present_count,
                SUM(CASE WHEN attendance_status = 'absent' THEN 1 ELSE 0 END) as absent_count
                FROM attendance_records 
                WHERE year = ? AND attendance_date = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("is", $year, $today);
        $stmt->execute();
        $result = $stmt->get_result();
        $data = $result->fetch_assoc();
        
        $attendance_data[$year] = [
            'present' => $data['present_count'] ?? 0,
            'absent' => $data['absent_count'] ?? 0
        ];
        $stmt->close();
    }
    $conn->close();
    ?>

    <!-- JavaScript for Charts -->
    <script>
        // Chart configuration function
        function createChart(canvasId, presentCount, absentCount, year) {
            const ctx = document.getElementById(canvasId).getContext('2d');
            new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: ['Present', 'Absent'],
                    datasets: [{
                        label: `Year ${year} Attendance`,
                        data: [presentCount, absentCount],
                        backgroundColor: ['#2ecc71', '#e74c3c'],
                        borderColor: ['#27ae60', '#c0392b'],
                        borderWidth: 1
                    }]
                },
                options: {
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                stepSize: 1
                            }
                        }
                    },
                    plugins: {
                        legend: {
                            display: false
                        }
                    },
                    maintainAspectRatio: false
                }
            });
        }

        // Create charts with PHP data
        createChart('year1Chart', <?php echo $attendance_data[1]['present']; ?>, <?php echo $attendance_data[1]['absent']; ?>, 1);
        createChart('year2Chart', <?php echo $attendance_data[2]['present']; ?>, <?php echo $attendance_data[2]['absent']; ?>, 2);
        createChart('year3Chart', <?php echo $attendance_data[3]['present']; ?>, <?php echo $attendance_data[3]['absent']; ?>, 3);
    </script>

    <!-- Font Awesome -->
    <script src="https://kit.fontawesome.com/a076d05399.js" crossorigin="anonymous"></script>
</body>
</html>