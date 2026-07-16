<?php
session_start();
include '../db/db_connect.php';
include 'log_activity.php'; // <-- Activity Logger
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = mysqli_real_escape_string($conn, $_POST['full_name']);
    $email     = mysqli_real_escape_string($conn, $_POST['email']);
    $role      = ucfirst(strtolower(mysqli_real_escape_string($conn, $_POST['role'])));
    $password  = password_hash($_POST['password'], PASSWORD_DEFAULT);

    $sql = "INSERT INTO accounts (full_name, email, password, role, status)
            VALUES ('$full_name', '$email', '$password', '$role', 'Active')";

    if (mysqli_query($conn, $sql)) {
        // Log the action
        logActivity(
            $conn,
            $_SESSION['user_id'],
            $_SESSION['user_name'] ?? 'Unknown',
            'ADD',
            'User',
            "Added new user: $full_name ($role)"
        );
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => mysqli_error($conn)]);
    }
}
?>