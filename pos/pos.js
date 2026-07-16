/**
 * POS Logic for Chata Brews
 * Handles: Cart data, calculations, icons, stock syncing, and subtle toast notifications.
 */

// 1. Data structure to hold the cart state
let currentOrder = {};

// 2. Cache DOM elements for performance
const orderItemsContainer = document.getElementById('orderItemsContainer');
const orderTotalDisplay = document.getElementById('orderTotal');
const completeSaleBtn = document.getElementById('completeSaleBtn');
const saleToast = document.getElementById('saleToast');
const toastMessage = document.getElementById('toastMessage');

// --- HELPER: Get Icon based on Name ---
function getIcon(productName) {
    const name = productName.toLowerCase();
    if (name.includes('horchata')) return '<i class="fas fa-mug-hot"></i>';
    if (name.includes('nachos')) return '<i class="fas fa-cheese"></i>';
    if (name.includes('cookie')) return '<i class="fas fa-cookie-bite"></i>';
    return '<i class="fas fa-tag"></i>';
}

// --- FUNCTION: Add to Order ---
function addToOrder(productCardElement) {
    // Handle both raw elements and reconstructed objects
    const data = productCardElement.dataset ? productCardElement.dataset : productCardElement;
    
    const productId = data.id;
    const productName = data.name;
    const productPrice = parseFloat(data.price);

    // Check if adding this exceeds available stock on screen
    const productCard = document.querySelector(`.product-card[data-id="${productId}"]`);
    const stockText = productCard ? productCard.querySelector('.product-stock') : null;
    const currentStockOnScreen = stockText ? parseInt(stockText.innerText) : 999;

    if (currentOrder[productId]) {
        if (currentOrder[productId].quantity < currentStockOnScreen) {
            currentOrder[productId].quantity += 1;
        } else {
            alert("Cannot add more. Out of stock!");
            return;
        }
    } else {
        if (currentStockOnScreen > 0) {
            currentOrder[productId] = {
                id: productId,
                name: productName,
                price: productPrice,
                quantity: 1
            };
        } else {
            alert("Item is out of stock!");
            return;
        }
    }
    updateOrderDisplay();
}

// --- FUNCTION: Remove or Decrease Item Quantity ---
function removeFromOrder(productId) {
    if (currentOrder[productId]) {
        if (currentOrder[productId].quantity > 1) {
            currentOrder[productId].quantity -= 1;
        } else {
            delete currentOrder[productId];
        }
    }
    updateOrderDisplay();
}

// Function to Trigger the Modal
function clearCart() {
    // Only show modal if there are items in the order
    if(Object.keys(currentOrder).length > 0) {
        document.getElementById('clearOrderModal').style.display = "block";
    }
}

// Function to handle the actual deletion (Call this from the Modal button)
function executeClearCart() {
    currentOrder = {}; // Reset the object
    updateOrderDisplay(); // Refresh the UI
    closeClearModal(); // Hide modal
}

function closeClearModal() {
    document.getElementById('clearOrderModal').style.display = "none";
}

// --- FUNCTION: Update the Order Display (UI) ---
function updateOrderDisplay() {
    orderItemsContainer.innerHTML = '';
    const orderItems = Object.values(currentOrder);
    let total = 0;

    if (orderItems.length === 0) {
        orderItemsContainer.innerHTML = `
            <div class="empty-cart-message" style="display:flex; flex-direction:column; align-items:center; justify-content:center; height:100%; text-align:center; color:#888; padding:40px 0;">
                <i class="far fa-credit-card fa-3x" style="margin-bottom:15px; opacity:0.5;"></i>
                <p style="margin:0; font-weight:bold;">Cart is empty</p>
                <p style="margin:5px 0 0 0; font-size:0.9rem;">Add items to start a sale</p>
            </div>
        `;
        orderTotalDisplay.innerText = 'P0.00';
        completeSaleBtn.disabled = true;
        return;
    }

    completeSaleBtn.disabled = false;

    // Add Clear All link
    const clearLink = document.createElement('div');
    clearLink.innerHTML = `<a href="#" onclick="clearCart()" style="color:#dc3545; text-decoration:none; font-size:0.8rem; float:right; margin-bottom:10px;"><i class="fas fa-trash"></i> Clear All</a><div style="clear:both;"></div>`;
    orderItemsContainer.appendChild(clearLink);

    orderItems.forEach(item => {
        const itemTotal = item.price * item.quantity;
        total += itemTotal;
        const itemIcon = getIcon(item.name);

        const itemDiv = document.createElement('div');
        itemDiv.className = 'order-item';
        itemDiv.style.cssText = "display:flex; align-items:center; padding:15px 0; border-bottom:1px solid #f0f0f0;";
        itemDiv.innerHTML = `
            <div class="order-item-icon" style="width:40px; height:40px; background:#FFF5EB; border-radius:10px; display:flex; justify-content:center; align-items:center; margin-right:15px; color:#D16A00; font-size:1.1rem;">
                ${itemIcon}
            </div>
            <div class="order-item-main" style="flex-grow:1;">
                <h4 style="margin:0; font-size:0.95rem; color:#333; font-weight:600;">${item.name}</h4>
                <div class="order-item-qty" style="display:flex; align-items:center; gap:10px; margin-top:5px; color:#888; font-size:0.85rem;">
                    <button class="qty-btn" style="border:none; background:none; color:#D16A00; cursor:pointer; padding:0; font-size:1.1rem;" onclick="removeFromOrder('${item.id}')">
                        <i class="fas fa-minus-circle"></i>
                    </button>
                    <span style="font-weight:bold; color:#555;">${item.quantity}</span>
                    <button class="qty-btn" style="border:none; background:none; color:#D16A00; cursor:pointer; padding:0; font-size:1.1rem;" onclick='addToOrder(${JSON.stringify(item)})'>
                        <i class="fas fa-plus-circle"></i>
                    </button>
                </div>
            </div>
            <div class="order-item-price" style="font-weight:700; color:#1A1A1A;">P${itemTotal.toFixed(2)}</div>
        `;
        orderItemsContainer.appendChild(itemDiv);
    });

    orderTotalDisplay.innerText = `P${total.toFixed(2)}`;
}

// --- FUNCTION: Submit Order & Update Visual Stock ---
async function submitOrder() {
    const orderItems = Object.values(currentOrder);
    if (orderItems.length === 0) return;

    const totalStr = orderTotalDisplay.innerText.replace('P', '');
    const payload = { cart: currentOrder, total: parseFloat(totalStr) };

    completeSaleBtn.disabled = true;
    completeSaleBtn.innerText = "Processing...";

    try {
        const response = await fetch('complete_sale.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });

        const result = await response.json();

        if (result.status === "success") {
            // 1. UPDATE VISUAL STOCK: Instantly sync screen with database deduction
            orderItems.forEach(item => {
                const productCard = document.querySelector(`.product-card[data-id="${item.id}"]`);
                if (productCard) {
                    const stockText = productCard.querySelector('.product-stock');
                    let currentStock = parseInt(stockText.innerText);
                    stockText.innerText = `${currentStock - item.quantity} left`;
                    
                    // Optional: Add visual feedback for low stock
                    if ((currentStock - item.quantity) <= 5) {
                        stockText.style.color = "#dc3545";
                        stockText.style.fontWeight = "bold";
                    }
                }
            });

            // 2. SHOW SUBTLE TOAST (Matches Figma)
            showToast(result.total);

            // 3. RESET FRONTEND CART
            currentOrder = {};
            updateOrderDisplay();
        } else {
            alert("Error: " + result.message);
        }
    } catch (error) {
        console.error("Network error:", error);
    } finally {
        completeSaleBtn.disabled = false;
        completeSaleBtn.innerText = "Complete Sale";
    }
}

// --- FUNCTION: Show Subtle Notification Toast ---
function showToast(total) {
    toastMessage.innerText = `Sale completed! Total: P${parseFloat(total).toFixed(2)}`;
    saleToast.classList.add('show');
    
    // Auto-hide after 3 seconds
    setTimeout(() => {
        saleToast.classList.remove('show');
    }, 3000);
}

// Event Listener
completeSaleBtn.addEventListener('click', submitOrder);

// Initial Run
updateOrderDisplay();