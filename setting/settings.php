<?php
session_start();
include '../db/db_connect.php';

// Check if the user is NOT logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login/login.php");
    exit();
}

// 1. Fetch the real data for current user (using session ID for accuracy)
$current_user_id = $_SESSION['user_id'];
$user_query = mysqli_query($conn, "SELECT * FROM accounts WHERE id = $current_user_id LIMIT 1");
$user = mysqli_fetch_assoc($user_query);

// 2. Fetch all users for User Management tab
$all_users_query = mysqli_query($conn, "SELECT * FROM accounts ORDER BY id DESC");

// 3. Fetch Categories and UOMs for Data Management tab
$categories_list = $conn->query("SELECT * FROM categories ORDER BY category_name ASC");
$uoms_list = $conn->query("SELECT * FROM uoms ORDER BY uom_name ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - Chata Brews</title>
    <link rel="stylesheet" href="../sidebar/sidebar.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="settings.css">
</head>
<body>

    <?php include '../sidebar/sidebar.php'; ?>

    <div class="settings-wrapper">
        <div class="settings-header">
            <h1>Settings</h1>
            <p>Manage your account, users, and product data</p>
        </div>

        <div class="settings-container">
            <div class="settings-nav-card">
                <button class="nav-btn active" onclick="showTab('profile')">
                    <i class="fa-solid fa-user"></i> Profile Settings
                </button>
                <button class="nav-btn" onclick="showTab('users')">
                    <i class="fa-solid fa-users-gear"></i> User Management
                </button>
                <button class="nav-btn" onclick="showTab('data-management')">
                    <i class="fa-solid fa-database"></i> Data Management
                </button>
                <?php if ($user['role'] === 'Owner'): ?>
                <a href="backlog.php" class="nav-btn">
                    <i class="fa-solid fa-clock-rotate-left"></i> Activity Backlog
                </a>
                <?php endif; ?>
            </div>

            <div class="settings-card">
                
                <div id="profile" class="tab-content active">
                    <h2>Profile Settings</h2>
                    <form id="profileForm">
                        <div class="form-group">
                            <label>Full Name</label>
                            <input type="text" name="full_name" value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Email Address</label>
                            <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Role</label>
                            <input type="text" value="<?php echo htmlspecialchars($user['role']); ?>" disabled style="background-color: #f5f5f5;">
                        </div>
                        <button type="submit" class="btn-primary">Save Changes</button>
                    </form>
                </div>

                <div id="users" class="tab-content">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                        <h2>User Management</h2>
                        <a href="add_user.php" class="btn-primary" style="font-size: 0.8rem; text-decoration: none;">Add User</a>
                    </div>
                    <table>
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($row = mysqli_fetch_assoc($all_users_query)): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['full_name']); ?></td>
                                <td><?php echo htmlspecialchars($row['email']); ?></td>
                                <td><span class="role-badge"><?php echo $row['role']; ?></span></td>
                                <td>
                                    <span class="status-badge <?php echo ($row['status'] == 'Active') ? 'status-active' : 'status-inactive'; ?>">
                                        <?php echo $row['status']; ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="edit_user.php?id=<?php echo $row['id']; ?>" class="btn-outline">Edit</a>
                                    <a href="javascript:void(0);" 
                                       onclick="confirmDelete(<?php echo $row['id']; ?>, '<?php echo addslashes($row['full_name']); ?>')" 
                                       class="btn-outline" 
                                       style="color: #e74c3c; border-color: #e74c3c; margin-left: 5px;">
                                        Delete
                                    </a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>

                <div id="data-management" class="tab-content">
                    <h2>Data Management</h2>
                    <p style="color: #666; font-size: 0.85rem; margin-bottom: 25px;">Manage Categories and Units of Measure used in your product list.</p>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px;">
                        <div class="management-column">
                            <h3 style="font-size: 1rem; margin-bottom: 10px;">Product Categories</h3>
                            <form id="addCategoryForm" style="display: flex; gap: 10px; margin-bottom: 15px;">
                                <input type="text" id="new_category_name" placeholder="New Category..." required style="flex: 1; padding: 8px; border: 1px solid #ddd; border-radius: 4px;">
                                <button type="button" onclick="addData('category')" class="btn-primary" style="padding: 8px 15px;">Add</button>
                            </form>
                            <div style="max-height: 300px; overflow-y: auto; border: 1px solid #eee; border-radius: 8px;">
                                <table style="width: 100%; border-collapse: collapse;">
                                    <tbody id="categoryTableBody">
                                        <?php while($cat = $categories_list->fetch_assoc()): ?>
                                        <tr style="border-bottom: 1px solid #eee;">
                                            <td style="padding: 10px;"><?php echo htmlspecialchars($cat['category_name']); ?></td>
                                            <td style="padding: 10px; text-align: right;">
                                                <i class="fa-solid fa-trash-can" onclick="deleteManagementItem('category', <?php echo $cat['id']; ?>)" style="color: #e74c3c; cursor: pointer;"></i>
                                            </td>
                                        </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div class="management-column">
                            <h3 style="font-size: 1rem; margin-bottom: 10px;">Units of Measure (UOM)</h3>
                            <form id="addUomForm" style="display: flex; gap: 10px; margin-bottom: 15px;">
                                <input type="text" id="new_uom_name" placeholder="New UOM (e.g. PCS)..." required style="flex: 1; padding: 8px; border: 1px solid #ddd; border-radius: 4px;">
                                <button type="button" onclick="addData('uom')" class="btn-primary" style="padding: 8px 15px;">Add</button>
                            </form>
                            <div style="max-height: 300px; overflow-y: auto; border: 1px solid #eee; border-radius: 8px;">
                                <table style="width: 100%; border-collapse: collapse;">
                                    <tbody id="uomTableBody">
                                        <?php while($uom = $uoms_list->fetch_assoc()): ?>
                                        <tr style="border-bottom: 1px solid #eee;">
                                            <td style="padding: 10px;"><?php echo htmlspecialchars($uom['uom_name']); ?></td>
                                            <td style="padding: 10px; text-align: right;">
                                                <i class="fa-solid fa-trash-can" onclick="deleteManagementItem('uom', <?php echo $uom['id']; ?>)" style="color: #e74c3c; cursor: pointer;"></i>
                                            </td>
                                        </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <div id="toast" class="product-toast">
        <i class="fa-solid fa-circle-check" id="toastIcon"></i>
        <span id="toastMessage">Changes saved successfully!</span>
    </div>

    <div id="deleteManagementModal" class="modal">
        <div class="modal-content" style="max-width: 400px; text-align: center; padding: 30px; border-radius: 12px;">
            <div style="font-size: 50px; color: #e74c3c; margin-bottom: 15px;">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            
            <h2 style="margin-bottom: 10px; color: #1A1A1A; font-weight: 700;">Are you sure?</h2>
            
            <p style="color: #666; margin-bottom: 25px; line-height: 1.5;">
                You are about to delete <strong id="deleteItemName" style="color: #333;">this item</strong>. 
                <br>
                <span style="font-size: 0.85rem; color: #999;">This action is permanent and cannot be undone.</span>
            </p>
            
            <div style="display: flex; gap: 12px; justify-content: center;">
                <button type="button" 
                        onclick="closeDeleteManagementModal()" 
                        style="background: #f1f1f1; color: #666; border: none; padding: 12px 25px; border-radius: 8px; font-weight: 600; cursor: pointer; flex: 1; transition: 0.2s;">
                    Cancel
                </button>
                <button type="button" 
                        id="confirmDeleteManagementBtn" 
                        style="background: #e74c3c; color: white; border: none; padding: 12px 25px; border-radius: 8px; font-weight: 600; cursor: pointer; flex: 1; transition: 0.2s;">
                    Delete
                </button>
            </div>
        </div>
    </div>

    <script src="settings.js"></script>
</body>
</html>