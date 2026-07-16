<?php
session_start();

// Check if the user is NOT logged in
if (!isset($_SESSION['user_id'])) {
    // Redirect to the login page
    header("Location: ../login/login.php");
    exit();
}
?>
<?php
include '../db/db_connect.php';

// Fetch dynamic Categories
$cat_list_query = "SELECT category_name FROM categories ORDER BY category_name ASC";
$cat_list_result = $conn->query($cat_list_query);

// Fetch dynamic UOMs
$uom_list_query = "SELECT uom_name FROM uoms ORDER BY uom_name ASC";
$uom_list_result = $conn->query($uom_list_query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chata Brews - Products List</title>
    
    <link rel="stylesheet" href="products.css">
    <link rel="stylesheet" href="../sidebar/sidebar.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>

    <?php include '../sidebar/sidebar.php'; ?>

    <div class="products-wrapper">
<div class="products-header">
    <div class="header-text">
        <h1>Products</h1>
        <p>Manage your product catalog</p>
    </div>

    <div class="search-container" style="flex-grow: 1; margin: 0 40px; position: relative;">
        <i class="fas fa-search" style="position: absolute; left: 15px; top: 12px; color: #aaa;"></i>
        <input type="text" id="productSearch" placeholder="Search products..." 
               style="width: 100%; max-width: 400px; padding: 10px 10px 10px 40px; border-radius: 8px; border: 1px solid #ddd; font-size: 0.95rem;">
    </div>

    <button class="add-product-btn" id="openAddModalBtn">
        <i class="fas fa-plus"></i> Add Product
    </button>
</div>

<div class="pagination-container" style="display: flex; justify-content: space-between; align-items: center; margin-top: 20px; padding: 10px 20px; background: #fff; border-radius: 0 0 12px 12px; border-top: 1px solid #eee;">
    <p style="color: #666; font-size: 0.9rem;">
        Showing <span id="showingCount">0</span> products
    </p>
    <div class="pagination-buttons" id="paginationBtns" style="display: flex; gap: 8px;">
        </div>
</div>

        <div class="table-container">
            <table class="products-table">
                <thead>
                    <tr>
                        <th style="width:30%;">Product Name</th>
                        <th style="width:13%;">Category</th>
                        <th style="width:9%;">Item Type</th>
                        <th style="width:9%;">Price</th>
                        <th style="width:9%;">Stock</th>
                        <th style="width:9%;">UOM</th>
                        <th style="width:9%;">Quality</th>
                        <th style="width:12%; text-align: center;">Actions</th>
                    </tr>
                </thead>
                <tbody id="productsTableBody">
                    <?php
                        include '../db/db_connect.php'; // Include database connection

                        $query = "SELECT * FROM products ORDER BY name ASC";
                        $result = $conn->query($query);

                        if ($result->num_rows > 0):
                            while ($row = $result->fetch_assoc()):
                                // Re-render logic to apply visual styles seen in Figma design
                                $cat_class = ($row['category'] == 'Nachos') ? 'nachos' : '';
                                $qual_class = ($row['quality'] == 'Good') ? 'good' : '';
                                $stock_class = ($row['stock'] <= 5) ? 'low' : '';
                                // Manual formatting of description text from Figma
                                $desc = ($row['name'] == 'Strawberry Horchata') ? 'Horchata with fresh strawberry flavor' : $row['description'];
                    ?>
                        <tr>
                            <td>
                                <h4 style="margin: 0; font-size: 1rem; color: #1A1A1A;"><?php echo $row['name']; ?></h4>
                                <p style="margin: 3px 0 0 0; font-size: 0.8rem; color: #666; font-style: italic;"><?php echo $desc; ?></p>
                            </td>
                            <td><span class="category-badge <?php echo $cat_class; ?>"><?php echo $row['category']; ?></span></td>
                            <td>
                                <?php $item_type = $row['item_type'] ?? 'cookie'; ?>
                                <span class="item-type-badge <?php echo $item_type; ?>">
                                    <?php echo $item_type === 'ingredient' ? 'Ingredient' : 'Cookie'; ?>
                                </span>
                            </td>
                            <td style="font-weight: bold;">P<?php echo number_format($row['price'], 2); ?></td>
                            <td><span class="stock-text <?php echo $stock_class; ?>"><?php echo $row['stock']; ?></span></td>
                            <td style="color: #666;"><?php echo $row['uom']; ?></td>
                            <td><span class="quality-badge <?php echo $qual_class; ?>"><?php echo $row['quality']; ?></span></td>
                            <td style="text-align: center;">
                                <div class="action-icons"> 
                                    <i class="fas fa-edit edit-btn" 
                                    data-id="<?php echo $row['id']; ?>"
                                    data-name="<?php echo htmlspecialchars($row['name']); ?>"
                                    data-desc="<?php echo htmlspecialchars($row['description']); ?>"
                                    data-category="<?php echo $row['category']; ?>"
                                    data-price="<?php echo $row['price']; ?>"
                                    data-stock="<?php echo $row['stock']; ?>"
                                    data-uom="<?php echo $row['uom']; ?>"
                                    data-quality="<?php echo $row['quality']; ?>"
                                    data-item_type="<?php echo $item_type; ?>"
                                    data-serving_unit="<?php echo htmlspecialchars($row['serving_unit'] ?? ''); ?>">
                                    </i>
                                   <i class="fas fa-trash delete-btn" data-id="<?php echo $row['id']; ?>" data-name="<?php echo htmlspecialchars($row['name']); ?>"></i>
                                </div>
                            </td>
                        </tr>
                    <?php
                            endwhile;
                        else:
                    ?>
                        <tr><td colspan="8" style="text-align: center; padding: 50px; color: #666;">No products found in the database. Use the "Add Product" button to begin.</td></tr>
                    <?php
                        endif;
                        $conn->close();
                    ?>
                </tbody>
            </table>
        </div>
    </div>
<div id="addProductModal" class="modal">
    <div class="modal-content">
        <span class="close-modal" id="closeAddModalBtn">&times;</span>
        <h2 style="margin-top: 0; margin-bottom: 20px; font-weight: bold; color: #1A1A1A; border-bottom: 1px solid #ddd; padding-bottom: 10px;">Add New Product</h2>
        
        <form id="addProductForm">
            <div class="form-group">
                <label for="product_name">Product Name *</label>
                <input type="text" id="product_name" name="product_name" placeholder="Enter product name (e.g., Loaded Nachos)" required>
            </div>

            <div class="form-group">
                <label for="description">Short Description</label>
                <textarea id="description" name="description" placeholder="A short blurb for the table (e.g., Crispy nachos with cheese)"></textarea>
            </div>

            <div class="form-row" style="display: flex; gap: 15px;">
                <div class="form-group" style="flex: 1;">
                    <label for="category">Category *</label>
                    <select id="category" name="category" required>
                        <option value="" disabled selected>Select category...</option>
                        <?php if ($cat_list_result && $cat_list_result->num_rows > 0): ?>
                            <?php while($c = $cat_list_result->fetch_assoc()): ?>
                                <option value="<?= htmlspecialchars($c['category_name']) ?>"><?= htmlspecialchars($c['category_name']) ?></option>
                            <?php endwhile; ?>
                        <?php endif; ?>
                    </select>
                </div>
                <div class="form-group" style="flex: 1;">
                    <label for="uom">UOM</label>
                    <select id="uom" name="uom">
                        <option value="" disabled selected>Select UOM...</option>
                        <?php if ($uom_list_result && $uom_list_result->num_rows > 0): ?>
                            <?php while($u = $uom_list_result->fetch_assoc()): ?>
                                <option value="<?= htmlspecialchars($u['uom_name']) ?>"><?= htmlspecialchars($u['uom_name']) ?></option>
                            <?php endwhile; ?>
                        <?php endif; ?>
                    </select>
                </div>
            </div>

            <div class="form-row" style="display: flex; gap: 15px;">
                <div class="form-group" style="flex: 1;">
                    <label for="item_type">Item Type *</label>
                    <select id="item_type" name="item_type" required>
                        <option value="cookie" selected>Cookie (finished good)</option>
                        <option value="ingredient">Ingredient (used in coffees)</option>
                    </select>
                </div>
                <div class="form-group" id="servingUnitGroup" style="flex: 1; display: none;">
                    <label for="serving_unit">Serving Unit</label>
                    <select id="serving_unit" name="serving_unit">
                        <option value="g">g (grams)</option>
                        <option value="kg">kg (kilograms)</option>
                        <option value="ml">ml (milliliters)</option>
                        <option value="L">L (liters)</option>
                        <option value="pcs">pcs (pieces)</option>
                    </select>
                </div>
            </div>

            <div class="form-row" style="display: flex; gap: 15px;">
                <div class="form-group" style="flex: 1;">
                    <label for="price">Price (P) *</label>
                    <input type="number" step="0.01" id="price" name="price" placeholder="95.00" required>
                </div>
                <div class="form-group" style="flex: 1;">
                    <label for="stock">Initial Stock *</label>
                    <input type="number" id="stock" name="stock" placeholder="30" required>
                </div>
            </div>

            <div class="form-group">
                <label for="quality">Initial Quality</label>
                <select id="quality" name="quality">
                    <option value="Good" selected>Good</option>
                    <option value="Excellent">Excellent</option>
                </select>
            </div>

            <button type="submit" class="submit-btn" id="submitFormBtn" style="width: 100%; padding: 12px; background: #D16A00; color: white; border: none; border-radius: 5px; cursor: pointer; font-weight: bold; margin-top: 10px;">Add Product</button>
        </form>
    </div>
</div>

<div id="productToast" class="product-toast">
    <div class="toast-content">
        <i id="toastIcon" class="fas fa-check-circle"></i>
        <span id="toastMessage">Product added successfully!</span>
    </div>
</div>

<div id="deleteConfirmModal" class="modal">
    <div class="modal-content" style="max-width: 400px; text-align: center;">
        <div style="font-size: 50px; color: #dc3545; margin-bottom: 15px;">
            <i class="fas fa-exclamation-triangle"></i>
        </div>
        <h2 style="margin-bottom: 10px;">Are you sure?</h2>
        <p style="color: #666; margin-bottom: 25px;">You are about to delete <strong id="deleteProductName">this product</strong>. This action cannot be undone.</p>
        
        <div style="display: flex; gap: 10px; justify-content: center;">
            <button type="button" class="cancel-btn" id="closeDeleteModalBtn" style="background: #eee; color: #333; border: none; padding: 10px 20px; border-radius: 6px; cursor: pointer;">Cancel</button>
            <button type="button" id="confirmDeleteBtn" style="background: #dc3545; color: white; border: none; padding: 10px 20px; border-radius: 6px; cursor: pointer;">Delete Product</button>
        </div>
    </div>
</div>
<script src="products.js"></script>

</body>
</html>