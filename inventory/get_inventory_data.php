<?php
// FILE: inventory/get_inventory_data.php
include '../db/db_connect.php';

error_reporting(E_ALL);
ini_set('display_errors', 0);

header('Content-Type: application/json');

try {
    // ── INPUTS ───────────────────────────────────────────────────────────────
    $search_term   = isset($_GET['search'])    ? trim($_GET['search'])    : '';
    $status_filter = isset($_GET['filter'])    ? $_GET['filter']          : 'All Items';
    // 'cookie' | 'ingredient' | 'made_to_order' | 'all'
    $item_type     = isset($_GET['item_type']) ? $_GET['item_type']       : 'cookie';
    $limit  = 10;
    $page   = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
    $offset = ($page - 1) * $limit;

    // ── WHERE CLAUSE ─────────────────────────────────────────────────────────
    $where_clause = " WHERE 1=1";
    $params = [];
    $types  = "";

    $valid_types = ['cookie', 'ingredient', 'made_to_order'];
    if (in_array($item_type, $valid_types)) {
        $where_clause .= " AND item_type = ?";
        $params[] = $item_type;
        $types   .= "s";
    }

    if (!empty($search_term)) {
        $where_clause .= " AND (name LIKE ? OR description LIKE ? OR category LIKE ?)";
        $like = "%$search_term%";
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $types   .= "sss";
    }

    if ($status_filter === 'Low Stock') {
        $where_clause .= " AND stock > 0 AND stock <= alert_level";
    } elseif ($status_filter === 'In Stock') {
        $where_clause .= " AND stock > alert_level";
    } elseif ($status_filter === 'Out of Stock') {
        $where_clause .= " AND stock = 0";
    }

    // ── COUNT (for pagination) ────────────────────────────────────────────────
    $count_sql  = "SELECT COUNT(*) as total FROM products" . $where_clause;
    $stmt_count = $conn->prepare($count_sql);
    if (!empty($params)) { $stmt_count->bind_param($types, ...$params); }
    $stmt_count->execute();
    $total_records = (int)$stmt_count->get_result()->fetch_assoc()['total'];
    $total_pages   = max(1, (int)ceil($total_records / $limit));

    // ── PAGINATED DATA ────────────────────────────────────────────────────────
    $data_sql = "SELECT *, (stock * price) as inventory_value
                 FROM products"
              . $where_clause
              . " ORDER BY name ASC LIMIT ? OFFSET ?";

    $stmt_data   = $conn->prepare($data_sql);
    $data_params = array_merge($params, [$limit, $offset]);
    $data_types  = $types . "ii";
    $stmt_data->bind_param($data_types, ...$data_params);
    $stmt_data->execute();
    $result = $stmt_data->get_result();

    $products_arr = [];
    while ($row = $result->fetch_assoc()) {
        $stock = (int)$row['stock'];
        $alert = (int)$row['alert_level'];

        if ($stock === 0)        $status = "Out of Stock";
        elseif ($stock <= $alert) $status = "Low Stock";
        else                      $status = "In Stock";

        $products_arr[] = [
            "id"              => $row['id'],
            "name"            => $row['name'],
            "description"     => $row['description'],
            "category"        => $row['category'],
            "item_type"       => $row['item_type'],
            "serving_unit"    => $row['serving_unit'],
            "uom"             => $row['uom'],
            "stock"           => $stock,
            "price"           => (float)$row['price'],
            "inventory_value" => (float)$row['inventory_value'],
            "status"          => $status,
            "alert_level"     => $alert,
        ];
    }

    // ── SUMMARY (scoped to current tab, ignores search/status filter) ─────────
    $sum_where  = " WHERE 1=1";
    $sum_params = [];
    $sum_types  = "";
    if (in_array($item_type, $valid_types)) {
        $sum_where   .= " AND item_type = ?";
        $sum_params[] = $item_type;
        $sum_types   .= "s";
    }

    $stmt_sum = $conn->prepare(
        "SELECT COUNT(*) as total_items, SUM(stock * price) as total_value FROM products" . $sum_where
    );
    if (!empty($sum_params)) { $stmt_sum->bind_param($sum_types, ...$sum_params); }
    $stmt_sum->execute();
    $summary_data = $stmt_sum->get_result()->fetch_assoc();

    $stmt_low = $conn->prepare(
        "SELECT COUNT(*) as low_count FROM products" . $sum_where . " AND stock > 0 AND stock <= alert_level"
    );
    if (!empty($sum_params)) { $stmt_low->bind_param($sum_types, ...$sum_params); }
    $stmt_low->execute();
    $low_count = (int)($stmt_low->get_result()->fetch_assoc()['low_count'] ?? 0);

    // ── OUTPUT ────────────────────────────────────────────────────────────────
    echo json_encode([
        "summary" => [
            "total_items"    => (int)$summary_data['total_items'],
            "total_value"    => (float)($summary_data['total_value'] ?? 0),
            "low_stock_items"=> $low_count,
        ],
        "products"   => $products_arr,
        "pagination" => [
            "current_page"  => $page,
            "total_pages"   => $total_pages,
            "total_records" => $total_records,
        ],
        "item_type" => $item_type,
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["error" => $e->getMessage(), "trace" => $e->getTraceAsString()]);
}

$conn->close();