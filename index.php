<?php
session_start();
require_once 'config/database.php';

if (isset($_SESSION['user_id']) && isset($_SESSION['role'])) {
    if ($_SESSION['role'] === 'admin') {
        header("Location: ADMinn/admin_analytics.php");
        exit();
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'];
    
    $database = new Database();
    $db = $database->getConnection();
    
    $query = "SELECT user_id, full_name, password, role FROM users WHERE email = :email";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':email', $email);
    $stmt->execute();
    
    if ($stmt->rowCount() == 1) {
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if (password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['user_name'] = $user['full_name'];
            $_SESSION['role'] = $user['role'];
            
            if ($user['role'] === 'admin') {
                header("Location: ADMinn/admin_analytics.php");
            } else {
                header("Location: dashboard.php");
            }
            exit();
        } else {
            $error = "Invalid password";
        }
    } else {
        $error = "User not found";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">>
    <title>City Incident Reporting - Login</title>
    <link rel="stylesheet" href="style.css">
</head>

<body class="login-page">  
    <div class="login-container">  
        <div class="login-card">
            <div class="app-header">
                <h1 class="app-title">City Incident Reporting</h1>
                <p class="app-subtitle" style="font-size: 18px">System</p>
                <div class="app-logo">
                    <img src="logowo.png" alt="">
                </div>
            </div>

            
            <h2 class="welcome-title">Welcome Back!</h2>
            <p class="login-subtitle">Please login to continue</p>
            
            <?php if (isset($error)): ?>
                <div class="error-message" style="color: red; margin-bottom: 15px;"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <form class="login-form" method="POST">
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="text" id="email" name="email" placeholder="Enter your email" required>
                </div>
                
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" placeholder="Enter your password" required>
                </div>
                
                <div class="form-options">
                    <label class="checkbox-label">
                        <input type="checkbox" id="remember" name="remember">
                        <span class="checkmark"></span>
                        Remember Me
                    </label>
                        <a href="forgot_password.php" class="forgot-link">Forgot password?</a>

                </div>
                
                <button type="submit" class="login-btn">Login</button>

            </form>

            <div class="signup-prompt" style="text-align: center; margin-top: 20px; padding-top: 20px; border-top: 1px solid #ddd;">
                <p style="margin: 0; color: #666;">Don't have an account?</p>
                <a href="signup.php" class="signup-link" style="display: inline-block; margin-top: 8px; color: #002e8b; text-decoration: none; font-weight: 600; font-size: 16px;">Sign up here</a>
            </div>
        </div>
    </div>
</body>
</html>