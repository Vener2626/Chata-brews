<?php
session_start();
include '../db/db_connect.php';
include 'log_activity.php'; // <-- Activity Logger
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id        = mysqli_real_escape_string($conn, $_POST['id']);
    $full_name = mysqli_real_escape_string($conn, $_POST['full_name']);
    $email     = mysqli_real_escape_string($conn, $_POST['email']);
    $role      = ucfirst(strtolower(mysqli_real_escape_string($conn, $_POST['role'])));
    $status    = ucfirst(strtolower(mysqli_real_escape_string($conn, $_POST['status'])));

    $sql = "UPDATE accounts SET
                full_name = '$full_name',
                email     = '$email',
                role      = '$role',
                status    = '$status'
            WHERE id = '$id'";

    if (mysqli_query($conn, $sql)) {
        logActivity(
            $conn,
            $_SESSION['user_id'],
            $_SESSION['user_name'] ?? 'Unknown',
            'EDIT',
            'User',
            "Updated user: $full_name — Role: $role, Status: $status"
        );
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => mysqli_error($conn)]);
    }
}
?>