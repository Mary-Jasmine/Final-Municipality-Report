<?php
// 1. Ensure consistent time for expiry checks
date_default_timezone_set('Asia/Manila'); 

require_once 'config.php';

$database = new Database();
$db = $database->getConnection();

// Align MySQL session timezone to UTC+8 (Asia/Manila) to match PHP
$db->exec("SET time_zone = '+08:00'");

$error = "";
$success = "";

// 2. Validate Token Existence
if (!isset($_GET["token"]) || empty(trim($_GET["token"]))) {
    $error = "Invalid reset link. Token is missing.";
} else {
    $token = trim($_GET["token"]);
    $hashedToken = hash('sha256', $token);

    // 3. Check if token exists — separate expiry check for clearer error diagnosis
    $stmt = $db->prepare("SELECT user_id, expires_at FROM password_resets WHERE token = :token LIMIT 1");
    $stmt->bindParam(":token", $hashedToken);
    $stmt->execute();

    if ($stmt->rowCount() != 1) {
        $error = "This password reset link is invalid or has expired. Please request a new one.";
    } else {
        $resetData = $stmt->fetch(PDO::FETCH_ASSOC);
        $userId    = $resetData["user_id"];
        $expiresAt = $resetData["expires_at"];

        // Compare using PHP time so timezone is always consistent
        if (strtotime($expiresAt) < time()) {
            // Token is expired — clean it up
            $del = $db->prepare("DELETE FROM password_resets WHERE token = :token");
            $del->bindParam(":token", $hashedToken);
            $del->execute();

            $error = "This password reset link has expired. Please request a new one.";
        } elseif ($_SERVER["REQUEST_METHOD"] == "POST") {
            $newPassword     = $_POST["password"]         ?? "";
            $confirmPassword = $_POST["confirm_password"] ?? "";

            // 4. Validation Logic
            if (empty($newPassword)) {
                $error = "Password cannot be empty.";
            } elseif (strlen($newPassword) < 6) {
                $error = "Password must be at least 6 characters long.";
            } elseif ($newPassword !== $confirmPassword) {
                $error = "Passwords do not match.";
            } else {
                // 5. Hash the new password
                $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);

                try {
                    $db->beginTransaction();

                    // Update user password
                    $update = $db->prepare("UPDATE users SET password = :password WHERE user_id = :user_id");
                    $update->bindParam(":password", $hashedPassword);
                    $update->bindParam(":user_id",  $userId);
                    $update->execute();

                    // Clean up: Delete ALL reset tokens for this user
                    $del = $db->prepare("DELETE FROM password_resets WHERE user_id = :user_id");
                    $del->bindParam(":user_id", $userId);
                    $del->execute();

                    $db->commit();
                    $success = "✓ Password successfully updated! You can now log in with your new password.";
                } catch (Exception $e) {
                    $db->rollBack();
                    $error = "An error occurred. Please try again later.";
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Your Password</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: 'Segoe UI', Arial, sans-serif; 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }
        .container { 
            background: white; 
            padding: 40px; 
            border-radius: 12px; 
            box-shadow: 0 15px 35px rgba(0,0,0,0.2);
            max-width: 400px;
            width: 100%;
        }
        h2 { color: #333; margin-bottom: 10px; text-align: center; }
        .subtitle { text-align: center; color: #666; margin-bottom: 30px; font-size: 14px; }
        label { display: block; color: #444; font-weight: 600; margin-bottom: 8px; }
        input { 
            width: 100%; 
            padding: 12px; 
            margin-bottom: 20px; 
            border: 1px solid #ddd; 
            border-radius: 6px;
            font-size: 16px;
            transition: border 0.3s;
        }
        input:focus { outline: none; border-color: #667eea; box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1); }
        button { 
            width: 100%; 
            padding: 14px; 
            background: #667eea; 
            color: white; 
            border: none; 
            border-radius: 6px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            transition: background 0.3s, transform 0.2s;
        }
        button:hover { background: #764ba2; transform: translateY(-1px); }
        .success { background: #d4edda; color: #155724; padding: 15px; border-radius: 6px; margin-bottom: 20px; border: 1px solid #c3e6cb; text-align: center; }
        .error { background: #f8d7da; color: #721c24; padding: 15px; border-radius: 6px; margin-bottom: 20px; border: 1px solid #f5c6cb; }
        .login-link { text-align: center; margin-top: 20px; font-size: 14px; }
        .login-link a { color: #667eea; text-decoration: none; font-weight: bold; }
    </style>
</head>
<body>
    <div class="container">
        <h2>Reset Password</h2>
        <p class="subtitle">Enter your new credentials below</p>

        <?php if (!empty($error)): ?>
            <div class="error">
                <strong>Oops!</strong> <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($success)): ?>
            <div class="success">
                <?php echo htmlspecialchars($success); ?>
            </div>
            <div class="login-link">
                <p>Redirecting to login in 3 seconds...</p>
                <script>
                    setTimeout(function() {
                        window.location.href = 'index.php';
                    }, 3000);
                </script>
                <p>Or <a href="index.php">click here to log in</a></p>
            </div>
        <?php else: ?>
            <?php if (empty($error)): ?>
            <form method="POST" action="reset_password.php?token=<?php echo urlencode($token); ?>">
                <label for="password">New Password</label>
                <input type="password" id="password" name="password" placeholder="At least 6 characters" required>

                <label for="confirm_password">Confirm Password</label>
                <input type="password" id="confirm_password" name="confirm_password" placeholder="Repeat password" required>

                <button type="submit">Update Password</button>
            </form>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</body>
</html>