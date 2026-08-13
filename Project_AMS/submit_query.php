<?php
header('Content-Type: application/json');
$conn = new mysqli("localhost", "root", "", "geuzou");
if ($conn->connect_error) {
    die(json_encode(['success' => false, 'message' => 'Database connection failed']));
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['query'])) {
    $query_text = $conn->real_escape_string($_POST['query']);
    $submission_date = date('Y-m-d H:i:s');
    $sql = "INSERT INTO queries (query_text, submission_date) VALUES (?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $query_text, $submission_date);
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Query submitted successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error saving query']);
    }
    $stmt->close();
} else {
    echo json_encode(['success' => false, 'message' => 'No query data received']);
}
$conn->close();
?>