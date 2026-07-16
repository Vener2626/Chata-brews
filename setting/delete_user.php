<?php
session_start();
include '../db/db_connect.php';
include 'log_activity.php'; // <-- Activity Logger
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id'])) {
    $id              = intval($_POST['id']);
    $current_user_id = $_SESSION['user_id'];

    if ($id == $current_user_id) {
        echo json_encode(['success' => false, 'message' => 'Security Error: You cannot delete the account you are currently logged into.']);
        exit;
    }

    if ($id == 1) {
        echo json_encode(['success' => false, 'message' => 'The system administrator account is protected and cannot be deleted.']);
        exit;
    }

    // Fetch name before deleting for the log description
    $user_row = mysqli_fetch_assoc(mysqli_query($conn, "SELECT full_name, role FROM accounts WHERE id = $id LIMIT 1"));
    $deleted_name = $user_row ? $user_row['full_name'] : "User #$id";
    $deleted_role = $user_row ? $user_row['role'] : '';

    $sql = "DELETE FROM accounts WHERE id = $id";

    if (mysqli_query($conn, $sql)) {
        logActivity(
            $conn,
            $current_user_id,
            $_SESSION['user_name'] ?? 'Unknown',
            'DELETE',
            'User',
            "Deleted user: $deleted_name ($deleted_role)"
        );
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . mysqli_error($conn)]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request.']);
}
?>