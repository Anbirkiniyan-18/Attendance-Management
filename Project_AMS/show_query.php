<?php
session_start();

if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header("Location: admin.php");
    exit;
}

// Assuming admin authentication here   

$conn = new mysqli("localhost", "root", "", "geuzou");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Handle query deletion
if (isset($_POST['delete_query']) && isset($_POST['query_id'])) {
    $query_id = (int)$_POST['query_id'];
    $delete_sql = "DELETE FROM queries WHERE id = ?";
    $stmt = $conn->prepare($delete_sql);
    $stmt->bind_param("i", $query_id);
    if ($stmt->execute()) {
        $message = "Query deleted successfully!";
        $message_class = "is-success";
    } else {
        $message = "Error deleting query: " . $conn->error;
        $message_class = "is-danger";
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Queries - Admin Dashboard</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bulma@0.9.4/css/bulma.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bulma@0.9.4/css/bulma.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        .content-area { margin-left: 260px; padding-top: 80px; }
        @media (max-width: 768px) { .content-area { margin-left: 0; } }
        .table-container { overflow-x: auto; }
        .delete-btn { transition: background-color 0.2s ease; }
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
            <h1 class="title">Queries</h1>

            <!-- Response Message -->
            <?php if (isset($message)): ?>
                <div class="notification <?php echo $message_class; ?> is-light">
                    <button class="delete" onclick="this.parentElement.remove();"></button>
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>

            <div class="card">
                <div class="card-content">
                    <div class="table-container">
                        <table class="table is-striped is-hoverable is-fullwidth">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Query Text</th>
                                    <th>Submission Date</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $sql = "SELECT id, query_text, submission_date FROM queries ORDER BY submission_date DESC";
                                $result = $conn->query($sql);
                                
                                if ($result->num_rows > 0) {
                                    $count = 1;
                                    while ($row = $result->fetch_assoc()) {
                                        echo "<tr>";
                                        echo "<td>" . $count++ . "</td>";
                                        echo "<td>" . htmlspecialchars($row['query_text']) . "</td>";
                                        echo "<td>" . $row['submission_date'] . "</td>";
                                        echo "<td>";
                                        echo "<form method='POST' action='' style='display:inline;'>";
                                        echo "<input type='hidden' name='query_id' value='" . $row['id'] . "'>";
                                        echo "<button type='submit' name='delete_query' class='button is-small is-danger delete-btn'>Delete</button>";
                                        echo "</form>";
                                        echo "</td>";
                                        echo "</tr>";
                                    }
                                } else {
                                    echo "<tr><td colspan='4'>No queries found.</td></tr>";
                                }
                                $conn->close();
                                ?>
                            </tbody>
                        </table>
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

    <!-- Font Awesome -->
    <script src="https://kit.fontawesome.com/a076d05399.js" crossorigin="anonymous"></script>
</body>
</html>