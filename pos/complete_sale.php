<?php
session_start();

// Set headers for AJAX request
header('Content-Type: application/json');

include '../db/db_connect.php'; // Includes your database connection
include '../setting/log_activity.php'; // Includes the activity logger

// Check if data was received
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["status" => "error", "message" => "Method not allowed"]);
    exit;
}

// Get the raw POST data (JSON string)
$json_data = file_get_contents('php://input');
$cart_data = json_decode($json_data, true);

// Basic validation
if (!$cart_data || !isset($cart_data['cart']) || !isset($cart_data['total'])) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Invalid cart data received."]);
    exit;
}

$cart = $cart_data['cart'];
$total = $cart_data['total'];

// Start a Database Transaction for reliability
$conn->begin_transaction();

try {
    // 1. Create the Sale Transaction Record
    // Store the cart as a clean JSON string
    $cart_json_string = json_encode($cart); 
    
    $stmt_sale = $conn->prepare("INSERT INTO sales_transactions (total_amount, cart_json) VALUES (?, ?)");
    $stmt_sale->bind_param("ds", $total, $cart_json_string);
    $stmt_sale->execute();
    $transaction_id = $conn->insert_id; // Get the ID of the new transaction (useful for receipts)

    // 2. Update Product Stock (subtract quantity sold)
    $stmt_stock = $conn->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");

    // Build a summary of items for the activity log (e.g. "Cold Brew x2, Nachos x1")
    $item_summaries = [];

    foreach ($cart as $item_id => $item) {
        $qty_sold = $item['quantity'];
        
        // --- ADDING VALIDATION --- 
        // We need to check if we HAVE enough stock before we subtract.
        // We'll create a second check here.
        $stmt_check = $conn->prepare("SELECT stock FROM products WHERE id = ?");
        $stmt_check->bind_param("i", $item_id);
        $stmt_check->execute();
        $res_check = $stmt_check->get_result();
        $prod_data = $res_check->fetch_assoc();

        if ($prod_data['stock'] < $qty_sold) {
            // Throw an exception to stop the transaction
            throw new Exception("Not enough stock for: " . $item['name'] . " (Requested: " . $qty_sold . ", Available: " . $prod_data['stock'] . ")");
        }

        // --- SUBTRACT STOCK ---
        $stmt_stock->bind_param("ii", $qty_sold, $item_id);
        $stmt_stock->execute();

        // Add to item summary for logging
        $item_summaries[] = $item['name'] . " x" . $qty_sold;
    }

    // If we made it here, commit both changes!
    $conn->commit();

    // 3. LOG THE ACTIVITY (after successful commit, won't crash sale if it fails)
    $user_id   = $_SESSION['user_id'] ?? 0;
    $user_name = $_SESSION['user_name'] ?? 'Unknown';
    $items_str = implode(", ", $item_summaries);
    $log_description = "Completed sale #" . $transaction_id . " - Total: P" . number_format($total, 2) . ", Items: " . $items_str;

    logActivity($conn, $user_id, $user_name, 'SALE', 'Sales', $log_description);

    // Send successful response
    echo json_encode([
        "status" => "success", 
        "message" => "Sale completed successfully!",
        "total" => $total,
        "transaction_id" => $transaction_id
    ]);

} catch (Exception $e) {
    // If ANY query failed, rollback the entire transaction
    $conn->rollback();
    
    // Send back the specific error message
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Transaction failed: " . $e->getMessage()]);
}

// Close statements
$stmt_sale->close();
$stmt_stock->close();
?>