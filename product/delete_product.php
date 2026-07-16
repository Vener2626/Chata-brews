<?php
session_start();

header('Content-Type: application/json');
include '../db/db_connect.php';
include '../setting/log_activity.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id'])) {
    $id = (int)$_POST['id'];

    // Fetch product details before deleting (for the log description)
    $stmt_fetch = $conn->prepare("SELECT name, category, price, stock FROM products WHERE id = ?");
    $stmt_fetch->bind_param("i", $id);
    $stmt_fetch->execute();
    $res_fetch = $stmt_fetch->get_result();
    $product = $res_fetch->fetch_assoc();
    $stmt_fetch->close();

    $stmt = $conn->prepare("DELETE FROM products WHERE id = ?");
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        // --- ACTIVITY LOG ---
        $user_id   = $_SESSION['user_id'] ?? 0;
        $user_name = $_SESSION['user_name'] ?? 'Unknown';
        $product_name = $product['name'] ?? "ID #$id";
        $log_description = "Deleted product: \"" . $product_name . "\"";
        if ($product) {
            $log_description .= " (Category: " . $product['category'] . ", Price: P" . number_format($product['price'], 2) . ", Stock: " . $product['stock'] . ")";
        }
        logActivity($conn, $user_id, $user_name, 'DELETE', 'Inventory', $log_description);

        echo json_encode(["status" => "success", "message" => "Product has been removed from catalog."]);
    } else {
        echo json_encode(["status" => "error", "message" => "Database error: " . $conn->error]);
    }
    $stmt->close();
} else {
    echo json_encode(["status" => "error", "message" => "Invalid Request"]);
}
$conn->close();
?>