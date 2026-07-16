<?php
include '../db/db_connect.php';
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
    <title>Add New User - Chata Brews</title>
    <link rel="stylesheet" href="../sidebar/sidebar.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="settings.css">
</head>
<body>
    <?php include '../sidebar/sidebar.php'; ?>

    <div class="settings-wrapper">
        <div class="settings-header">
            <h1><a href="settings.php" style="color: inherit; text-decoration: none;"><i class="fa-solid fa-arrow-left"></i></a> Add New User</h1>
            <p>Create a new staff or admin account</p>
        </div>

        <div class="settings-container">
            <div class="settings-card" style="max-width: 600px; margin: 0 auto;">
                <form id="addUserForm">
                    <div class="form-group">
                        <label>Full Name</label>
                        <input type="text" name="full_name" placeholder="Enter full name" required>
                    </div>
                    <div class="form-group">
                        <label>Email Address</label>
                        <input type="email" name="email" placeholder="email@example.com" required>
                    </div>
                    <div class="form-group">
                        <label>Password</label>
                        <input type="password" name="password" placeholder="Minimum 6 characters" required>
                    </div>
                    <div class="form-group">
                        <label>Role</label>
                        <select name="role" style="width: 100%; padding: 10px; border: 1px solid #DDD; border-radius: 6px;">
                            <option value="Employee">Employee</option>
                            <option value="Cashier">Cashier</option>
                            <option value="Owner">Owner</option>
                        </select>
                    </div>
                    <div style="margin-top: 20px; display: flex; gap: 10px;">
                        <button type="submit" class="btn-primary">Create Account</button>
                        <a href="settings.php" class="btn-outline" style="padding: 10px 20px; text-decoration: none;">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div id="toast" class="product-toast">
        <i class="fa-solid fa-circle-check"></i>
        <span id="toastMessage">User created successfully!</span>
    </div>

    <script>
        document.getElementById('addUserForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);

            fetch('save_user.php', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if(data.success) {
                    showToast("Account created successfully!");
                    // Wait for the toast to show before redirecting
                    setTimeout(() => { window.location.href = 'settings.php'; }, 1500);
                } else {
                    alert("Error: " + data.message);
                }
            })
            .catch(err => {
                console.error("Fetch Error:", err);
                alert("Something went wrong. Please check your connection.");
            });
        });

        function showToast(msg) {
            const toast = document.getElementById('toast');
            document.getElementById('toastMessage').innerText = msg;
            toast.classList.add('show');
        }
    </script>
</body>
</html>