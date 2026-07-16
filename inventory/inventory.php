<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login/login.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chata Brews - Inventory Management</title>

    <link rel="stylesheet" href="../sidebar/sidebar.css">
    <link rel="stylesheet" href="inventory.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>

    <?php include '../sidebar/sidebar.php'; ?>

    <div class="inventory-wrapper">
        <div class="inventory-header" style="margin-bottom: 30px;">
            <h1 style="font-size: 2.2rem; color: #1A1A1A; margin: 0;">Inventory</h1>
        </div>

        <!-- Item Type Tabs: Cookies / Coffee Ingredients / Made to Order -->
        <div class="item-type-tabs" id="itemTypeTabs">
            <button class="item-type-btn active" data-item-type="cookie">
                <i class="fas fa-cookie-bite"></i> Cookies
            </button>
            <button class="item-type-btn" data-item-type="ingredient">
                <i class="fas fa-mortar-pestle"></i> Ingredients
            </button>
            <button class="item-type-btn" data-item-type="made_to_order">
                <i class="fas fa-coffee"></i> Made to Order
            </button>
        </div>

        <!-- Summary Cards -->
        <div class="summary-cards" id="summarySection">
            <div class="summary-card total-products">
                <div class="card-icon"><i class="fas fa-boxes"></i></div>
                <div class="card-text"><h3>Total Products</h3><h1 class="skeleton skeleton-text" style="width: 50px;">--</h1></div>
            </div>
            <div class="summary-card inventory-value">
                <div class="card-icon"><i class="fas fa-money-bill-wave"></i></div>
                <div class="card-text"><h3>Total Inventory Value</h3><h1 class="skeleton skeleton-text" style="width: 100px;">P --</h1></div>
            </div>
            <div class="summary-card low-stock">
                <div class="card-icon"><i class="fas fa-exclamation-triangle"></i></div>
                <div class="card-text"><h3>Low Stock Items</h3><h1 class="skeleton skeleton-text" style="width: 50px;">--</h1></div>
            </div>
        </div>

        <!-- Search & Filters -->
        <div class="inventory-controls">
            <div class="search-box">
                <i class="fas fa-search"></i>
                <input type="text" id="inventorySearch" placeholder="Search inventory...">
            </div>
            <div class="filter-buttons" id="filterSection">
                <button class="filter-btn active" data-filter="All Items">All Items</button>
                <button class="filter-btn" data-filter="Low Stock">Low Stock</button>
                <button class="filter-btn" data-filter="In Stock">In Stock</button>
                <button class="filter-btn" data-filter="Out of Stock">Out of Stock</button>
            </div>
        </div>

        <!-- Table -->
        <div class="table-container">
            <table class="inventory-table">
                <thead>
                    <tr id="inventoryTableHead">
                        <th style="width:32%;">Product</th>
                        <th style="width:12%;">Category</th>
                        <th style="width:9%;"  id="colStock">Stock Level</th>
                        <th style="width:7%;"  id="colUnit">Unit</th>
                        <th style="width:9%;"  id="colPrice">Price</th>
                        <th style="width:9%;">Status</th>
                        <th style="width:22%; text-align: center;" id="colActions">Actions</th>
                    </tr>
                </thead>
                <tbody id="inventoryTableBody">
                    <!-- Skeleton row -->
                    <tr class="skeleton-row">
                        <td><div class="skeleton skeleton-text" style="width:80%;"></div><div class="skeleton skeleton-text" style="width:60%;font-size:0.8rem;"></div></td>
                        <td><div class="skeleton skeleton-text" style="width:60px;"></div></td>
                        <td><div class="skeleton skeleton-text" style="width:30px;"></div></td>
                        <td><div class="skeleton skeleton-text" style="width:50px;"></div></td>
                        <td><div class="skeleton skeleton-text" style="width:70px;"></div></td>
                        <td><div class="skeleton skeleton-text" style="width:80px;height:30px;border-radius:6px;"></div></td>
                        <td><div class="skeleton skeleton-text" style="width:100px;height:30px;border-radius:6px;margin:0 auto;"></div></td>
                    </tr>
                </tbody>
            </table>

            <!-- Pagination (outside tbody but inside table-container) -->
            <div class="pagination-container">
                <div class="pagination-info" id="paginationInfo">Showing 0 to 0 of 0 entries</div>
                <div class="pagination-btns" id="paginationButtons"></div>
            </div>
        </div>
    </div><!-- /.inventory-wrapper -->

    <!-- ═══════════════════════════════════════════════
         RECIPE MODAL
    ═══════════════════════════════════════════════ -->
    <div id="recipeModal" class="recipe-modal-overlay" style="display:none;">
        <div class="recipe-modal">
            <div class="recipe-modal-header">
                <div>
                    <h2 id="recipeModalTitle">Recipe</h2>
                    <p id="recipeModalSubtitle" style="margin:4px 0 0;color:#888;font-size:0.9rem;"></p>
                </div>
                <div class="recipe-header-actions">
                    <button class="recipe-edit-toggle-btn" id="recipeEditToggleBtn" onclick="toggleRecipeEditMode()">
                        <i class="fas fa-pen"></i> Edit Recipe
                    </button>
                    <button class="recipe-close-btn" onclick="closeRecipeModal()">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>

            <div class="recipe-modal-body" id="recipeModalBody">
                <!-- Filled by JS -->
            </div>

            <div class="recipe-modal-footer">
                <button class="recipe-footer-btn" onclick="closeRecipeModal()">Close</button>
            </div>
        </div>
    </div>

    <!-- Toast -->
    <div id="stockToast" class="toast">
        <i id="toastIcon" class="fas fa-bell toast-icon"></i>
        <div class="toast-content">
            <h4 id="toastTitle">Stock Alert</h4>
            <p id="toastMessage">Default toast message.</p>
        </div>
    </div>

    <script src="inventory.js"></script>
</body>
</html>