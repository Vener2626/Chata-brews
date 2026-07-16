<?php
include '../db/db_connect.php';
header('Content-Type: application/json');

ini_set('display_errors', 0); 
error_reporting(E_ALL);

try {
    $range = $_GET['range'] ?? 'daily';
    $current_where = "";
    $prev_where = "";
    $chart_labels = [];
    $sales_accumulator = [];

    // 1. Setup Date Ranges for Current and Previous Periods
    if ($range === 'daily') {
        $current_where = "WHERE date_of_sale >= CURDATE() AND date_of_sale < DATE_ADD(CURDATE(), INTERVAL 1 DAY)";
        $prev_where = "WHERE date_of_sale >= DATE_SUB(CURDATE(), INTERVAL 1 DAY) AND date_of_sale < CURDATE()";
        
        $chart_labels = ['8AM', '9AM', '10AM', '11AM', '12PM', '1PM', '2PM', '3PM', '4PM', '5PM', '6PM', '7PM', '8PM', '9PM', '10PM'];
        $sales_accumulator = array_fill(8, 15, 0); 
    } elseif ($range === 'weekly') {
        $current_where = "WHERE date_of_sale >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)";
        $prev_where = "WHERE date_of_sale >= DATE_SUB(CURDATE(), INTERVAL 14 DAY) AND date_of_sale < DATE_SUB(CURDATE(), INTERVAL 7 DAY)";
        
        $chart_labels = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
        $sales_accumulator = array_fill_keys($chart_labels, 0);
    } elseif ($range === 'monthly') {
        $current_where = "WHERE date_of_sale >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)";
        $prev_where = "WHERE date_of_sale >= DATE_SUB(CURDATE(), INTERVAL 60 DAY) AND date_of_sale < DATE_SUB(CURDATE(), INTERVAL 30 DAY)";
        
        for ($i = 29; $i >= 0; $i--) {
            $date_key = date('M d', strtotime("-$i days"));
            $chart_labels[] = $date_key;
            $sales_accumulator[$date_key] = 0;
        }
    }

    // 2. Get Previous Period Revenue
    $prev_res = $conn->query("SELECT SUM(total_amount) as total FROM sales_transactions $prev_where");
    $prev_revenue = (float)($prev_res->fetch_assoc()['total'] ?? 0);

    // 3. Get Current Period Data
    $sql = "SELECT total_amount, cart_json, date_of_sale FROM sales_transactions $current_where ORDER BY date_of_sale ASC";
    $result = $conn->query($sql);

    $summary = [
        'total_revenue' => 0, 
        'prev_revenue' => $prev_revenue, // Added this line
        'total_orders' => 0, 
        'avg_order' => 0
    ];
    $products_data = [];

    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $amount = (float)$row['total_amount'];
            $timestamp = strtotime($row['date_of_sale']);
            $summary['total_revenue'] += $amount;
            $summary['total_orders']++;

            // Chart Mapping
            if ($range === 'daily') {
                $hour = (int)date('H', $timestamp);
                if (isset($sales_accumulator[$hour])) $sales_accumulator[$hour] += $amount;
            } elseif ($range === 'weekly') {
                $dayName = date('l', $timestamp);
                if (isset($sales_accumulator[$dayName])) $sales_accumulator[$dayName] += $amount;
            } elseif ($range === 'monthly') {
                $dayLabel = date('M d', $timestamp);
                if (isset($sales_accumulator[$dayLabel])) $sales_accumulator[$dayLabel] += $amount;
            }

            // Product & Category Logic
            $cart = json_decode($row['cart_json'], true);
            if (is_array($cart)) {
                foreach ($cart as $item) {
                    $name = $item['name'] ?? 'Unknown Product';
                    $category = 'General'; // Default

                    // Dynamic Category Assignment based on names
                    if (stripos($name, 'Horchata') !== false) $category = 'Horchata';
                    elseif (stripos($name, 'Cookie') !== false) $category = 'Cookies';
                    elseif (stripos($name, 'Nacho') !== false) $category = 'Nachos';

                    if (!isset($products_data[$name])) {
                        $products_data[$name] = ['name' => $name, 'category' => $category, 'units_sold' => 0, 'revenue' => 0];
                    }
                    
                    $qty = (int)($item['quantity'] ?? ($item['qty'] ?? 1));
                    $price = (float)($item['price'] ?? 0);
                    $products_data[$name]['units_sold'] += $qty;
                    $products_data[$name]['revenue'] += ($price * $qty);
                }
            }
        }
        $summary['avg_order'] = $summary['total_orders'] > 0 ? $summary['total_revenue'] / $summary['total_orders'] : 0;
    }

    echo json_encode([
        "summary" => $summary,
        "products" => array_values($products_data),
        "chartData" => [
            "sales" => array_values($sales_accumulator),
            "labels" => $chart_labels
        ]
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["error" => $e->getMessage()]);
}

