<?php
/**
 * ============================================================
 * INVENTORY LOGGING SNIPPETS
 * ============================================================
 * Add these to your existing inventory PHP files.
 * Adjust variable names to match your actual code.
 * ============================================================
 */

// ── 1. ADD PRODUCT ──────────────────────────────────────────
// Place after a successful INSERT into products

session_start(); // if not already started
include '../settings/log_activity.php';

// After: if (mysqli_query($conn, $sql)) {
logActivity(
    $conn,
    $_SESSION['user_id'],
    $_SESSION['user_name'] ?? 'Unknown',
    'ADD',
    'Inventory',
    "Added product: {$name} (Stock: {$stock}, Price: ₱{$price})"
);


// ── 2. EDIT / UPDATE PRODUCT ─────────────────────────────────
// Place after a successful UPDATE on products

logActivity(
    $conn,
    $_SESSION['user_id'],
    $_SESSION['user_name'] ?? 'Unknown',
    'EDIT',
    'Inventory',
    "Updated product: {$name} (Stock: {$stock}, Price: ₱{$price})"
);


// ── 3. DELETE PRODUCT ────────────────────────────────────────
// Fetch the product name BEFORE running DELETE, then log after success

// Before DELETE:
$prod = mysqli_fetch_assoc(mysqli_query($conn, "SELECT name FROM products WHERE id = $id LIMIT 1"));
$product_name = $prod ? $prod['name'] : "Product #$id";

// After successful DELETE:
logActivity(
    $conn,
    $_SESSION['user_id'],
    $_SESSION['user_name'] ?? 'Unknown',
    'DELETE',
    'Inventory',
    "Deleted product: {$product_name}"
);
?>