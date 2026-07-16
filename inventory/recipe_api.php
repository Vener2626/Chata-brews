<?php
// FILE: inventory/recipe_api.php
// Serves recipe data for the inventory Recipe Modal (view-only from modal).
// Also used by POS/update_stock.php for ingredient deduction at sale time.

session_start();
include '../db/db_connect.php';
include '../setting/log_activity.php';

error_reporting(E_ALL);
ini_set('display_errors', 0);
header('Content-Type: application/json');

$action = $_REQUEST['action'] ?? '';

try {
    switch ($action) {

        // ── options: dropdowns for any internal recipe editor ────────────────
        case 'options':
            $coffees = [];
            $res = $conn->query(
                "SELECT id, name FROM products
                 WHERE item_type = 'made_to_order'
                 ORDER BY name ASC"
            );
            while ($row = $res->fetch_assoc()) $coffees[] = $row;

            $ingredients = [];
            $res2 = $conn->query(
                "SELECT id, name, serving_unit, stock FROM products
                 WHERE item_type = 'ingredient'
                 ORDER BY name ASC"
            );
            while ($row = $res2->fetch_assoc()) $ingredients[] = $row;

            echo json_encode(["coffees" => $coffees, "ingredients" => $ingredients]);
            break;

        // ── get: fetch a single product's recipe for the modal ───────────────
        case 'get':
            $coffee_id = (int)($_GET['coffee_id'] ?? 0);
            if (!$coffee_id) {
                echo json_encode(["recipe" => []]);
                break;
            }

            $stmt = $conn->prepare(
                "SELECT r.id,
                        r.ingredient_product_id,
                        r.quantity_used,
                        r.unit,
                        p.name         AS ingredient_name,
                        p.serving_unit AS ingredient_unit,
                        p.stock        AS ingredient_stock
                 FROM   recipes r
                 JOIN   products p ON p.id = r.ingredient_product_id
                 WHERE  r.coffee_product_id = ?
                 ORDER  BY p.name ASC"
            );
            $stmt->bind_param("i", $coffee_id);
            $stmt->execute();
            $res   = $stmt->get_result();
            $items = [];
            while ($row = $res->fetch_assoc()) $items[] = $row;

            echo json_encode(["recipe" => $items]);
            break;

        // ── save: upsert one ingredient line (for future admin editor) ────────
        case 'save':
            $coffee_id     = (int)($_POST['coffee_id']     ?? 0);
            $ingredient_id = (int)($_POST['ingredient_id'] ?? 0);
            $quantity      = (float)($_POST['quantity']    ?? 0);
            $unit          = trim($_POST['unit']           ?? '');

            if (!$coffee_id || !$ingredient_id || $quantity <= 0 || $unit === '') {
                echo json_encode(["status" => "error", "message" => "Invalid recipe data."]);
                break;
            }

            $stmt = $conn->prepare(
                "INSERT INTO recipes (coffee_product_id, ingredient_product_id, quantity_used, unit)
                 VALUES (?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE quantity_used = VALUES(quantity_used), unit = VALUES(unit)"
            );
            $stmt->bind_param("iids", $coffee_id, $ingredient_id, $quantity, $unit);

            if ($stmt->execute()) {
                logActivity(
                    $conn,
                    $_SESSION['user_id']   ?? 0,
                    $_SESSION['user_name'] ?? 'Unknown',
                    'EDIT',
                    'Inventory',
                    "Updated recipe (product #$coffee_id): ingredient #$ingredient_id = $quantity $unit"
                );
                echo json_encode(["status" => "success", "message" => "Recipe item saved."]);
            } else {
                echo json_encode(["status" => "error", "message" => "Failed to save: " . $conn->error]);
            }
            break;

        // ── delete: remove one ingredient line (for future admin editor) ──────
        case 'delete':
            $recipe_id = (int)($_POST['recipe_id'] ?? 0);
            if (!$recipe_id) {
                echo json_encode(["status" => "error", "message" => "Missing recipe_id."]);
                break;
            }

            $stmt = $conn->prepare("DELETE FROM recipes WHERE id = ?");
            $stmt->bind_param("i", $recipe_id);
            if ($stmt->execute()) {
                logActivity(
                    $conn,
                    $_SESSION['user_id']   ?? 0,
                    $_SESSION['user_name'] ?? 'Unknown',
                    'DELETE',
                    'Inventory',
                    "Removed recipe ingredient (recipe row #$recipe_id)"
                );
                echo json_encode(["status" => "success", "message" => "Recipe item removed."]);
            } else {
                echo json_encode(["status" => "error", "message" => "Failed to delete: " . $conn->error]);
            }
            break;

        default:
            http_response_code(400);
            echo json_encode(["status" => "error", "message" => "Unknown action: $action"]);
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => $e->getMessage()]);
}

$conn->close();