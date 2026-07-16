// Variable to track what we are currently trying to delete
let itemToDelete = { type: null, id: null, name: null };

function showTab(tabId) {
    document.querySelectorAll('.tab-content').forEach(tab => tab.classList.remove('active'));
    document.querySelectorAll('.nav-btn').forEach(btn => btn.classList.remove('active'));
    document.getElementById(tabId).classList.add('active');
    event.currentTarget.classList.add('active');
}

// Toast Notification System
function showToast(msg, isError = false) {
    const toast = document.getElementById('toast');
    const toastMsg = document.getElementById('toastMessage');
    const toastIcon = document.getElementById('toastIcon');
    
    if(toast && toastMsg) {
        toastMsg.innerText = msg;
        
        if(isError) {
            toast.style.borderLeft = "5px solid #e74c3c";
            if(toastIcon) toastIcon.className = "fa-solid fa-circle-xmark";
        } else {
            toast.style.borderLeft = "5px solid #2ecc71";
            if(toastIcon) toastIcon.className = "fa-solid fa-circle-check";
        }

        toast.classList.add('show');
        setTimeout(() => toast.classList.remove('show'), 3000);
    }
}

// Profile Form Submission
document.getElementById('profileForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const formData = new FormData(this);

    fetch('update_profile.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if(data.success) {
            showToast("Profile updated successfully!");
            setTimeout(() => { location.reload(); }, 1500);
        } else {
            showToast("Error: " + data.message, true);
        }
    })
    .catch(err => console.error(err));
});

// --- UNIFIED DELETION LOGIC (MODAL) ---

// Trigger for User Deletion
function confirmDelete(id, name) {
    const modal = document.getElementById('deleteManagementModal');
    itemToDelete = { type: 'user', id: id, name: name }; 
    
    document.getElementById('deleteItemName').innerText = name;
    modal.style.display = "block";
}

// Trigger for Category/UOM Deletion
function deleteManagementItem(type, id) {
    const modal = document.getElementById('deleteManagementModal');
    const displayType = type.charAt(0).toUpperCase() + type.slice(1);
    itemToDelete = { type: type, id: id, name: `this ${displayType}` };
    
    document.getElementById('deleteItemName').innerText = itemToDelete.name;
    modal.style.display = "block";
}

function closeDeleteManagementModal() {
    document.getElementById('deleteManagementModal').style.display = "none";
}

// Handle the "Delete" button click inside the Modal
document.getElementById('confirmDeleteManagementBtn').addEventListener('click', function() {
    const { type, id } = itemToDelete;
    
    // Switch between the two backend files based on type
    const isUser = type === 'user';
    const targetFile = isUser ? 'delete_user.php' : 'manage_dropdowns.php';
    const bodyContent = isUser ? `id=${id}` : `action=delete&type=${type}&id=${id}`;

    fetch(targetFile, {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: bodyContent
    })
    .then(res => res.json())
    .then(data => {
        closeDeleteManagementModal();
        if(data.success) {
            showToast("Successfully deleted!");
            setTimeout(() => { location.reload(); }, 1000);
        } else {
            showToast("Error: " + data.message, true);
        }
    })
    .catch(err => console.error("Error:", err));
});

// --- DATA MANAGEMENT FUNCTIONS ---

function addData(type) {
    const inputId = type === 'category' ? 'new_category_name' : 'new_uom_name';
    const inputElement = document.getElementById(inputId);
    const val = inputElement.value.trim();

    if (!val) {
        showToast("Please enter a value.", true);
        return;
    }

    fetch('manage_dropdowns.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `action=add&type=${type}&name=${encodeURIComponent(val)}`
    })
    .then(res => res.json())
    .then(data => {
        if(data.success) {
            showToast(`${type.charAt(0).toUpperCase() + type.slice(1)} added!`);
            inputElement.value = ''; 
            setTimeout(() => { location.reload(); }, 1000);
        } else {
            showToast("Error: " + data.message, true);
        }
    })
    .catch(err => console.error("Error:", err));
}

// Close modal if user clicks outside
window.onclick = function(event) {
    const modal = document.getElementById('deleteManagementModal');
    if (event.target == modal) {
        closeDeleteManagementModal();
    }
}