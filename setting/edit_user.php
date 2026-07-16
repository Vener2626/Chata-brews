<?php
include '../db/db_connect.php';

// Get user ID from URL
if (!isset($_GET['id'])) {
    header("Location: settings.php");
    exit;
}

$id = mysqli_real_escape_string($conn, $_GET['id']);
$query = mysqli_query($conn, "SELECT * FROM accounts WHERE id = '$id' LIMIT 1");
$user = mysqli_fetch_assoc($query);

if (!$user) {
    die("User not found.");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit User - Chata Brews</title>
    <link rel="stylesheet" href="../sidebar/sidebar.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="settings.css">
</head>
<body>
    <?php include '../sidebar/sidebar.php'; ?>

    <div class="settings-wrapper">
        <div class="settings-header">
            <h1>
                <a href="settings.php" style="color: inherit; text-decoration: none; margin-right: 10px;">
                    <i class="fa-solid fa-arrow-left"></i>
                </a> 
                Edit User
            </h1>
            <p>Update information for <?php echo htmlspecialchars($user['full_name']); ?></p>
        </div>

        <div class="settings-container">
            <div class="settings-card" style="max-width: 600px; margin: 0 auto;">
                <form id="editUserForm">
                    <input type="hidden" name="id" value="<?php echo $user['id']; ?>">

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
                        <select name="role" class="form-input" style="width: 100%; padding: 10px; border: 1px solid #DDD; border-radius: 6px;">
                            <option value="Employee" <?php echo ($user['role'] == 'Employee') ? 'selected' : ''; ?>>Employee</option>
                            <option value="Cashier" <?php echo ($user['role'] == 'Cashier') ? 'selected' : ''; ?>>Cashier</option>
                            <option value="Owner" <?php echo ($user['role'] == 'Owner') ? 'selected' : ''; ?>>Owner</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Status</label>
                        <select name="status" class="form-input" style="width: 100%; padding: 10px; border: 1px solid #DDD; border-radius: 6px;">
                            <option value="Active" <?php echo ($user['status'] == 'Active') ? 'selected' : ''; ?>>Active</option>
                            <option value="Inactive" <?php echo ($user['status'] == 'Inactive') ? 'selected' : ''; ?>>Inactive</option>
                        </select>
                    </div>

                    <div style="margin-top: 30px; display: flex; gap: 10px;">
                        <button type="submit" class="btn-primary">Update Account</button>
                        <a href="settings.php" class="btn-outline" style="padding: 10px 20px; text-decoration: none;">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div id="toast" class="product-toast">
        <i class="fa-solid fa-circle-check"></i>
        <span id="toastMessage">User updated successfully!</span>
    </div>

    <script>
        document.getElementById('editUserForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);

            fetch('update_user_logic.php', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if(data.success) {
                    showToast("User updated successfully!");
                    setTimeout(() => { window.location.href = 'settings.php'; }, 1500);
                } else {
                    alert("Error: " + data.message);
                }
            })
            .catch(err => console.error(err));
        });

        function showToast(msg) {
            const toast = document.getElementById('toast');
            document.getElementById('toastMessage').innerText = msg;
            toast.classList.add('show');
        }
    </script>
</body>
</html>