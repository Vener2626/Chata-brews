<?php
session_start();

include '../db/db_connect.php';
include '../setting/log_activity.php';

require_once 'dompdf/autoload.inc.php'; 
use Dompdf\Dompdf;
use Dompdf\Options; 

error_reporting(0);
ini_set('display_errors', 0);

// ─── Parameters ───────────────────────────────────────────────
$format      = $_GET['format']      ?? 'pdf';   // pdf | excel
$report_type = $_GET['report_type'] ?? 'sales'; // sales | inventory
$range       = $_GET['range']       ?? 'daily'; // daily|weekly|monthly|yearly (sales only)

// ─── Build Sales Query & Labels ───────────────────────────────
if ($report_type === 'sales') {

    $today = date('Y-m-d');

    switch ($range) {

        case 'weekly':
            // JS sends pre-calculated Mon–Sun bounds as start & end
            $start = $_GET['start'] ?? date('Y-m-d', strtotime('monday this week'));
            $end   = $_GET['end']   ?? date('Y-m-d', strtotime('sunday this week'));
            // Sanitize
            $start = date('Y-m-d', strtotime($start));
            $end   = date('Y-m-d', strtotime($end));
            $period_label = "Week of " . date('M d', strtotime($start)) . " – " . date('M d, Y', strtotime($end));
            $filename     = "Sales_Report_Weekly_" . $start . "_to_" . $end;
            break;

        case 'monthly':
            $month = intval($_GET['month'] ?? date('n'));
            $year  = intval($_GET['year']  ?? date('Y'));
            $start = date('Y-m-01', mktime(0,0,0,$month,1,$year));
            $end   = date('Y-m-t',  mktime(0,0,0,$month,1,$year));
            $period_label = date('F Y', mktime(0,0,0,$month,1,$year));
            $filename     = "Sales_Report_Monthly_" . date('Y_m', mktime(0,0,0,$month,1,$year));
            break;

        case 'yearly':
            $year  = intval($_GET['year'] ?? date('Y'));
            $start = "$year-01-01";
            $end   = "$year-12-31";
            $period_label = "Full Year $year";
            $filename     = "Sales_Report_Yearly_$year";
            break;

        default: // daily
            $date  = $_GET['date'] ?? $today;
            $date  = date('Y-m-d', strtotime($date)); // sanitize
            $start = $date;
            $end   = $date;
            $period_label = "Daily: " . date('F d, Y', strtotime($date));
            $filename     = "Sales_Report_Daily_" . $date;
            break;
    }

    $start_safe = mysqli_real_escape_string($conn, $start);
    $end_safe   = mysqli_real_escape_string($conn, $end);

    $order_dir = ($range === 'yearly') ? 'ASC' : 'DESC';

    $query = "SELECT id, total_amount, cart_json, date_of_sale 
              FROM sales_transactions 
              WHERE DATE(date_of_sale) BETWEEN '$start_safe' AND '$end_safe'
              ORDER BY date_of_sale $order_dir";

    $result = mysqli_query($conn, $query);

} else {
    // Inventory — snapshot, no date filter
    $period_label = "Inventory Snapshot as of " . date('F d, Y');
    $filename     = "Inventory_Report_" . date('Y_m_d');
    $query = "SELECT id, name, category, price, stock, uom, quality, alert_level 
              FROM products 
              ORDER BY category ASC, name ASC";
    $result = mysqli_query($conn, $query);
}

// ─── Activity Log ─────────────────────────────────────────────
$user_id      = $_SESSION['user_id']   ?? 0;
$user_name    = $_SESSION['user_name'] ?? 'Unknown';
$format_label = strtoupper($format);
$type_label   = ucfirst($report_type);
logActivity($conn, $user_id, $user_name, 'EXPORT', 'Reports',
    "Exported $type_label Report ($format_label) - Period: $period_label");

// ─── EXCEL EXPORT ─────────────────────────────────────────────
if ($format === 'excel') {
    if (ob_get_length()) ob_end_clean();
    header('Content-Type: application/vnd.ms-excel; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '.xls"');

    echo '<html xmlns:o="urn:schemas-microsoft-com:office:office"
               xmlns:x="urn:schemas-microsoft-com:office:excel"
               xmlns="http://www.w3.org/TR/REC-html40">
    <head><meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <!--[if gte mso 9]><xml><x:ExcelWorkbook><x:ExcelWorksheets>
    <x:ExcelWorksheet><x:Name>Report</x:Name>
    <x:WorksheetOptions><x:DisplayGridlines/></x:WorksheetOptions>
    </x:ExcelWorksheet></x:ExcelWorksheets></x:ExcelWorkbook></xml><![endif]-->
    <style>
        body { font-family: Arial, sans-serif; }
        .header-title { font-size: 16pt; font-weight: bold; color: #D16A00; }
        .header-period { font-size: 11pt; color: #555; }
        th { background-color: #D16A00; color: white; font-weight: bold; padding: 8px; border: 1px solid #ccc; }
        td { padding: 6px 10px; border: 1px solid #ddd; }
        .total-row { background-color: #FFF3E0; font-weight: bold; }
        .low-stock { background-color: #FFEBEE; color: #C62828; }
    </style></head><body>';

    echo '<table><tr><td colspan="10" class="header-title">Chata Brews — ' . $type_label . ' Report</td></tr>';
    echo '<tr><td colspan="10" class="header-period">' . $period_label . '</td></tr>';
    echo '<tr><td colspan="10"></td></tr>';

    if ($report_type === 'sales') {
        if ($range === 'yearly') {
            // Group rows by month, only output months with sales
            $monthGroups = [];
            $grandTotal = 0;
            while ($row = mysqli_fetch_assoc($result)) {
                $monthKey = date('Y-m', strtotime($row['date_of_sale']));
                $monthLabel = date('F Y', strtotime($row['date_of_sale']));
                if (!isset($monthGroups[$monthKey])) {
                    $monthGroups[$monthKey] = ['label' => $monthLabel, 'rows' => []];
                }
                $monthGroups[$monthKey]['rows'][] = $row;
            }

            foreach ($monthGroups as $group) {
                echo '<tr><td colspan="10"></td></tr>';
                echo '<tr><td colspan="10" class="header-title" style="font-size:13pt;">' . $group['label'] . ' Sales</td></tr>';
                echo '<tr>
                    <th>ID</th><th>Date & Time</th><th>Items Sold</th><th>Total Amount</th>
                </tr>';
                $monthTotal = 0;
                foreach ($group['rows'] as $row) {
                    $cartData = json_decode($row['cart_json'], true);
                    $items = [];
                    if (is_array($cartData)) {
                        foreach ($cartData as $item) {
                            $items[] = ($item['name'] ?? 'Item') . " (x" . ($item['quantity'] ?? 1) . ")";
                        }
                    }
                    $formattedDate = date("M d, Y h:i A", strtotime($row['date_of_sale']));
                    $monthTotal += $row['total_amount'];
                    echo '<tr>
                        <td>' . $row['id'] . '</td>
                        <td>' . $formattedDate . '</td>
                        <td>' . htmlspecialchars(implode(", ", $items)) . '</td>
                        <td>₱' . number_format($row['total_amount'], 2) . '</td>
                    </tr>';
                }
                $grandTotal += $monthTotal;
                echo '<tr class="total-row">
                    <td colspan="3" style="text-align:right;"><strong>Month Total:</strong></td>
                    <td><strong>₱' . number_format($monthTotal, 2) . '</strong></td>
                </tr>';
            }

            echo '<tr><td colspan="10"></td></tr>';
            echo '<tr class="total-row">
                <td colspan="3" style="text-align:right;"><strong>GRAND TOTAL:</strong></td>
                <td><strong>₱' . number_format($grandTotal, 2) . '</strong></td>
            </tr>';
        } else {
            echo '<tr>
                <th>ID</th><th>Date & Time</th><th>Items Sold</th><th>Total Amount</th>
            </tr>';
            $grandTotal = 0;
            while ($row = mysqli_fetch_assoc($result)) {
                $cartData = json_decode($row['cart_json'], true);
                $items = [];
                if (is_array($cartData)) {
                    foreach ($cartData as $item) {
                        $items[] = ($item['name'] ?? 'Item') . " (x" . ($item['quantity'] ?? 1) . ")";
                    }
                }
                $formattedDate = date("M d, Y h:i A", strtotime($row['date_of_sale']));
                $grandTotal += $row['total_amount'];
                echo '<tr>
                    <td>' . $row['id'] . '</td>
                    <td>' . $formattedDate . '</td>
                    <td>' . htmlspecialchars(implode(", ", $items)) . '</td>
                    <td>₱' . number_format($row['total_amount'], 2) . '</td>
                </tr>';
            }
            echo '<tr class="total-row">
                <td colspan="3" style="text-align:right;"><strong>GRAND TOTAL:</strong></td>
                <td><strong>₱' . number_format($grandTotal, 2) . '</strong></td>
            </tr>';
        }
    } else {
        // Inventory
        echo '<tr>
            <th>ID</th><th>Name</th><th>Category</th><th>Price</th>
            <th>Stock</th><th>UOM</th><th>Quality</th><th>Status</th>
        </tr>';
        while ($row = mysqli_fetch_assoc($result)) {
            $isLow    = $row['stock'] <= $row['alert_level'];
            $rowClass = $isLow ? 'low-stock' : '';
            $status   = $isLow ? 'LOW STOCK' : 'OK';
            echo '<tr class="' . $rowClass . '">
                <td>' . $row['id'] . '</td>
                <td>' . htmlspecialchars($row['name']) . '</td>
                <td>' . htmlspecialchars($row['category'] ?? '—') . '</td>
                <td>₱' . number_format($row['price'], 2) . '</td>
                <td>' . $row['stock'] . '</td>
                <td>' . htmlspecialchars($row['uom'] ?? '—') . '</td>
                <td>' . htmlspecialchars($row['quality'] ?? '—') . '</td>
                <td>' . $status . '</td>
            </tr>';
        }
    }

    echo '</table></body></html>';
    exit;
}

// ─── PDF EXPORT ───────────────────────────────────────────────
if ($format === 'pdf') {
    $options = new Options();
    $options->set('isHtml5ParserEnabled', true);
    $options->set('isRemoteEnabled', true);
    $options->set('defaultFont', 'DejaVu Sans');

    $dompdf = new Dompdf($options);

    $brand_color = '#D16A00';

    $html = '
    <html><head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <style>
        body { font-family: "DejaVu Sans", sans-serif; color: #333; font-size: 11px; }
        .header { text-align: center; color: ' . $brand_color . '; border-bottom: 2px solid ' . $brand_color . '; padding-bottom: 10px; margin-bottom: 20px; }
        .header h1 { margin: 0 0 4px 0; font-size: 18px; }
        .header p  { margin: 0; color: #666; font-size: 11px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #eee; padding: 8px 10px; text-align: left; font-size: 10px; }
        th { background-color: #f9f9f9; color: ' . $brand_color . '; text-transform: uppercase; font-weight: bold; }
        .total-row { background-color: #FFF3E0; font-weight: bold; }
        .price { text-align: right; }
        .low-stock { background-color: #FFEBEE; color: #C62828; font-weight: bold; }
        .badge { padding: 2px 8px; border-radius: 4px; font-size: 9px; font-weight: bold; }
        .badge-ok  { background: #E8F5E9; color: #2E7D32; }
        .badge-low { background: #FFEBEE; color: #C62828; }
    </style>
    </head><body>
    <div class="header">
        <h1>Chata Brews — ' . $type_label . ' Report</h1>
        <p>' . $period_label . '</p>
    </div>';

    if ($report_type === 'sales') {
        if ($range === 'yearly') {
            // Group rows by month, only output months with sales
            $monthGroups = [];
            $grandTotal = 0;
            while ($row = mysqli_fetch_assoc($result)) {
                $monthKey = date('Y-m', strtotime($row['date_of_sale']));
                $monthLabel = date('F Y', strtotime($row['date_of_sale']));
                if (!isset($monthGroups[$monthKey])) {
                    $monthGroups[$monthKey] = ['label' => $monthLabel, 'rows' => []];
                }
                $monthGroups[$monthKey]['rows'][] = $row;
            }

            foreach ($monthGroups as $group) {
                $html .= '<h3 style="color:' . $brand_color . '; margin-top:18px; margin-bottom:6px;">' . $group['label'] . ' Sales</h3>';
                $html .= '<table><thead><tr>
                    <th>ID</th><th>Date & Time</th><th>Items Sold</th><th class="price">Amount</th>
                </tr></thead><tbody>';

                $monthTotal = 0;
                foreach ($group['rows'] as $row) {
                    $cartData = json_decode($row['cart_json'], true);
                    $items = [];
                    if (is_array($cartData)) {
                        foreach ($cartData as $item) {
                            $items[] = ($item['name'] ?? 'Item') . " (x" . ($item['quantity'] ?? 1) . ")";
                        }
                    }
                    $formattedDate = date("M d, Y h:i A", strtotime($row['date_of_sale']));
                    $monthTotal += $row['total_amount'];
                    $html .= '<tr>
                        <td>' . $row['id'] . '</td>
                        <td>' . $formattedDate . '</td>
                        <td>' . htmlspecialchars(implode(", ", $items)) . '</td>
                        <td class="price">₱' . number_format($row['total_amount'], 2) . '</td>
                    </tr>';
                }
                $grandTotal += $monthTotal;
                $html .= '<tr class="total-row">
                    <td colspan="3" style="text-align:right;">Month Total:</td>
                    <td class="price">₱' . number_format($monthTotal, 2) . '</td>
                </tr>';
                $html .= '</tbody></table>';
            }

            $html .= '<table style="margin-top:16px;"><tbody><tr class="total-row">
                <td colspan="3" style="text-align:right;">GRAND TOTAL:</td>
                <td class="price">₱' . number_format($grandTotal, 2) . '</td>
            </tr></tbody></table>';

        } else {
            $html .= '<table><thead><tr>
                <th>ID</th><th>Date & Time</th><th>Items Sold</th><th class="price">Amount</th>
            </tr></thead><tbody>';

            $grandTotal = 0;
            while ($row = mysqli_fetch_assoc($result)) {
                $cartData = json_decode($row['cart_json'], true);
                $items = [];
                if (is_array($cartData)) {
                    foreach ($cartData as $item) {
                        $items[] = ($item['name'] ?? 'Item') . " (x" . ($item['quantity'] ?? 1) . ")";
                    }
                }
                $formattedDate = date("M d, Y h:i A", strtotime($row['date_of_sale']));
                $grandTotal += $row['total_amount'];
                $html .= '<tr>
                    <td>' . $row['id'] . '</td>
                    <td>' . $formattedDate . '</td>
                    <td>' . htmlspecialchars(implode(", ", $items)) . '</td>
                    <td class="price">₱' . number_format($row['total_amount'], 2) . '</td>
                </tr>';
            }

            $html .= '<tr class="total-row">
                <td colspan="3" style="text-align:right;">GRAND TOTAL:</td>
                <td class="price">₱' . number_format($grandTotal, 2) . '</td>
            </tr>';
            $html .= '</tbody></table>';
        }

    } else {
        // Inventory PDF
        $html .= '<table><thead><tr>
            <th>ID</th><th>Name</th><th>Category</th><th>Price</th>
            <th>Stock</th><th>UOM</th><th>Quality</th><th>Status</th>
        </tr></thead><tbody>';

        while ($row = mysqli_fetch_assoc($result)) {
            $isLow  = $row['stock'] <= $row['alert_level'];
            $status = $isLow
                ? '<span class="badge badge-low">LOW STOCK</span>'
                : '<span class="badge badge-ok">OK</span>';
            $rowStyle = $isLow ? ' style="background:#fff8f8;"' : '';
            $html .= '<tr' . $rowStyle . '>
                <td>' . $row['id'] . '</td>
                <td><strong>' . htmlspecialchars($row['name']) . '</strong></td>
                <td>' . htmlspecialchars($row['category'] ?? '—') . '</td>
                <td class="price">₱' . number_format($row['price'], 2) . '</td>
                <td style="text-align:center;">' . $row['stock'] . '</td>
                <td>' . htmlspecialchars($row['uom'] ?? '—') . '</td>
                <td>' . htmlspecialchars($row['quality'] ?? '—') . '</td>
                <td>' . $status . '</td>
            </tr>';
        }
        $html .= '</tbody></table>';
    }

    $html .= '</body></html>';

    $dompdf->loadHtml($html);
    $dompdf->setPaper('A4', $report_type === 'inventory' ? 'landscape' : 'portrait');
    $dompdf->render();
    $dompdf->stream($filename . ".pdf", ["Attachment" => true]);
    exit;
}