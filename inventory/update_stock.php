<?php
// FILE: inventory/update_stock.php
header('Content-Type: application/json');

ini_set('display_errors', 1);
error_reporting(E_ALL);

session_start(); // Needed for logging

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(["status" => "error", "message" => "Method not allowed"]);
    exit;
}

include '../db/db_connect.php';
include '../setting/log_activity.php'; // <-- Activity Logger

// ─── Mode 1: Manual stock adjustment (Cookies / Ingredients tabs) ─────────
// Used by inventory.js: id=<product_id>&adjust=<+/-int>
if (isset($_POST['id']) && isset($_POST['adjust'])) {

    $product_id = (int)$_POST['id'];
    $adjustment = (int)$_POST['adjust'];

    if (!$product_id) {
        http_response_code(400);
        echo json_encode(["status" => "error", "message" => "Missing parameters."]);
        exit;
    }

    $check_sql  = "SELECT name, stock, uom, serving_unit, item_type FROM products WHERE id = ?";
    $check_stmt = $conn->prepare($check_sql);
    $check_stmt->bind_param("i", $product_id);
    $check_stmt->execute();
    $current_product = $check_stmt->get_result()->fetch_assoc();

    if (!$current_product) {
        echo json_encode(["status" => "error", "message" => "Product not found."]);
        exit;
    }

    $new_stock = $current_product['stock'] + $adjustment;

    if ($new_stock < 0) {
        echo json_encode(["status" => "error", "message" => "Cannot drop stock below zero."]);
        exit;
    }

    $update_sql  = "UPDATE products SET stock = ? WHERE id = ?";
    $update_stmt = $conn->prepare($update_sql);
    $update_stmt->bind_param("ii", $new_stock, $product_id);

    if ($update_stmt->execute()) {
        $action_word = ($adjustment > 0) ? "Increased" : "Decreased";
        // Display unit: ingredients use serving_unit (g, ml, etc.), cookies use uom (pcs)
        $unit_label  = $current_product['item_type'] === 'ingredient'
            ? ($current_product['serving_unit'] ?: $current_product['uom'])
            : $current_product['uom'];

        $final_message = "Successfully " . $action_word . " stock for '" . $current_product['name'] . "' to " . $new_stock . " " . $unit_label . ".";

        logActivity(
            $conn,
            $_SESSION['user_id']   ?? 0,
            $_SESSION['user_name'] ?? 'Unknown',
            'EDIT',
            'Inventory',
            $action_word . " stock for '" . $current_product['name'] . "': " . $current_product['stock'] . " → " . $new_stock . " " . $unit_label
        );

        echo json_encode([
            "status"    => "success",
            "message"   => $final_message,
            "new_stock" => $new_stock
        ]);
    } else {
        echo json_encode(["status" => "error", "message" => "Failed to update database: " . $conn->error]);
    }

    $conn->close();
    exit;
}

// ─── Mode 2: Recipe-based deduction (Made-to-order coffee sold via POS) ───
// Used by POS/checkout: coffee_id=<product_id>&qty=<int>
// Looks up the recipe for the coffee product and deducts each ingredient's
// stock by (quantity_used * qty), recording everything in one transaction.
if (isset($_POST['coffee_id'])) {

    $coffee_id = (int)$_POST['coffee_id'];
    $qty       = isset($_POST['qty']) ? max(1, (int)$_POST['qty']) : 1;

    if (!$coffee_id) {
        http_response_code(400);
        echo json_encode(["status" => "error", "message" => "Missing coffee_id."]);
        exit;
    }

    // Fetch the coffee product name for logging
    $coffee_stmt = $conn->prepare("SELECT name FROM products WHERE id = ?");
    $coffee_stmt->bind_param("i", $coffee_id);
    $coffee_stmt->execute();
    $coffee = $coffee_stmt->get_result()->fetch_assoc();

    if (!$coffee) {
        echo json_encode(["status" => "error", "message" => "Coffee product not found."]);
        exit;
    }

    // Fetch the recipe (ingredients + quantities required per order)
    $recipe_sql = "SELECT r.ingredient_product_id, r.quantity_used, r.unit,
                           p.name, p.stock, p.serving_unit
                    FROM recipes r
                    JOIN products p ON p.id = r.ingredient_product_id
                    WHERE r.coffee_product_id = ?";
    $recipe_stmt = $conn->prepare($recipe_sql);
    $recipe_stmt->bind_param("i", $coffee_id);
    $recipe_stmt->execute();
    $recipe_result = $recipe_stmt->get_result();

    $ingredients = [];
    while ($row = $recipe_result->fetch_assoc()) {
        $ingredients[] = $row;
    }

    if (empty($ingredients)) {
        // No recipe defined - nothing to deduct, but not an error
        echo json_encode([
            "status"  => "success",
            "message" => "No recipe defined for '" . $coffee['name'] . "'. No ingredients deducted.",
            "deducted" => []
        ]);
        $conn->close();
        exit;
    }

    // Pre-check: make sure there's enough stock for ALL ingredients before deducting any
    $insufficient = [];
    foreach ($ingredients as $ing) {
        $needed = $ing['quantity_used'] * $qty;
        if ($ing['stock'] < $needed) {
            $insufficient[] = $ing['name'] . " (needs " . $needed . " " . $ing['unit'] . ", has " . $ing['stock'] . " " . ($ing['serving_unit'] ?: $ing['unit']) . ")";
        }
    }

    if (!empty($insufficient)) {
        echo json_encode([
            "status"  => "error",
            "message" => "Insufficient ingredient stock: " . implode(", ", $insufficient)
        ]);
        $conn->close();
        exit;
    }

    // Deduct each ingredient
    $conn->begin_transaction();
    try {
        $deducted = [];
        foreach ($ingredients as $ing) {
            $needed    = $ing['quantity_used'] * $qty;
            $new_stock = $ing['stock'] - $needed;

            $upd = $conn->prepare("UPDATE products SET stock = ? WHERE id = ?");
            $upd->bind_param("ii", $new_stock, $ing['ingredient_product_id']);
            $upd->execute();

            $unit_label = $ing['serving_unit'] ?: $ing['unit'];

            logActivity(
                $conn,
                $_SESSION['user_id']   ?? 0,
                $_SESSION['user_name'] ?? 'Unknown',
                'EDIT',
                'Inventory',
                "Auto-deducted ingredient '" . $ing['name'] . "' for '" . $coffee['name'] . "' x" . $qty . ": " . $ing['stock'] . " → " . $new_stock . " " . $unit_label
            );

            $deducted[] = [
                "ingredient_id" => $ing['ingredient_product_id'],
                "name"          => $ing['name'],
                "deducted"      => $needed,
                "unit"          => $unit_label,
                "new_stock"     => $new_stock
            ];
        }

        $conn->commit();

        echo json_encode([
            "status"   => "success",
            "message"  => "Ingredients deducted for '" . $coffee['name'] . "' x" . $qty . ".",
            "deducted" => $deducted
        ]);
    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode(["status" => "error", "message" => "Failed to deduct ingredients: " . $e->getMessage()]);
    }

    $conn->close();
    exit;
}

// ─── Neither mode matched ──────────────────────────────────────────────
http_response_code(400);
echo json_encode(["status" => "error", "message" => "Missing parameters."]);
$conn->close();