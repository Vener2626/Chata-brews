<?php
/**
 * log_activity.php
 * Reusable helper — include this in any PHP file that needs to log an action.
 *
 * Usage:
 *   include '../settings/log_activity.php';
 *   logActivity($conn, $session_user_id, $session_user_name, 'ADD', 'Inventory', 'Added product "Cold Brew 500ml"');
 *
 * @param mysqli  $conn          Active DB connection
 * @param int     $user_id       $_SESSION['user_id']
 * @param string  $user_name     $_SESSION['user_name']  (or fetch from DB)
 * @param string  $action        'ADD' | 'EDIT' | 'DELETE'
 * @param string  $module        'Inventory' | 'User' | 'Category' | 'UOM' | 'Profile'
 * @param string  $description   Human-readable description of the event
 */
function logActivity($conn, $user_id, $user_name, $action, $module, $description) {
    $user_id     = intval($user_id);
    $user_name   = mysqli_real_escape_string($conn, $user_name);
    $action      = mysqli_real_escape_string($conn, $action);
    $module      = mysqli_real_escape_string($conn, $module);
    $description = mysqli_real_escape_string($conn, $description);

    $sql = "INSERT INTO activity_logs (user_id, user_name, action, module, description)
            VALUES ('$user_id', '$user_name', '$action', '$module', '$description')";

    mysqli_query($conn, $sql);
    // Silently fails — logging should never crash the main operation
}
?>