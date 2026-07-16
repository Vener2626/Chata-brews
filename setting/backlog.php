<?php
session_start();
include '../db/db_connect.php';

// --- ACCESS CONTROL: Owner Only ---
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login/login.php");
    exit();
}

$current_user_id = $_SESSION['user_id'];
$role_query = mysqli_query($conn, "SELECT role FROM accounts WHERE id = $current_user_id LIMIT 1");
$role_row   = mysqli_fetch_assoc($role_query);

if (!$role_row || $role_row['role'] !== 'Owner') {
    header("Location: ../dashboard/dashboard.php");
    exit();
}

// --- FILTERS ---
$filter_module = isset($_GET['module']) ? mysqli_real_escape_string($conn, $_GET['module']) : '';
$filter_action = isset($_GET['action']) ? mysqli_real_escape_string($conn, $_GET['action']) : '';
$filter_date   = isset($_GET['date'])   ? mysqli_real_escape_string($conn, $_GET['date'])   : '';
$search        = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';

$where = [];
if ($filter_module) $where[] = "module = '$filter_module'";
if ($filter_action) $where[] = "action = '$filter_action'";
if ($filter_date)   $where[] = "DATE(created_at) = '$filter_date'";
if ($search)        $where[] = "(user_name LIKE '%$search%' OR description LIKE '%$search%')";

$where_sql = count($where) ? 'WHERE ' . implode(' AND ', $where) : '';

// --- PAGINATION ---
$per_page    = 20;
$page        = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset      = ($page - 1) * $per_page;

$total_query = mysqli_query($conn, "SELECT COUNT(*) as cnt FROM activity_logs $where_sql");
$total_row   = mysqli_fetch_assoc($total_query);
$total_rows  = $total_row['cnt'];
$total_pages = ceil($total_rows / $per_page);

$logs_query  = mysqli_query($conn, "
    SELECT al.*, acc.role AS user_role
    FROM activity_logs al
    LEFT JOIN accounts acc ON acc.id = al.user_id
    $where_sql
    ORDER BY al.created_at DESC LIMIT $per_page OFFSET $offset
");

// --- SUMMARY COUNTS ---
$summary = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT
        SUM(action = 'ADD')    AS total_add,
        SUM(action = 'EDIT')   AS total_edit,
        SUM(action = 'DELETE') AS total_delete,
        COUNT(*)               AS total_all
    FROM activity_logs
"));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Activity Backlog - Chata Brews</title>
    <link rel="stylesheet" href="../sidebar/sidebar.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="settings.css">
    <style>
        /* ── Backlog-specific styles ── */
        .backlog-wrapper {
            flex-grow: 1;
            padding: 40px;
            overflow-y: auto;
            box-sizing: border-box;
        }

        /* Summary Cards */
        .summary-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 16px;
            margin-bottom: 28px;
        }

        .summary-card {
            background: #fff;
            border-radius: 12px;
            padding: 20px 24px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .summary-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.3rem;
            flex-shrink: 0;
        }

        .icon-all    { background: #FFF3E0; color: #D16A00; }
        .icon-add    { background: #E8F5E9; color: #2E7D32; }
        .icon-edit   { background: #E3F2FD; color: #1565C0; }
        .icon-delete { background: #FFEBEE; color: #C62828; }

        .summary-info p  { margin: 0; font-size: 0.8rem; color: #888; }
        .summary-info h3 { margin: 4px 0 0 0; font-size: 1.6rem; font-weight: 700; color: #1A1A1A; }

        /* Filter Bar */
        .filter-bar {
            background: #fff;
            border-radius: 12px;
            padding: 18px 24px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            margin-bottom: 20px;
            display: flex;
            gap: 12px;
            align-items: center;
            flex-wrap: wrap;
        }

        .filter-bar input,
        .filter-bar select {
            padding: 9px 12px;
            border: 1px solid #DDD;
            border-radius: 8px;
            font-size: 0.875rem;
            outline: none;
            transition: border-color 0.2s;
            background: #FAFAFA;
        }

        .filter-bar input:focus,
        .filter-bar select:focus { border-color: #D16A00; background: #fff; }

        .filter-bar input[type="text"] { flex: 1; min-width: 180px; }

        .btn-filter {
            background: #D16A00;
            color: white;
            border: none;
            padding: 9px 18px;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            font-size: 0.875rem;
            transition: background 0.2s;
        }
        .btn-filter:hover { background: #b05a00; }

        .btn-clear {
            background: #f1f1f1;
            color: #666;
            border: none;
            padding: 9px 14px;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            font-size: 0.875rem;
            text-decoration: none;
            transition: background 0.2s;
        }
        .btn-clear:hover { background: #e0e0e0; }

        /* Log Table */
        .log-card {
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.05);
            overflow: hidden;
        }

        .log-card table { margin: 0; }

        .log-card th {
            background: #FAFAFA;
            font-size: 0.78rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #888;
            padding: 14px 16px;
        }

        .log-card td { padding: 14px 16px; vertical-align: middle; }

        .log-card tr:last-child td { border-bottom: none; }

        .log-card tbody tr:hover { background: #FFFBF7; }

        /* Action Badges */
        .action-badge {
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 0.72rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }
        .action-ADD    { background: #E8F5E9; color: #2E7D32; }
        .action-EDIT   { background: #E3F2FD; color: #1565C0; }
        .action-DELETE { background: #FFEBEE; color: #C62828; }

        /* Module Badges */
        .module-badge {
            padding: 3px 9px;
            border-radius: 4px;
            font-size: 0.72rem;
            font-weight: 600;
            background: #F3E5F5;
            color: #7B1FA2;
        }

        /* Timestamp */
        .ts-date { font-weight: 600; color: #333; font-size: 0.875rem; }
        .ts-time { color: #999; font-size: 0.78rem; margin-top: 2px; }

        /* User Cell */
        .user-avatar {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            background: #D16A00;
            color: white;
            font-size: 0.75rem;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-right: 8px;
            flex-shrink: 0;
        }

        .user-cell { display: flex; align-items: center; }

        .user-info { display: flex; flex-direction: column; }
        .user-name { font-weight: 600; color: #333; font-size: 0.875rem; }
        .user-role { color: #999; font-size: 0.75rem; margin-top: 2px; }

        /* Description */
        .description-text { color: #444; font-size: 0.875rem; max-width: 380px; }

        /* Empty state */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #999;
        }
        .empty-state i  { font-size: 3rem; margin-bottom: 12px; display: block; opacity: 0.3; }
        .empty-state p  { font-size: 0.95rem; margin: 0; }

        /* Pagination */
        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 6px;
            padding: 20px;
            border-top: 1px solid #F5F5F5;
        }

        .page-btn {
            padding: 7px 13px;
            border: 1px solid #DDD;
            border-radius: 6px;
            background: white;
            color: #555;
            text-decoration: none;
            font-size: 0.85rem;
            transition: all 0.2s;
        }
        .page-btn:hover   { border-color: #D16A00; color: #D16A00; background: #FFF5EB; }
        .page-btn.active  { background: #D16A00; color: white; border-color: #D16A00; font-weight: 700; }
        .page-btn.disabled{ opacity: 0.4; pointer-events: none; }

        .results-info {
            font-size: 0.82rem;
            color: #999;
            padding: 0 24px 16px;
        }
    </style>
</head>
<body>
    <?php include '../sidebar/sidebar.php'; ?>

    <div class="backlog-wrapper">
        <!-- Header -->
        <div class="settings-header">
            <h1>
                <a href="settings.php" style="color: inherit; text-decoration: none; margin-right: 8px;">
                    <i class="fa-solid fa-arrow-left"></i>
                </a>
                Activity Backlog
            </h1>
            <p>Full audit trail of all system changes — visible to Owners only</p>
        </div>

        <!-- Summary Cards -->
        <div class="summary-grid">
            <div class="summary-card">
                <div class="summary-icon icon-all"><i class="fa-solid fa-clock-rotate-left"></i></div>
                <div class="summary-info">
                    <p>Total Events</p>
                    <h3><?php echo number_format($summary['total_all']); ?></h3>
                </div>
            </div>
            <div class="summary-card">
                <div class="summary-icon icon-add"><i class="fa-solid fa-plus"></i></div>
                <div class="summary-info">
                    <p>Items Added</p>
                    <h3><?php echo number_format($summary['total_add']); ?></h3>
                </div>
            </div>
            <div class="summary-card">
                <div class="summary-icon icon-edit"><i class="fa-solid fa-pen"></i></div>
                <div class="summary-info">
                    <p>Items Edited</p>
                    <h3><?php echo number_format($summary['total_edit']); ?></h3>
                </div>
            </div>
            <div class="summary-card">
                <div class="summary-icon icon-delete"><i class="fa-solid fa-trash"></i></div>
                <div class="summary-info">
                    <p>Items Deleted</p>
                    <h3><?php echo number_format($summary['total_delete']); ?></h3>
                </div>
            </div>
        </div>

        <!-- Filter Bar -->
        <form method="GET" action="backlog.php">
            <div class="filter-bar">
                <input type="text" name="search" placeholder="&#xf002;  Search user or description..." 
                       value="<?php echo htmlspecialchars($search); ?>" style="font-family: 'Inter', sans-serif;">
                
                <select name="module">
                    <option value="">All Modules</option>
                    <?php foreach(['Inventory','User','Category','UOM','Profile'] as $mod): ?>
                    <option value="<?php echo $mod; ?>" <?php echo ($filter_module == $mod) ? 'selected' : ''; ?>>
                        <?php echo $mod; ?>
                    </option>
                    <?php endforeach; ?>
                </select>

                <select name="action">
                    <option value="">All Actions</option>
                    <?php foreach(['ADD','EDIT','DELETE'] as $act): ?>
                    <option value="<?php echo $act; ?>" <?php echo ($filter_action == $act) ? 'selected' : ''; ?>>
                        <?php echo $act; ?>
                    </option>
                    <?php endforeach; ?>
                </select>

                <input type="date" name="date" value="<?php echo htmlspecialchars($filter_date); ?>">

                <button type="submit" class="btn-filter"><i class="fa-solid fa-filter"></i> Filter</button>
                <a href="backlog.php" class="btn-clear"><i class="fa-solid fa-xmark"></i> Clear</a>
            </div>
        </form>

        <!-- Log Table -->
        <div class="log-card">
            <?php if ($total_rows > 0): ?>
            <p class="results-info">
                Showing <?php echo number_format(($offset + 1)); ?>–<?php echo number_format(min($offset + $per_page, $total_rows)); ?> 
                of <?php echo number_format($total_rows); ?> events
            </p>
            <?php endif; ?>

            <table>
                <thead>
                    <tr>
                        <th>Timestamp</th>
                        <th>User</th>
                        <th>Action</th>
                        <th>Module</th>
                        <th>Description</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($logs_query) === 0): ?>
                    <tr>
                        <td colspan="5">
                            <div class="empty-state">
                                <i class="fa-solid fa-clock-rotate-left"></i>
                                <p>No activity logs found<?php echo ($where_sql ? ' for the selected filters' : ' yet'); ?>.</p>
                            </div>
                        </td>
                    </tr>
                    <?php else: ?>
                    <?php while($log = mysqli_fetch_assoc($logs_query)):
                        $dt      = new DateTime($log['created_at']);
                        $initials = strtoupper(substr($log['user_name'], 0, 1));
                        $words    = explode(' ', $log['user_name']);
                        if (count($words) > 1) $initials = strtoupper($words[0][0] . end($words)[0]);
                    ?>
                    <tr>
                        <td>
                            <div class="ts-date"><?php echo $dt->format('M d, Y'); ?></div>
                            <div class="ts-time"><?php echo $dt->format('h:i:s A'); ?></div>
                        </td>
                        <td>
                            <div class="user-cell">
                                <div class="user-avatar"><?php echo htmlspecialchars($initials); ?></div>
                                <div class="user-info">
                                    <div class="user-name"><?php echo htmlspecialchars($log['user_name']); ?></div>
                                    <div class="user-role"><?php echo htmlspecialchars($log['user_role'] ?? ''); ?></div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <span class="action-badge action-<?php echo $log['action']; ?>">
                                <?php echo $log['action']; ?>
                            </span>
                        </td>
                        <td>
                            <span class="module-badge"><?php echo htmlspecialchars($log['module']); ?></span>
                        </td>
                        <td>
                            <div class="description-text"><?php echo htmlspecialchars($log['description']); ?></div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                    <?php endif; ?>
                </tbody>
            </table>

            <!-- Pagination -->
            <?php if ($total_pages > 1):
                $query_params = $_GET;
                unset($query_params['page']);
                $base_url = 'backlog.php?' . http_build_query($query_params) . '&page=';
            ?>
            <div class="pagination">
                <a href="<?php echo $base_url . ($page - 1); ?>" 
                   class="page-btn <?php echo ($page <= 1) ? 'disabled' : ''; ?>">
                    <i class="fa-solid fa-chevron-left"></i>
                </a>

                <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                <a href="<?php echo $base_url . $i; ?>" 
                   class="page-btn <?php echo ($i == $page) ? 'active' : ''; ?>">
                    <?php echo $i; ?>
                </a>
                <?php endfor; ?>

                <a href="<?php echo $base_url . ($page + 1); ?>" 
                   class="page-btn <?php echo ($page >= $total_pages) ? 'disabled' : ''; ?>">
                    <i class="fa-solid fa-chevron-right"></i>
                </a>
            </div>
            <?php endif; ?>
        </div>

    </div><!-- /.backlog-wrapper -->
</body>
</html>