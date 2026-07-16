<?php
session_start();

header('Content-Type: application/json');
include '../db/db_connect.php';
include '../setting/log_activity.php';

$id = $_POST['product_id'];
$name = htmlspecialchars($_POST['product_name']);
$cat = htmlspecialchars($_POST['category']);
$price = (float)$_POST['price'];
$stock = (int)$_POST['stock'];
$desc = htmlspecialchars($_POST['description']);
$uom = htmlspecialchars($_POST['uom']);
$qual = htmlspecialchars($_POST['quality']);

// Item type: 'cookie' (finished good) or 'ingredient' (used for made-to-order coffees)
$item_type   = (!empty($_POST['item_type']) && $_POST['item_type'] === 'ingredient') ? 'ingredient' : 'cookie';
// Serving unit only applies to ingredients (g, ml, kg, L, pcs, etc.)
$serving_unit = ($item_type === 'ingredient' && !empty($_POST['serving_unit'])) ? htmlspecialchars($_POST['serving_unit']) : null;

// --- Fetch old values for comparison ---
$stmt_old = $conn->prepare("SELECT name, category, price, stock, description, uom, quality, item_type, serving_unit FROM products WHERE id = ?");
$stmt_old->bind_param("i", $id);
$stmt_old->execute();
$old = $stmt_old->get_result()->fetch_assoc();
$stmt_old->close();

$sql = "UPDATE products SET name=?, category=?, price=?, stock=?, description=?, uom=?, quality=?, item_type=?, serving_unit=? WHERE id=?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ssdisssssi", $name, $cat, $price, $stock, $desc, $uom, $qual, $item_type, $serving_unit, $id);

if ($stmt->execute()) {
    // --- ACTIVITY LOG: Build a list of changed fields ---
    $changes = [];

    if ($old) {
        if ($old['name'] !== $name) {
            $changes[] = "name from \"{$old['name']}\" to \"{$name}\"";
        }
        if ($old['category'] !== $cat) {
            $changes[] = "category from \"{$old['category']}\" to \"{$cat}\"";
        }
        if ((float)$old['price'] !== $price) {
            $changes[] = "price from P" . number_format($old['price'], 2) . " to P" . number_format($price, 2);
        }
        if ((int)$old['stock'] !== $stock) {
            $changes[] = "stock from {$old['stock']} to {$stock}";
        }
        if ($old['description'] !== $desc) {
            $changes[] = "description";
        }
        if ($old['uom'] !== $uom) {
            $changes[] = "UOM from \"{$old['uom']}\" to \"{$uom}\"";
        }
        if ($old['quality'] !== $qual) {
            $changes[] = "quality from \"{$old['quality']}\" to \"{$qual}\"";
        }
        if (($old['item_type'] ?? 'cookie') !== $item_type) {
            $changes[] = "item type from \"{$old['item_type']}\" to \"{$item_type}\"";
        }
        if (($old['serving_unit'] ?? null) !== $serving_unit) {
            $old_unit = $old['serving_unit'] ?? 'none';
            $new_unit = $serving_unit ?? 'none';
            $changes[] = "serving unit from \"{$old_unit}\" to \"{$new_unit}\"";
        }
    }

    $user_id   = $_SESSION['user_id'] ?? 0;
    $user_name = $_SESSION['user_name'] ?? 'Unknown';
    $product_label = $old['name'] ?? $name;

    if (!empty($changes)) {
        $log_description = "Updated product \"" . $product_label . "\": changed " . implode(", ", $changes);
    } else {
        $log_description = "Updated product \"" . $product_label . "\" (no field changes detected)";
    }

    logActivity($conn, $user_id, $user_name, 'EDIT', 'Inventory', $log_description);

    echo json_encode(["status" => "success", "message" => "Product updated!"]);
} else {
    echo json_encode(["status" => "error", "message" => $conn->error]);
}
?>