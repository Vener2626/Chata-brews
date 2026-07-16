<?php
session_start();

// Set headers for AJAX response
header('Content-Type: application/json');

// 1. Basic security and validation
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["status" => "error", "message" => "Method not allowed"]);
    exit;
}

// 2. Check for required data (Corrected the $ typos here)
$product_name = isset($_POST['product_name']) ? htmlspecialchars($_POST['product_name']) : null;
$category     = isset($_POST['category']) ? htmlspecialchars($_POST['category']) : null;
$price        = isset($_POST['price']) ? (float)$_POST['price'] : null;
$stock        = isset($_POST['stock']) ? (int)$_POST['stock'] : null;

// Crucial check: make sure basic fields aren't empty
if (!$product_name || !$category || $price === null || $stock === null) {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Required data missing. Name, Category, Price, and Stock are mandatory."]);
    exit;
}

// 3. Handle non-mandatory data
$description = !empty($_POST['description']) ? htmlspecialchars($_POST['description']) : 'No description.';
$uom         = !empty($_POST['uom']) ? htmlspecialchars($_POST['uom']) : 'Medium';
$quality     = !empty($_POST['quality']) ? htmlspecialchars($_POST['quality']) : 'Good';
$image_url   = 'https://i.ibb.co/L5rC30s/coffee-mug.png'; // Default icon

// Item type: 'cookie' (finished good) or 'ingredient' (used for made-to-order coffees)
$item_type   = (!empty($_POST['item_type']) && $_POST['item_type'] === 'ingredient') ? 'ingredient' : 'cookie';
// Serving unit only applies to ingredients (g, ml, kg, L, pcs, etc.)
$serving_unit = ($item_type === 'ingredient' && !empty($_POST['serving_unit'])) ? htmlspecialchars($_POST['serving_unit']) : null;

// 4. Database Connection
include '../db/db_connect.php'; 
include '../setting/log_activity.php';

// 5. Prepare SQL statement (Make sure these column names match your DB exactly)
$stmt = $conn->prepare("INSERT INTO products (name, category, price, stock, description, uom, quality, image_url, item_type, serving_unit) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

if (!$stmt) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Database prepare error: " . $conn->error]);
    exit;
}

// "ssdissssss" means: string, string, double(float), integer, string x6
$stmt->bind_param("ssdissssss", $product_name, $category, $price, $stock, $description, $uom, $quality, $image_url, $item_type, $serving_unit);

if ($stmt->execute()) {
    // --- ACTIVITY LOG ---
    $user_id   = $_SESSION['user_id'] ?? 0;
    $user_name = $_SESSION['user_name'] ?? 'Unknown';
    $log_description = "Added new product: \"" . $product_name . "\" (Category: $category, Type: $item_type, Price: P" . number_format($price, 2) . ", Stock: $stock)";
    logActivity($conn, $user_id, $user_name, 'ADD', 'Inventory', $log_description);

    echo json_encode([
        "status" => "success",
        "message" => "New product: '" . $product_name . "' was successfully added!"
    ]);
} else {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Execute failed: " . $stmt->error]);
}

$stmt->close();
$conn->close();
?>