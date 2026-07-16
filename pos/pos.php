<?php 
include '../db/db_connect.php'; 
// Fetch products from database
$query = "SELECT * FROM products";
$result = $conn->query($query);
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
    <title>Chata Brews - Point of Sale</title>
    <link rel="stylesheet" href="../sidebar/sidebar.css">
    <link rel="stylesheet" href="pos.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>

    <?php include '../sidebar/sidebar.php'; ?>

    <div class="pos-main-wrapper">
        <div class="pos-products-column">
            <div class="pos-header">
                <h1>Point of Sale</h1>
            </div>

            <div class="search-container">
                <i class="fas fa-search search-icon"></i>
                <input type="text" id="productSearch" placeholder="Search products..." onkeyup="filterProducts()">
            </div>

           <div class="category-filters">
                <button class="filter-btn active" onclick="filterCategory('All')">All</button>

                <?php
                // Fetch all categories from the database
                // Assuming you have your $conn database connection included already
                $filter_query = mysqli_query($conn, "SELECT * FROM categories ORDER BY category_name ASC");

                if (mysqli_num_rows($filter_query) > 0) {
                    while ($cat = mysqli_fetch_assoc($filter_query)) {
                        $cat_name = htmlspecialchars($cat['category_name']);
                        echo '<button class="filter-btn" onclick="filterCategory(\'' . $cat_name . '\')">' . $cat_name . '</button>';
                    }
                }
                ?>
            </div>
            <div class="products-grid" id="productsGrid">
                <?php if ($result->num_rows > 0): ?>
                    <?php while($row = $result->fetch_assoc()): ?>
                        <div class="product-card" 
                            onclick="addToOrder(this)" 
                            data-id="<?php echo $row['id']; ?>" 
                            data-name="<?php echo $row['name']; ?>" 
                            data-price="<?php echo $row['price']; ?>"
                            data-category="<?php echo $row['category']; ?>">
                            
                            <div class="product-image-container">
                                <?php 
                                    // Determine icon based on category
                                    $category = strtolower($row['category']);
                                    if ($category == 'horchata') {
                                        echo '<i class="fas fa-mug-hot fa-3x" style="color: #A36B3F;"></i>';
                                    } elseif ($category == 'nachos') {
                                        echo '<i class="fas fa-cheese fa-3x" style="color: #FFB347;"></i>'; // Best "chip" shape
                                    } elseif ($category == 'cookies') {
                                        echo '<i class="fas fa-cookie-bite fa-3x" style="color: #C08261;"></i>';
                                    } else {
                                        echo '<i class="fas fa-tag fa-3x" style="color: #ccc;"></i>';
                                    }
                                ?>
                            </div>

                            <div class="product-details">
                                <h3><?php echo $row['name']; ?></h3>
                                <p class="product-meta"><?php echo $row['category']; ?></p>
                                <p class="product-price">P<?php echo number_format($row['price'], 2); ?></p>
                                <p class="product-stock text-muted"><?php echo $row['stock']; ?> left</p>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php endif; ?>
            </div>
        </div>

        <div class="pos-order-column">
            <div class="pos-order-inner">
                <div class="pos-header">
                    <h1>Current Order</h1>
                </div>
                <div class="order-items-container" id="orderItemsContainer">
                    <div class="empty-cart-message">
                        <i class="far fa-credit-card fa-3x text-muted"></i>
                        <p class="text-muted">Cart is empty</p>
                        <p class="text-muted-sm">Add items to start a sale</p>
                    </div>
                </div>
                <div class="order-summary-container">
                    <div class="summary-line">
                        <span>Subtotal</span>
                        <span class="text-muted" id="orderSubtotal">P0.00</span>
                    </div>
                    <div class="summary-line total-line">
                        <span>Total</span>
                        <span id="orderTotal">P0.00</span>
                    </div>
                    <button class="complete-sale-btn" id="completeSaleBtn" disabled>Complete Sale</button>
                </div>
            </div>
        </div>
    </div>

<div id="saleToast" class="sale-toast">
    <div class="toast-content">
        <i class="fas fa-check-circle"></i>
        <span id="toastMessage">Sale completed! Total: P0.00</span>
    </div>
</div>


<div id="clearOrderModal" class="modal" style="display:none; position:fixed; z-index:2000; left:0; top:0; width:100%; height:100%; background:rgba(0,0,0,0.5);">
    <div class="modal-content" style="background:#fff; margin:15% auto; padding:30px; width:90%; max-width:380px; border-radius:12px; text-align:center; box-shadow: 0 10px 25px rgba(0,0,0,0.2);">
        <div style="font-size: 50px; color: #f39c12; margin-bottom: 15px;">
            <i class="fas fa-shopping-cart"></i>
        </div>
        <h2 style="margin-bottom: 10px; color: #1A1A1A;">Clear Cart?</h2>
        <p style="color: #666; margin-bottom: 25px;">This will remove all items currently in your order. Do you want to continue?</p>
        
        <div style="display: flex; gap: 10px; justify-content: center;">
            <button type="button" onclick="closeClearModal()" style="background: #eee; color: #333; border: none; padding: 12px 20px; border-radius: 8px; cursor: pointer; flex: 1; font-weight: 600;">Keep Items</button>
            <button type="button" onclick="executeClearCart()" style="background: #D16A00; color: white; border: none; padding: 12px 20px; border-radius: 8px; cursor: pointer; flex: 1; font-weight: 600;">Yes, Clear</button>
        </div>
    </div>
</div>

    <script src="pos.js"></script>
    <script>
        // Simple search filter
        function filterProducts() {
            let input = document.getElementById('productSearch').value.toLowerCase();
            let cards = document.getElementsByClassName('product-card');
            for (let card of cards) {
                let name = card.getAttribute('data-name').toLowerCase();
                card.style.display = name.includes(input) ? "" : "none";
            }
        }

        // Simple category filter
        function filterCategory(category) {
            let cards = document.getElementsByClassName('product-card');
            let buttons = document.getElementsByClassName('filter-btn');
            
            for (let btn of buttons) btn.classList.remove('active');
            event.target.classList.add('active');

            for (let card of cards) {
                let cat = card.getAttribute('data-category');
                card.style.display = (category === 'All' || cat === category) ? "" : "none";
            }
        }

        // Function to show the clear modal
function confirmClearCart() {
    // Only show modal if there are actually items in the cart
    const orderItems = document.querySelectorAll('.order-item');
    if (orderItems.length > 0) {
        document.getElementById('clearOrderModal').style.display = "block";
    }
}

// Function to close the modal
function closeClearModal() {
    document.getElementById('clearOrderModal').style.display = "none";
}

// Function that actually clears the cart (Calls your existing pos.js logic)
function executeClearCart() {
    // 1. Reset the UI
    document.getElementById('orderItemsContainer').innerHTML = `
        <div class="empty-cart-message">
            <i class="far fa-credit-card fa-3x text-muted"></i>
            <p class="text-muted">Cart is empty</p>
            <p class="text-muted-sm">Add items to start a sale</p>
        </div>`;
    
    // 2. Reset totals
    document.getElementById('orderSubtotal').innerText = "P0.00";
    document.getElementById('orderTotal').innerText = "P0.00";
    document.getElementById('completeSaleBtn').disabled = true;

    // 3. Clear the global order array (assuming it's named 'order' in your pos.js)
    if (typeof order !== 'undefined') {
        order = []; 
    }

    closeClearModal();
}
    </script>
</body>
</html>