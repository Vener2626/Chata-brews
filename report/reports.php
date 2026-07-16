<?php 
include '../db/db_connect.php'; 
// Optional: Fetch initial summary data here if not using AJAX for the first load
?>
<?php
session_start();

// Check if the user is NOT logged in
if (!isset($_SESSION['user_id'])) {
    // Redirect to the login page
    header("Location: ../login/login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sales Reports - Chata Brews</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../sidebar/sidebar.css">
    <link rel="stylesheet" href="reports.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <?php include '../sidebar/sidebar.php'; ?>

    <div class="reports-wrapper">
        <header class="reports-header">
            <div class="header-text">
                <h1>Sales Reports</h1>
                <p>Analyze your business performance</p>
            </div>
            <button class="export-report-btn">
                <i class="fas fa-file-export"></i> Export Report
            </button>
        </header>

        <div class="filter-tabs" id="reportTabs">
            <button class="tab-btn active" data-range="daily">Daily</button>
            <button class="tab-btn" data-range="weekly">Weekly</button>
            <button class="tab-btn" data-range="monthly">Monthly</button>
        </div>

        <div class="metrics-grid">
            <div class="metric-card">
                <div class="metric-info">
                    <span class="label">Total Revenue</span>
                    <h2 id="totalRevenue">₱0.00</h2>
                    <p class="trend" id="revenueTrendContainer">
                        <i id="trendIcon" class="fas"></i> 
                        <span id="trendPercentage">+0%</span> from last period
                    </p>
                </div>
                <div class="metric-icon revenue"><i class="fas fa-chart-line"></i></div>
            </div>
            <div class="metric-card">
                <div class="metric-info">
                    <span class="label">Total Transactions</span>
                    <h2 id="totalOrders">0</h2>
                    <p class="trend-sub">Last 7 days</p>
                </div>
                <div class="metric-icon transactions"><i class="fas fa-shopping-cart"></i></div>
            </div>
            <div class="metric-card">
                <div class="metric-info">
                    <span class="label">Avg Order Value</span>
                    <h2 id="avgOrder">₱0.00</h2>
                    <p class="trend-sub">Per transaction</p>
                </div>
                <div class="metric-icon avg"><i class="fas fa-receipt"></i></div>
            </div>
        </div>

        <div class="charts-grid">
            <div class="chart-container main-chart">
                <h3>Sales Trend</h3>
                <canvas id="salesTrendChart"></canvas>
            </div>
            <div class="chart-container side-chart">
                <h3>Sales by Category</h3>
                <canvas id="categoryPieChart"></canvas>
            </div>
        </div>

        <div class="performance-section">
            <h3>Product Performance</h3>
            <table class="reports-table">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Category</th>
                        <th style="text-align: center;">Units Sold</th>
                        <th>Total Revenue</th>
                        <th>Avg. Selling Price</th>
                    </tr>
                </thead>
                <tbody id="performanceTableBody">
                    </tbody>
            </table>
        </div>
    </div>

    <script src="report.js"></script>
    <div id="exportModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-file-export"></i> Export Report</h3>
            <span class="close-modal">&times;</span>
        </div>
        <div class="modal-body">

            <!-- Row 1: Report Type + Format -->
            <div class="export-inputs" style="margin-bottom: 15px;">
                <div class="input-group">
                    <label>Report Type</label>
                    <select id="reportType" onchange="toggleRangeSection()" style="width: 100%; padding: 10px; border-radius: 6px; border: 1px solid #ddd;">
                        <option value="sales">Sales Report</option>
                        <option value="inventory">Inventory Snapshot</option>
                    </select>
                </div>
                <div class="input-group">
                    <label>Export Format</label>
                    <select id="exportFormat" style="width: 100%; padding: 10px; border-radius: 6px; border: 1px solid #ddd;">
                        <option value="pdf">PDF Document (.pdf)</option>
                        <option value="excel">Excel Spreadsheet (.xls)</option>
                    </select>
                </div>
            </div>

            <!-- Time Range (Sales only) -->
            <div class="modal-divider"></div>
            <div id="rangeSection">
                <div class="input-group">
                    <label>Time Range</label>
                    <div class="range-btn-group" id="rangeButtons">
                        <button type="button" class="range-btn active" data-range="daily">Daily</button>
                        <button type="button" class="range-btn" data-range="weekly">Weekly</button>
                        <button type="button" class="range-btn" data-range="monthly">Monthly</button>
                        <button type="button" class="range-btn" data-range="yearly">Yearly</button>
                    </div>
                </div>

                <!-- Daily: single date picker -->
                <div id="picker-daily" class="range-picker">
                    <div class="input-group">
                        <label>Select Date</label>
                        <input type="date" id="dailyDate" value="<?php echo date('Y-m-d'); ?>">
                    </div>
                </div>

                <!-- Weekly: week picker (Mon–Sun) -->
                <div id="picker-weekly" class="range-picker" style="display:none;">
                    <div class="input-group">
                        <label>Select Week (pick any day)</label>
                        <input type="date" id="weeklyDate" value="<?php echo date('Y-m-d'); ?>">
                    </div>
                    <p id="weekRangeLabel" class="range-hint"></p>
                </div>

                <!-- Monthly: month + year -->
                <div id="picker-monthly" class="range-picker" style="display:none;">
                    <div class="export-inputs" style="margin-bottom:0;">
                        <div class="input-group">
                            <label>Month</label>
                            <select id="monthlyMonth">
                                <?php
                                $current_month = (int) date('n');
                                $month_names = [1=>'January',2=>'February',3=>'March',4=>'April',5=>'May',6=>'June',7=>'July',8=>'August',9=>'September',10=>'October',11=>'November',12=>'December'];
                                foreach ($month_names as $num => $name) {
                                    $sel = ($num === $current_month) ? 'selected' : '';
                                    echo "<option value=\"$num\" $sel>$name</option>";
                                }
                                ?>
                            </select>
                        </div>
                        <div class="input-group">
                            <label>Year</label>
                            <select id="monthlyYear">
                                <?php
                                $cy = (int) date('Y');
                                $years = [$cy];
                                $yr = mysqli_query($conn, "SELECT DISTINCT YEAR(date_of_sale) as yr FROM sales_transactions ORDER BY yr ASC");
                                if ($yr) while ($r = mysqli_fetch_assoc($yr)) $years[] = (int)$r['yr'];
                                $years = array_unique($years); sort($years);
                                foreach ($years as $y) { $sel = ($y===$cy)?'selected':''; echo "<option value=\"$y\" $sel>$y</option>"; }
                                ?>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Yearly: year dropdown -->
                <div id="picker-yearly" class="range-picker" style="display:none;">
                    <div class="input-group">
                        <label>Select Year</label>
                        <select id="yearlyYear">
                            <?php
                            $cy = (int) date('Y');
                            $years = [$cy];
                            $yr2 = mysqli_query($conn, "SELECT DISTINCT YEAR(date_of_sale) as yr FROM sales_transactions ORDER BY yr ASC");
                            if ($yr2) while ($r2 = mysqli_fetch_assoc($yr2)) $years[] = (int)$r2['yr'];
                            $years = array_unique($years); rsort($years);
                            foreach ($years as $y) { $sel = ($y===$cy)?'selected':''; echo "<option value=\"$y\" $sel>$y</option>"; }
                            ?>
                        </select>
                    </div>
                </div>
            </div>

            <button id="confirmExportBtn" class="export-report-btn" style="width: 100%; margin-top: 20px; justify-content: center;">
                <i class="fas fa-download"></i> Generate and Download
            </button>
        </div>
    </div>
</div>
</body>
</html>