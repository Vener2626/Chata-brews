<?php
session_start();
include '../db/db_connect.php';
include 'log_activity.php'; // <-- Activity Logger
header('Content-Type: application/json');
ob_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $full_name = mysqli_real_escape_string($conn, $_POST['full_name']);
        $email     = mysqli_real_escape_string($conn, $_POST['email']);

        // Use the session user_id instead of hardcoded 1
        $user_id = $_SESSION['user_id'];
        $sql     = "UPDATE accounts SET full_name = '$full_name', email = '$email' WHERE id = $user_id";

        if (mysqli_query($conn, $sql)) {
            logActivity(
                $conn,
                $user_id,
                $full_name,
                'EDIT',
                'Profile',
                "Updated own profile — Name: $full_name, Email: $email"
            );
            ob_clean();
            echo json_encode(['success' => true]);
        } else {
            throw new Exception(mysqli_error($conn));
        }
    } catch (Exception $e) {
        ob_clean();
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
}
exit;
?>