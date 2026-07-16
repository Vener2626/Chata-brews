<?php
// Get the current filename to check which page is active
$current_page = basename($_SERVER['PHP_SELF']);
?>
<link rel="stylesheet" href="sidebar.css">

<div class="sidebar"> 

    <div class="sidebar-header">
        <div class="logo-container">
            <i class="fas fa-coffee"></i>
        </div>
        <h1>Chata Brews</h1>
        <p>By <?= isset($_SESSION['full_name']) ? htmlspecialchars($_SESSION['full_name']) : 'Guest'; ?></p>
    </div>

    <div class="sidebar-menu">
        <a href="../dashboard/dashboard.php" class="menu-item <?= ($current_page == 'dashboard.php') ? 'active' : '' ?>">
            <i class="fas fa-th-large"></i><span>Dashboard</span>
        </a>
        <a href="../pos/pos.php" class="menu-item <?= ($current_page == 'pos.php') ? 'active' : '' ?>">
            <i class="fas fa-cash-register"></i><span>POS</span>
        </a>
        <a href="../product/products.php" class="menu-item <?= ($current_page == 'products.php') ? 'active' : '' ?>">
            <i class="fas fa-boxes"></i><span>Products</span>
        </a>
        <a href="../inventory/inventory.php" class="menu-item <?= ($current_page == 'inventory.php') ? 'active' : '' ?>">
            <i class="fas fa-box"></i><span>Inventory</span>
        </a>
        <a href="../report/reports.php" class="menu-item <?= ($current_page == 'reports.php') ? 'active' : '' ?>">
            <i class="fas fa-file-alt"></i><span>Reports</span>
        </a>
        <a href="../setting/settings.php" class="menu-item <?= ($current_page == 'settings.php') ? 'active' : '' ?>">
            <i class="fas fa-cog"></i><span>Settings</span>
        </a>
    </div>

    <div class="logout-container">
        <a href="javascript:void(0);" class="menu-item" onclick="toggleLogoutModal()">
            <i class="fas fa-sign-out-alt"></i><span>Logout</span>
        </a>
    </div>
</div> <div id="logoutModal" class="modal-overlay" style="display:none;">
    <div class="modal-content">
        <h3>Confirm Logout</h3>
        <p>Are you sure you want to leave Chata Brews?</p>
        <div class="modal-actions">
            <button onclick="toggleLogoutModal()" class="btn-cancel">Cancel</button>
            <a href="../sidebar/logout_action.php" class="btn-confirm">Logout</a>
        </div>
    </div>
</div>

<script>
function toggleLogoutModal() {
    const modal = document.getElementById('logoutModal');
    modal.style.display = (modal.style.display === 'none') ? 'flex' : 'none';
}
</script>