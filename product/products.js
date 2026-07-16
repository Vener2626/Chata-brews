/**
 * Products Management Logic for Chata Brews
 * Handles: Modal (Add/Edit/Delete), AJAX Submission, Search, and Pagination.
 */

document.addEventListener('DOMContentLoaded', function() {
    // --- 1. DOM ELEMENTS ---
    const addProductModal = document.getElementById("addProductModal");
    const addProductForm = document.getElementById("addProductForm");
    const openModalBtn = document.getElementById("openAddModalBtn");
    const closeModalBtn = document.getElementById("closeAddModalBtn");
    const submitBtn = document.getElementById("submitFormBtn");
    const modalTitle = addProductModal.querySelector('h2');
    
    const deleteModal = document.getElementById("deleteConfirmModal");
    const confirmDeleteBtn = document.getElementById("confirmDeleteBtn");
    const deleteProductNameSpan = document.getElementById("deleteProductName");
    const closeDeleteModalBtn = document.getElementById("closeDeleteModalBtn");

    const searchInput = document.getElementById('productSearch');
    const tableBody = document.getElementById('productsTableBody');
    const rows = Array.from(tableBody.getElementsByTagName('tr'));
    const showingCount = document.getElementById('showingCount');
    const paginationBtns = document.getElementById('paginationBtns');

    const itemTypeSelect = document.getElementById('item_type');
    const servingUnitGroup = document.getElementById('servingUnitGroup');
    const servingUnitSelect = document.getElementById('serving_unit');

    // Show/hide Serving Unit field based on Item Type selection
    function toggleServingUnit() {
        if (itemTypeSelect.value === 'ingredient') {
            servingUnitGroup.style.display = '';
        } else {
            servingUnitGroup.style.display = 'none';
        }
    }
    itemTypeSelect.addEventListener('change', toggleServingUnit);

    // State
    let productIdToDelete = null;
    let currentPage = 1;
    const rowsPerPage = 5; 
    let filteredRows = [...rows];

    // Create hidden ID input for Add/Edit toggle
    const idInput = document.createElement('input');
    idInput.type = 'hidden';
    idInput.name = 'product_id';
    addProductForm.appendChild(idInput);

    // --- 2. TOAST NOTIFICATION ---
    function showToast(message, isError = false) {
        const toast = document.getElementById("productToast");
        const msgSpan = document.getElementById("toastMessage");
        const icon = document.getElementById("toastIcon");
        if (!toast) return;

        msgSpan.innerText = message;
        toast.className = "product-toast show" + (isError ? " error" : "");
        icon.className = isError ? "fas fa-exclamation-circle" : "fas fa-check-circle";

        setTimeout(() => toast.classList.remove("show"), 3500);
    }

    // --- 3. ADD / EDIT MODAL LOGIC ---
    const closeModal = () => {
        addProductModal.style.display = "none";
        addProductForm.reset();
        idInput.value = "";
    };

    openModalBtn.addEventListener('click', () => { 
        idInput.value = ""; 
        addProductForm.reset();
        modalTitle.innerText = "Add New Product";
        submitBtn.innerText = "Add Product";
        itemTypeSelect.value = "cookie";
        toggleServingUnit();
        addProductModal.style.display = "block"; 
    });

    closeModalBtn.addEventListener('click', closeModal);

    // --- 4. EVENT DELEGATION (EDIT & DELETE BUTTONS) ---
    document.addEventListener('click', function(e) {
        // EDIT BUTTON CLICKED
        if (e.target.classList.contains('edit-btn')) {
            const btn = e.target;
            idInput.value = btn.dataset.id;
            document.getElementById('product_name').value = btn.dataset.name;
            document.getElementById('description').value = btn.dataset.desc;
            document.getElementById('category').value = btn.dataset.category;
            document.getElementById('price').value = btn.dataset.price;
            document.getElementById('stock').value = btn.dataset.stock;
            document.getElementById('uom').value = btn.dataset.uom;
            document.getElementById('quality').value = btn.dataset.quality;
            itemTypeSelect.value = btn.dataset.item_type || 'cookie';
            servingUnitSelect.value = btn.dataset.serving_unit || 'g';
            toggleServingUnit();

            modalTitle.innerText = "Edit Product";
            submitBtn.innerText = "Update Product";
            addProductModal.style.display = "block";
        }

        // DELETE BUTTON (TRASH ICON) CLICKED
        if (e.target.classList.contains('fa-trash')) {
            // We find the edit-btn in the same row to grab the data
            const row = e.target.closest('tr');
            const dataBtn = row.querySelector('.edit-btn');
            
            productIdToDelete = dataBtn.dataset.id;
            deleteProductNameSpan.innerText = `"${dataBtn.dataset.name}"`;
            deleteModal.style.display = "block";
        }
    });

    // --- 5. DELETE MODAL ACTIONS ---
    closeDeleteModalBtn.addEventListener('click', () => { deleteModal.style.display = "none"; });

    confirmDeleteBtn.addEventListener('click', async function() {
        confirmDeleteBtn.disabled = true;
        confirmDeleteBtn.innerText = "Deleting...";

        try {
            const response = await fetch('delete_product.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({ 'id': productIdToDelete })
            });

            const result = await response.json();

            if (result.status === "success") {
                showToast(result.message);
                deleteModal.style.display = "none";
                setTimeout(() => location.reload(), 1500);
            } else {
                showToast("Error: " + result.message, true);
            }
        } catch (error) {
            showToast("Network Error", true);
        } finally {
            confirmDeleteBtn.disabled = false;
            confirmDeleteBtn.innerText = "Delete Product";
        }
    });

    // --- 6. ADD/UPDATE SUBMISSION ---
    addProductForm.addEventListener('submit', async function(event) {
        event.preventDefault(); 
        submitBtn.disabled = true;
        const originalText = submitBtn.innerText;
        submitBtn.innerText = "Processing...";

        const formData = new FormData(this);
        const targetFile = idInput.value ? 'edit_product.php' : 'add_product.php';

        try {
            const response = await fetch(targetFile, { method: 'POST', body: formData });
            const result = await response.json();
            if (result.status === "success") {
                showToast(result.message); 
                closeModal();
                setTimeout(() => location.reload(), 1500); 
            } else {
                showToast("Error: " + result.message, true);
            }
        } catch (error) {
            showToast("A network error occurred.", true);
        } finally {
            submitBtn.disabled = false;
            submitBtn.innerText = originalText;
        }
    });

    // --- 7. TABLE/SEARCH/PAGINATION (UNCHANGED) ---
    function updateTableDisplay() {
        const totalRows = filteredRows.length;
        const totalPages = Math.ceil(totalRows / rowsPerPage);
        rows.forEach(row => row.style.display = 'none');
        const start = (currentPage - 1) * rowsPerPage;
        const end = start + rowsPerPage;
        const pageRows = filteredRows.slice(start, end);
        pageRows.forEach(row => row.style.display = '');
        showingCount.innerText = `${pageRows.length} of ${totalRows}`;
        renderPaginationButtons(totalPages);
    }

    function renderPaginationButtons(totalPages) {
        paginationBtns.innerHTML = '';
        if (totalPages <= 1) return;
        for (let i = 1; i <= totalPages; i++) {
            const btn = document.createElement('button');
            btn.innerText = i;
            btn.className = `page-btn ${i === currentPage ? 'active' : ''}`;
            btn.addEventListener('click', () => { currentPage = i; updateTableDisplay(); });
            paginationBtns.appendChild(btn);
        }
    }

    searchInput.addEventListener('input', function() {
        const searchTerm = this.value.toLowerCase();
        filteredRows = rows.filter(row => {
            const productName = row.cells[0].innerText.toLowerCase();
            const category = row.cells[1].innerText.toLowerCase();
            const itemType = row.cells[2].innerText.toLowerCase();
            return productName.includes(searchTerm) || category.includes(searchTerm) || itemType.includes(searchTerm);
        });
        currentPage = 1;
        updateTableDisplay();
    });

    window.onclick = (event) => { 
        if (event.target == addProductModal) closeModal(); 
        if (event.target == deleteModal) deleteModal.style.display = "none";
    };

    updateTableDisplay();
});