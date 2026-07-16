<?php
session_start();

// Update this path if your connection file is in the 'config' folder instead
include '../db/db_connect.php'; 

// 1. Check if the user is NOT logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login/login.php");
    exit();
}

/**
 * --- 2. FETCH SUMMARY DATA FOR CARDS ---
 */

// Total Sales (Count of all transactions)
$sales_count_result = mysqli_query($conn, "SELECT COUNT(*) as total_sales FROM sales_transactions");
$sales_count = mysqli_fetch_assoc($sales_count_result)['total_sales'] ?? 0;

// Total Revenue (Sum of all total_amount values)
$revenue_result = mysqli_query($conn, "SELECT SUM(total_amount) as total_revenue FROM sales_transactions");
$total_revenue = mysqli_fetch_assoc($revenue_result)['total_revenue'] ?? 0;

// Total Products Count (How many unique items are in the system)
$products_result = mysqli_query($conn, "SELECT COUNT(*) as total_products FROM products");
$total_products = mysqli_fetch_assoc($products_result)['total_products'] ?? 0;

// Low Stock Items (Where current stock is at or below the alert_level)
$low_stock_result = mysqli_query($conn, "SELECT COUNT(*) as low_stock FROM products WHERE stock <= alert_level");
$low_stock = mysqli_fetch_assoc($low_stock_result)['low_stock'] ?? 0;

/**
 * --- 3. FETCH RECENT SALES ---
 * Logic: Order by date (newest first) and limit to exactly 5 rows.
 */
$recent_sales_query = "SELECT id, total_amount, cart_json, date_of_sale 
                       FROM sales_transactions 
                       ORDER BY date_of_sale DESC 
                       LIMIT 5";
$recent_sales_result = mysqli_query($conn, $recent_sales_query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chata Brews - Dashboard</title>
    
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href=../sidebar/sidebar.css>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>

    <?php include '../sidebar/sidebar.php'; ?>

    <div class="main-content">
        <div class="dashboard-header">
            <h1>Dashboard</h1>
            <p>Welcome back! Here's your business overview.</p>
        </div>

        <div class="summary-grid">
            <div class="card">
                <div class="card-top">
                    <div class="icon-box icon-sales"><i class="fas fa-shopping-cart"></i></div>
                    <span class="trend trend-up"><i class="fas fa-chart-line"></i></span>
                </div>
                <span class="card-value"><?= number_format($sales_count) ?></span>
                <span class="card-label">Total Sales</span>
            </div>

            <div class="card">
                <div class="card-top">
                    <div class="icon-box icon-revenue"><i class="fas fa-ruble-sign"></i></div>
                    <span class="trend trend-up"><i class="fas fa-chart-line"></i></span>
                </div>
                <span class="card-value text-green">&#8369;<?= number_format($total_revenue, 2) ?></span>
                <span class="card-label">Total Revenue</span>
            </div>

            <div class="card">
                <div class="card-top">
                    <div class="icon-box icon-products"><i class="fas fa-cubes"></i></div>
                    <span class="trend trend-up"><i class="fas fa-chart-line"></i></span>
                </div>
                <span class="card-value text-purple"><?= number_format($total_products) ?></span>
                <span class="card-label">Products</span>
            </div>

            <div class="card">
                <div class="card-top">
                    <div class="icon-box icon-stock"><i class="fas fa-exclamation-triangle"></i></div>
                    <span class="trend trend-up"><i class="fas fa-chart-line"></i></span>
                </div>
                <span class="card-value text-red"><?= number_format($low_stock) ?></span>
                <span class="card-label">Low Stock Items</span>
            </div>
        </div>

            <div class="sales-section">
                <h3>Recent Sales</h3>
                <table>
                    <thead>
                        <tr>
                            <th>Sale ID</th>
                            <th>Date</th>
                            <th>Items</th>
                            <th style="text-align: right;">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        if (mysqli_num_rows($recent_sales_result) > 0):
                            while($row = mysqli_fetch_assoc($recent_sales_result)): 
                                // Decode JSON to count the items inside the cart
                                $cart_data = json_decode($row['cart_json'], true);
                                $item_count = is_array($cart_data) ? count($cart_data) : 0;
                                $formatted_date = date('M d, h:i A', strtotime($row['date_of_sale']));
                        ?>
                        <tr>
                            <td class="text-muted">#<?= $row['id'] ?></td>
                            <td><?= $formatted_date ?></td>
                            <td><?= $item_count ?> items</td>
                            <td style="text-align: right; font-weight: bold;">&#8369;<?= number_format($row['total_amount'], 2) ?></td>
                        </tr>
                        <?php 
                            endwhile; 
                        else: 
                        ?>
                        <tr>
                            <td colspan="4" style="text-align: center; padding: 20px; color: #888;">No sales recorded yet.</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
</body>
</html>