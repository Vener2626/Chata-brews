/**
 * inventory.js — Chata Brews
 * Supports 3 tabs: Cookies | Coffee Ingredients | Made to Order
 * Made-to-Order tab shows a "View Recipe" button per row.
 * Recipe modal fetches & displays ingredient list (read-only).
 */

// ── DOM refs ──────────────────────────────────────────────────────────────────
const searchInput   = document.getElementById('inventorySearch');
const filterSection = document.getElementById('filterSection');
const itemTypeTabs  = document.getElementById('itemTypeTabs');
const tableBody     = document.getElementById('inventoryTableBody');
const summarySection= document.getElementById('summarySection');
const toast         = document.getElementById('stockToast');

// ── State ─────────────────────────────────────────────────────────────────────
let currentSearch   = '';
let currentFilter   = 'All Items';
let currentItemType = 'cookie'; // 'cookie' | 'ingredient' | 'made_to_order'
let currentPage     = 1;

// ═══════════════════════════════════════════════════════════════════════════════
// SECTION 0 — TAB SWITCHING
// ═══════════════════════════════════════════════════════════════════════════════
itemTypeTabs.addEventListener('click', (e) => {
    const btn = e.target.closest('.item-type-btn');
    if (!btn) return;

    itemTypeTabs.querySelectorAll('.item-type-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    currentItemType = btn.dataset.itemType;

    // Reset search / filter / page
    currentSearch = '';
    currentFilter = 'All Items';
    currentPage   = 1;
    searchInput.value = '';
    filterSection.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
    filterSection.querySelector('[data-filter="All Items"]').classList.add('active');

    updateTableHeader();
    loadInventoryData(1);
});

function updateTableHeader() {
    const head        = document.getElementById('inventoryTableHead');
    const colStock    = document.getElementById('colStock');
    const colUnit     = document.getElementById('colUnit');
    const colPrice    = document.getElementById('colPrice');
    const colActions  = document.getElementById('colActions');
    if (!head) return;

    if (currentItemType === 'made_to_order') {
        colStock.textContent  = 'Stock';
        colUnit.textContent   = 'Unit';
        colPrice.textContent  = 'Price';
        colActions.textContent= 'Actions';
    } else if (currentItemType === 'ingredient') {
        colStock.textContent  = 'Quantity';
        colUnit.textContent   = 'Unit';
        colPrice.textContent  = 'Price';
        colActions.textContent= 'Actions';
    } else {
        colStock.textContent  = 'Stock Level';
        colUnit.textContent   = 'Unit';
        colPrice.textContent  = 'Price';
        colActions.textContent= 'Actions';
    }
}

// ═══════════════════════════════════════════════════════════════════════════════
// SECTION 1 — SEARCH & FILTER
// ═══════════════════════════════════════════════════════════════════════════════
let searchTimer;
searchInput.addEventListener('input', (e) => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => {
        currentSearch = e.target.value;
        loadInventoryData(1);
    }, 300);
});

filterSection.addEventListener('click', (e) => {
    if (e.target.classList.contains('filter-btn')) {
        filterSection.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
        e.target.classList.add('active');
        currentFilter = e.target.dataset.filter;
        loadInventoryData(1);
    }
});

// ═══════════════════════════════════════════════════════════════════════════════
// SECTION 2 — DATA LOADING
// ═══════════════════════════════════════════════════════════════════════════════
async function loadInventoryData(page = 1) {
    currentPage = page;

    const apiUrl = `get_inventory_data.php`
        + `?search=${encodeURIComponent(currentSearch)}`
        + `&filter=${encodeURIComponent(currentFilter)}`
        + `&item_type=${encodeURIComponent(currentItemType)}`
        + `&page=${currentPage}`;

    try {
        const response = await fetch(apiUrl);
        const data     = await response.json();

        if (data.error) {
            throw new Error(data.error);
        }

        // Update summary cards
        const totalProductsEl = summarySection.querySelector('.total-products  .card-text h1');
        const inventoryValueEl= summarySection.querySelector('.inventory-value .card-text h1');
        const lowStockEl      = summarySection.querySelector('.low-stock       .card-text h1');

        totalProductsEl.innerText  = data.summary.total_items;
        inventoryValueEl.innerText = 'P ' + data.summary.total_value.toLocaleString('en-US', { minimumFractionDigits: 2 });
        lowStockEl.innerText        = data.summary.low_stock_items;

        [totalProductsEl, inventoryValueEl, lowStockEl].forEach(el => {
            el.classList.remove('skeleton', 'skeleton-text');
            el.style.width = '';
        });

        // Render rows
        tableBody.innerHTML = '';
        if (!data.products || data.products.length === 0) {
            const colSpan = currentItemType === 'made_to_order' ? 6 : 7;
            tableBody.innerHTML = `<tr><td colspan="${colSpan}" style="text-align:center;padding:50px;color:#888;">No products found matching your criteria.</td></tr>`;
            renderPagination(data.pagination);
            return;
        }

        data.products.forEach(p => {
            tableBody.innerHTML += currentItemType === 'made_to_order'
                ? renderMadeToOrderRow(p)
                : renderStandardRow(p);
        });

        renderPagination(data.pagination);

    } catch (error) {
        console.error('Inventory Load Error:', error);
        tableBody.innerHTML = '<tr><td colspan="7" style="text-align:center;padding:50px;color:#DC3545;">Failed to load data. Check console for details.</td></tr>';
    }
}

// ═══════════════════════════════════════════════════════════════════════════════
// SECTION 3 — ROW RENDERING
// ═══════════════════════════════════════════════════════════════════════════════

/** Cookies & Ingredients — full row with stock adjust buttons */
function renderStandardRow(p) {
    const statusClass = p.status.toLowerCase().replace(/ /g, '-');
    const isIngredient = p.item_type === 'ingredient';
    const unitLabel    = isIngredient ? (p.serving_unit || p.uom || '') : (p.uom || 'pcs');

    let stockHtml = `${p.stock}`;
    if (p.status === 'Low Stock') {
        stockHtml = `<i class="fas fa-exclamation-triangle low-stock-icon"></i> ${p.stock}`;
    } else if (p.stock === 0) {
        stockHtml = `<span style="color:#666;font-style:italic;">Out</span>`;
    }

    const decButtons = isIngredient ? [['-50',-50],['-10',-10]] : [['-5',-5],['-1',-1]];
    const incButtons = isIngredient ? [['+10', 10],['+50', 50]] : [['+1', 1],['+10',10]];
    const actionButtons = [...decButtons, ...incButtons].map(([label, val]) => {
        const cls = val < 0 ? 'decrease' : 'increase';
        return `<button class="action-btn ${cls}" onclick="adjustStock(${p.id},${val})">${label}</button>`;
    }).join('');

    return `
        <tr id="product-row-${p.id}">
            <td>
                <div class="product-cell">
                    <h4>${p.name}</h4>
                    <p>${p.description || ''}</p>
                </div>
            </td>
            <td><span class="category-badge">${p.category || '—'}</span></td>
            <td class="stock-level-cell">
                <div class="stock-wrapper">${stockHtml}</div>
            </td>
            <td style="color:#666;">${unitLabel}</td>
            <td style="font-weight:bold;">P${parseFloat(p.price).toFixed(2)}</td>
            <td><span class="status-badge ${statusClass}">${p.status}</span></td>
            <td>
                <div class="stock-actions">${actionButtons}</div>
            </td>
        </tr>`;
}

/** Made-to-Order — slimmer row: no unit/price col, has Recipe + adjust buttons */
function renderMadeToOrderRow(p) {
    const statusClass = p.status.toLowerCase().replace(/ /g, '-');

    let stockHtml = `${p.stock}`;
    if (p.status === 'Low Stock') {
        stockHtml = `<i class="fas fa-exclamation-triangle low-stock-icon"></i> ${p.stock}`;
    } else if (p.stock === 0) {
        stockHtml = `<span style="color:#666;font-style:italic;">Out</span>`;
    }

    return `
        <tr id="product-row-${p.id}">
            <td>
                <div class="product-cell">
                    <h4>${p.name}</h4>
                    <p>${p.description || ''}</p>
                </div>
            </td>
            <td><span class="category-badge">${p.category || '—'}</span></td>
            <td class="stock-level-cell">
                <div class="stock-wrapper">${stockHtml}</div>
            </td>
            <td style="color:#666;">${p.uom || 'cup'}</td>
            <td style="font-weight:bold;">P${parseFloat(p.price).toFixed(2)}</td>
            <td><span class="status-badge ${statusClass}">${p.status}</span></td>
            <td>
                <div class="mto-actions">
                    <button class="recipe-view-btn" onclick="openRecipeModal(${p.id}, '${escapeAttr(p.name)}')">
                        <i class="fas fa-list-ul"></i> Recipe
                    </button>
                    <div class="stock-actions" style="margin-top:6px;">
                        <button class="action-btn decrease" onclick="adjustStock(${p.id},-1)">-1</button>
                        <button class="action-btn increase" onclick="adjustStock(${p.id},+1)">+1</button>
                    </div>
                </div>
            </td>
        </tr>`;
}

function escapeAttr(str) {
    return String(str).replace(/'/g, "\\'").replace(/"/g, '&quot;');
}

// ═══════════════════════════════════════════════════════════════════════════════
// SECTION 4 — RECIPE MODAL (view mode + edit mode)
// ═══════════════════════════════════════════════════════════════════════════════
let currentRecipeCoffeeId   = null;
let currentRecipeCoffeeName = '';
let recipeEditMode          = false;
let ingredientOptionsCache  = null; // cached ingredient list for the "Add ingredient" dropdown

async function openRecipeModal(coffeeId, coffeeName) {
    const modal    = document.getElementById('recipeModal');
    const title    = document.getElementById('recipeModalTitle');
    const subtitle = document.getElementById('recipeModalSubtitle');

    currentRecipeCoffeeId   = coffeeId;
    currentRecipeCoffeeName = coffeeName;
    recipeEditMode          = false;
    setEditToggleVisual(false);

    title.textContent    = coffeeName;
    subtitle.textContent = 'Ingredients consumed per order';
    modal.style.display  = 'flex';
    document.body.style.overflow = 'hidden';

    await loadAndRenderRecipe();
}

function closeRecipeModal() {
    document.getElementById('recipeModal').style.display = 'none';
    document.body.style.overflow = '';
    recipeEditMode = false;
    setEditToggleVisual(false);
}

/** Flip the "Edit Recipe" / "Done" toggle button's look */
function setEditToggleVisual(isEditing) {
    const editBtn = document.getElementById('recipeEditToggleBtn');
    if (!editBtn) return;
    if (isEditing) {
        editBtn.innerHTML = '<i class="fas fa-check"></i> Done';
        editBtn.classList.add('editing');
    } else {
        editBtn.innerHTML = '<i class="fas fa-pen"></i> Edit Recipe';
        editBtn.classList.remove('editing');
    }
}

/** Switch the modal between view mode and edit mode */
async function toggleRecipeEditMode() {
    recipeEditMode = !recipeEditMode;
    setEditToggleVisual(recipeEditMode);

    if (recipeEditMode && !ingredientOptionsCache) {
        await loadIngredientOptions();
    }

    await loadAndRenderRecipe();
}

/** Fetch the ingredient dropdown list (id, name, serving_unit, stock) — cached */
async function loadIngredientOptions() {
    try {
        const res  = await fetch(`recipe_api.php?action=options`);
        const data = await res.json();
        ingredientOptionsCache = data.ingredients || [];
    } catch (err) {
        console.error('Failed to load ingredient options:', err);
        ingredientOptionsCache = [];
    }
}

/** Fetch the current recipe and render it according to recipeEditMode */
async function loadAndRenderRecipe() {
    const body = document.getElementById('recipeModalBody');
    body.innerHTML = '<div class="recipe-loading"><i class="fas fa-spinner fa-spin"></i> Loading recipe…</div>';

    try {
        const res  = await fetch(`recipe_api.php?action=get&coffee_id=${currentRecipeCoffeeId}`);
        const data = await res.json();
        const recipe = data.recipe || [];

        if (recipeEditMode) {
            renderRecipeEditMode(recipe);
        } else {
            renderRecipeViewMode(recipe);
        }
    } catch (err) {
        console.error('Recipe load error:', err);
        body.innerHTML = `<div class="recipe-empty" style="color:#DC3545;"><i class="fas fa-exclamation-circle"></i> Failed to load recipe.</div>`;
    }
}

/** Read-only recipe display (original behaviour) */
function renderRecipeViewMode(recipe) {
    const body = document.getElementById('recipeModalBody');

    if (!recipe || recipe.length === 0) {
        body.innerHTML = `
            <div class="recipe-empty">
                <i class="fas fa-flask" style="font-size:2.5rem;color:#ddd;margin-bottom:12px;"></i>
                <p>No recipe defined yet for <strong>${currentRecipeCoffeeName}</strong>.</p>
                <p style="color:#aaa;font-size:0.85rem;">Click "Edit Recipe" above to add ingredients and enable auto-deduction.</p>
            </div>`;
        return;
    }

    const rows = recipe.map(ing => `
        <tr>
            <td class="ri-name">
                <i class="fas fa-seedling ri-icon"></i>
                ${ing.ingredient_name}
            </td>
            <td class="ri-qty">
                <strong>${parseFloat(ing.quantity_used).toLocaleString()}</strong>
                <span class="ri-unit">${ing.unit || ing.ingredient_unit || ''}</span>
            </td>
            <td class="ri-stock">
                ${ing.ingredient_stock != null
                    ? `<span class="${ing.ingredient_stock <= 0 ? 'ri-stock-out' : 'ri-stock-ok'}">${ing.ingredient_stock} ${ing.ingredient_unit || ''}</span>`
                    : '—'}
            </td>
        </tr>`).join('');

    body.innerHTML = `
        <table class="recipe-table">
            <thead>
                <tr>
                    <th>Ingredient</th>
                    <th>Per Order</th>
                    <th>Current Stock</th>
                </tr>
            </thead>
            <tbody>${rows}</tbody>
        </table>
        <p class="recipe-note">
            <i class="fas fa-info-circle"></i>
            Stock is automatically deducted when this item is sold via POS.
        </p>`;
}

/** Editable recipe display — inline qty edit + delete per row, plus an "add ingredient" form */
function renderRecipeEditMode(recipe) {
    const body = document.getElementById('recipeModalBody');

    const rows = (recipe || []).map(ing => {
        const unitLabel = ing.unit || ing.ingredient_unit || '';
        return `
        <tr data-recipe-id="${ing.id}" data-ingredient-id="${ing.ingredient_product_id}" data-unit="${escapeAttr(unitLabel)}" data-name="${escapeAttr(ing.ingredient_name)}">
            <td class="ri-name">
                <i class="fas fa-seedling ri-icon"></i>
                ${ing.ingredient_name}
            </td>
            <td class="ri-qty-edit">
                <input type="number" class="recipe-qty-input" value="${parseFloat(ing.quantity_used)}" min="0" step="0.01">
                <span class="ri-unit">${unitLabel}</span>
            </td>
            <td class="ri-edit-actions">
                <button class="recipe-row-save-btn" title="Save" onclick="saveRecipeRow(this)"><i class="fas fa-check"></i></button>
                <button class="recipe-row-delete-btn" title="Remove" onclick="deleteRecipeRow(this)"><i class="fas fa-trash"></i></button>
            </td>
        </tr>`;
    }).join('');

    const emptyRow = `
        <tr class="recipe-empty-row">
            <td colspan="3" style="text-align:center;padding:24px 12px;">
                No ingredients yet — add one below.
            </td>
        </tr>`;

    const ingredientOptions = (ingredientOptionsCache || []).map(ing =>
        `<option value="${ing.id}" data-unit="${escapeAttr(ing.serving_unit || '')}">${escapeAttr(ing.name)}</option>`
    ).join('');

    body.innerHTML = `
        <table class="recipe-table recipe-table-edit">
            <thead>
                <tr>
                    <th>Ingredient</th>
                    <th>Per Order</th>
                    <th style="text-align:center;">Actions</th>
                </tr>
            </thead>
            <tbody>${(recipe && recipe.length) ? rows : emptyRow}</tbody>
        </table>

        <div class="recipe-add-form">
            <select id="recipeAddIngredientSelect" class="recipe-add-select" onchange="updateAddUnitDisplay()">
                <option value="">+ Add ingredient…</option>
                ${ingredientOptions}
            </select>
            <input type="number" id="recipeAddQtyInput" class="recipe-add-qty-input" placeholder="Qty" min="0" step="0.01">
            <span id="recipeAddUnitDisplay" class="ri-unit recipe-add-unit">—</span>
            <button class="recipe-add-btn" onclick="addRecipeIngredient()"><i class="fas fa-plus"></i> Add</button>
        </div>

        <p class="recipe-note">
            <i class="fas fa-info-circle"></i>
            Quantities are consumed per order. Units are locked to each ingredient's stock unit.
        </p>`;
}

/** When the "Add ingredient" dropdown changes, show that ingredient's locked unit */
function updateAddUnitDisplay() {
    const select  = document.getElementById('recipeAddIngredientSelect');
    const display = document.getElementById('recipeAddUnitDisplay');
    const selected = select.options[select.selectedIndex];
    display.textContent = (selected && selected.dataset.unit) ? selected.dataset.unit : '—';
}

/** Save the inline-edited quantity for an existing recipe row */
async function saveRecipeRow(btn) {
    const row          = btn.closest('tr');
    const ingredientId = row.dataset.ingredientId;
    const unit         = row.dataset.unit;
    const input        = row.querySelector('.recipe-qty-input');
    const quantity     = parseFloat(input.value);

    if (isNaN(quantity) || quantity <= 0) {
        showToast('Please enter a quantity greater than 0.', false);
        return;
    }

    const buttons = row.querySelectorAll('button');
    buttons.forEach(b => b.disabled = true);

    try {
        const res = await fetch('recipe_api.php', {
            method:  'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body:    `action=save&coffee_id=${currentRecipeCoffeeId}&ingredient_id=${ingredientId}`
                   + `&quantity=${quantity}&unit=${encodeURIComponent(unit)}`,
        });
        const result = await res.json();

        if (result.status === 'success') {
            showToast('Recipe updated.', true);
            await loadAndRenderRecipe();
        } else {
            showToast(result.message || 'Failed to update recipe.', false);
            buttons.forEach(b => b.disabled = false);
        }
    } catch (err) {
        showToast('Network error — please try again.', false);
        buttons.forEach(b => b.disabled = false);
    }
}

/** Remove an ingredient line from the recipe */
async function deleteRecipeRow(btn) {
    const row      = btn.closest('tr');
    const recipeId = row.dataset.recipeId;
    const name     = row.dataset.name;

    if (!confirm(`Remove "${name}" from this recipe?`)) return;

    const buttons = row.querySelectorAll('button');
    buttons.forEach(b => b.disabled = true);

    try {
        const res = await fetch('recipe_api.php', {
            method:  'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body:    `action=delete&recipe_id=${recipeId}`,
        });
        const result = await res.json();

        if (result.status === 'success') {
            showToast('Ingredient removed from recipe.', true);
            await loadAndRenderRecipe();
        } else {
            showToast(result.message || 'Failed to remove ingredient.', false);
            buttons.forEach(b => b.disabled = false);
        }
    } catch (err) {
        showToast('Network error — please try again.', false);
        buttons.forEach(b => b.disabled = false);
    }
}

/** Add a new ingredient line to the recipe via the bottom "Add ingredient" form */
async function addRecipeIngredient() {
    const select   = document.getElementById('recipeAddIngredientSelect');
    const qtyInput = document.getElementById('recipeAddQtyInput');
    const addBtn   = document.querySelector('.recipe-add-btn');

    const ingredientId = select.value;
    const quantity      = parseFloat(qtyInput.value);
    const selectedOpt   = select.options[select.selectedIndex];
    const unit          = selectedOpt ? (selectedOpt.dataset.unit || '') : '';

    if (!ingredientId) {
        showToast('Please select an ingredient.', false);
        return;
    }
    if (isNaN(quantity) || quantity <= 0) {
        showToast('Please enter a quantity greater than 0.', false);
        return;
    }
    if (!unit) {
        showToast('This ingredient has no stock unit set, so it can\'t be added yet.', false);
        return;
    }

    addBtn.disabled = true;

    try {
        const res = await fetch('recipe_api.php', {
            method:  'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body:    `action=save&coffee_id=${currentRecipeCoffeeId}&ingredient_id=${ingredientId}`
                   + `&quantity=${quantity}&unit=${encodeURIComponent(unit)}`,
        });
        const result = await res.json();

        if (result.status === 'success') {
            showToast('Ingredient added to recipe.', true);
            select.value   = '';
            qtyInput.value = '';
            updateAddUnitDisplay();
            await loadAndRenderRecipe();
        } else {
            showToast(result.message || 'Failed to add ingredient.', false);
        }
    } catch (err) {
        showToast('Network error — please try again.', false);
    } finally {
        addBtn.disabled = false;
    }
}

// Close on overlay click
document.getElementById('recipeModal').addEventListener('click', (e) => {
    if (e.target === document.getElementById('recipeModal')) closeRecipeModal();
});

// Close on Escape key
document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') closeRecipeModal();
});

// ═══════════════════════════════════════════════════════════════════════════════
// SECTION 5 — PAGINATION
// ═══════════════════════════════════════════════════════════════════════════════
function renderPagination(pg) {
    const btnContainer = document.getElementById('paginationButtons');
    const info         = document.getElementById('paginationInfo');
    if (!btnContainer || !info) return;

    info.innerText = `Showing page ${pg.current_page} of ${pg.total_pages} (${pg.total_records} items)`;
    btnContainer.innerHTML = '';
    if (pg.total_pages <= 1) return;

    const prev = document.createElement('button');
    prev.innerHTML  = '<i class="fas fa-chevron-left"></i>';
    prev.className  = 'page-btn';
    prev.disabled   = pg.current_page === 1;
    prev.onclick    = () => loadInventoryData(pg.current_page - 1);
    btnContainer.appendChild(prev);

    for (let i = 1; i <= pg.total_pages; i++) {
        if (i === 1 || i === pg.total_pages || (i >= pg.current_page - 1 && i <= pg.current_page + 1)) {
            const btn = document.createElement('button');
            btn.innerText = i;
            btn.className = `page-btn ${i === pg.current_page ? 'active' : ''}`;
            btn.onclick   = () => loadInventoryData(i);
            btnContainer.appendChild(btn);
        } else if (i === pg.current_page - 2 || i === pg.current_page + 2) {
            const dots = document.createElement('span');
            dots.innerText   = '…';
            dots.style.padding = '0 8px';
            btnContainer.appendChild(dots);
        }
    }

    const next = document.createElement('button');
    next.innerHTML = '<i class="fas fa-chevron-right"></i>';
    next.className = 'page-btn';
    next.disabled  = pg.current_page === pg.total_pages;
    next.onclick   = () => loadInventoryData(pg.current_page + 1);
    btnContainer.appendChild(next);
}

// ═══════════════════════════════════════════════════════════════════════════════
// SECTION 6 — STOCK ADJUSTMENT
// ═══════════════════════════════════════════════════════════════════════════════
async function adjustStock(productId, adjustment) {
    const row     = document.getElementById(`product-row-${productId}`);
    const buttons = row ? row.querySelectorAll('.action-btn') : [];
    buttons.forEach(btn => btn.disabled = true);

    try {
        const res    = await fetch('update_stock.php', {
            method:  'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body:    `id=${productId}&adjust=${adjustment}`,
        });
        const result = await res.json();

        if (result.status === 'success') {
            showToast(result.message, true);
            loadInventoryData(currentPage);
        } else {
            showToast(result.message, false);
            buttons.forEach(btn => btn.disabled = false);
        }
    } catch (err) {
        showToast('Network error — please try again.', false);
        buttons.forEach(btn => btn.disabled = false);
    }
}

// ═══════════════════════════════════════════════════════════════════════════════
// SECTION 7 — TOAST
// ═══════════════════════════════════════════════════════════════════════════════
function showToast(message, isSuccess = true) {
    toast.className = `toast ${isSuccess ? 'success' : 'error'} show`;
    document.getElementById('toastTitle').innerText   = isSuccess ? 'Success!' : 'Error';
    document.getElementById('toastMessage').innerText = message;
    document.getElementById('toastIcon').className    = isSuccess
        ? 'fas fa-check-circle toast-icon'
        : 'fas fa-exclamation-circle toast-icon';

    setTimeout(() => toast.classList.remove('show'), 3500);
}

// ═══════════════════════════════════════════════════════════════════════════════
// INIT
// ═══════════════════════════════════════════════════════════════════════════════
window.onload = () => {
    updateTableHeader();
    loadInventoryData(1);
};