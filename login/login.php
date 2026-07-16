<?php
session_start();
include '../db/db_connect.php';

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // We use mysqli_real_escape_string to prevent SQL Injection
    $email = mysqli_real_escape_string($conn, $_POST['username']); 
    $password = $_POST['password']; 

    // 1. Fetch the user from the 'accounts' table
    $query = "SELECT * FROM accounts WHERE email = '$email' LIMIT 1";
    $result = mysqli_query($conn, $query);

    if ($result && mysqli_num_rows($result) > 0) {
        $user = mysqli_fetch_assoc($result);

        // 2. Check password (Hashed or Plain Text for your debug)
        if (password_verify($password, $user['password']) || $password === $user['password']) {
            
            // --- SUCCESS: Set the session variables HERE ---
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['full_name'] = $user['full_name']; // Ensure 'full_name' exists in your 'accounts' table
            $_SESSION['user_name'] = $user['full_name']; // alias so logActivity() picks it up
            $_SESSION['role'] = $user['role'];

            // 3. Redirect to dashboard
            header("Location: ../dashboard/dashboard.php");
            exit();
        } else {
            $error = "Password mismatch for: " . htmlspecialchars($email);
        }
    } else {
        $error = "No account found with email: " . htmlspecialchars($email);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chata Brews - Login</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .error-msg {
            color: #e74c3c;
            background: #fdeaea;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 15px;
            text-align: center;
            font-size: 0.9rem;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="header-section">
            <div class="logo-circle">
                <i class="fas fa-coffee fa-3x"></i>
            </div>
            <h1>Chata Brews</h1>
            <h2>Management System</h2>
        </div>
        
        <div class="form-section">
            <?php if ($error): ?>
                <div class="error-msg"><?php echo $error; ?></div>
            <?php endif; ?>

            <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="POST">
                <div class="input-group">
                    <label for="username">Email Address</label>
                    <div class="input-wrapper">
                        <i class="fas fa-user icon"></i>
                        <input type="email" id="username" name="username" placeholder="Enter email" required>
                    </div>
                </div>
                
                <div class="input-group">
                    <label for="password">Password</label>
                    <div class="input-wrapper">
                        <i class="fas fa-lock icon"></i>
                        <input type="password" id="password" name="password" placeholder="Enter password" required>
                    </div>
                </div>
                
                <button type="submit" class="login-btn">Login</button>
            </form>
        </div>
        
        <div class="footer">
            By Vener &copy; 2026
        </div>
    </div>
</body>
</html>