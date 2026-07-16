<?php
session_start();
include '../db/db_connect.php';
include 'log_activity.php'; // <-- Activity Logger

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $type   = $_POST['type']   ?? ''; // 'category' or 'uom'

    $actor_id   = $_SESSION['user_id'];
    $actor_name = $_SESSION['user_name'] ?? 'Unknown';
    $module     = ($type === 'category') ? 'Category' : 'UOM';

    // --- ADD ---
    if ($action === 'add') {
        $name = mysqli_real_escape_string($conn, $_POST['name']);

        $query = ($type === 'category')
            ? "INSERT INTO categories (category_name) VALUES ('$name')"
            : "INSERT INTO uoms (uom_name) VALUES ('$name')";

        if (mysqli_query($conn, $query)) {
            logActivity($conn, $actor_id, $actor_name, 'ADD', $module, "Added $module: $name");
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => mysqli_error($conn)]);
        }
    }

    // --- DELETE ---
    if ($action === 'delete') {
        $id = intval($_POST['id']);

        // Fetch name before deleting for a meaningful log
        if ($type === 'category') {
            $row = mysqli_fetch_assoc(mysqli_query($conn, "SELECT category_name AS name FROM categories WHERE id = $id LIMIT 1"));
        } else {
            $row = mysqli_fetch_assoc(mysqli_query($conn, "SELECT uom_name AS name FROM uoms WHERE id = $id LIMIT 1"));
        }
        $item_name = $row ? $row['name'] : "#$id";

        $query = ($type === 'category')
            ? "DELETE FROM categories WHERE id = $id"
            : "DELETE FROM uoms WHERE id = $id";

        if (mysqli_query($conn, $query)) {
            logActivity($conn, $actor_id, $actor_name, 'DELETE', $module, "Deleted $module: $item_name");
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => mysqli_error($conn)]);
        }
    }
}
mysqli_close($conn);
?>