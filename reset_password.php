<?php
session_start();
require_once 'dbconnect.php';

// Check if user has passed security verification
if (!isset($_SESSION['security_verified']) || !$_SESSION['security_verified'] || !isset($_SESSION['reset_email'])) {
    header("Location: forgot-password-init.php?message=Please complete security verification first&status=error");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    $errors = [];
    
    // Validate password
    if (empty($new_password)) {
        $errors[] = "New password is required";
    } elseif (strlen($new_password) < 6) {
        $errors[] = "Password must be at least 6 characters";
    }
    
    if ($new_password !== $confirm_password) {
        $errors[] = "Passwords do not match";
    }
    
    if (empty($errors)) {
        try {
            // Hash new password
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            
            // Update user's password in database
            $update_stmt = $pdo->prepare("UPDATE users SET password = ? WHERE email = ?");
            $update_stmt->execute([$hashed_password, $_SESSION['reset_email']]);
            
            // Clear all reset sessions
            unset($_SESSION['security_verified']);
            unset($_SESSION['reset_email']);
            unset($_SESSION['reset_questions']);
            unset($_SESSION['reset_user_id']);
            
            // Redirect to login with success message
            header("Location: login.php?message=Password reset successfully! Please login with your new password&status=success");
            exit;
            
        } catch (PDOException $e) {
            $errors[] = "Database error: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - Power Rangers Movie Watchlist</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <div class="form-section">
            <h2>Reset Your Password</h2>
            <p class="form-subtitle">Enter your new password</p>
            
            <?php if (!empty($errors)): ?>
                <div class="message error">
                    <?php foreach ($errors as $error): ?>
                        ❌ <?php echo htmlspecialchars($error); ?><br>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            
            <form method="POST">
                <div class="form-group">
                    <label for="new_password">New Password</label>
                    <input type="password" id="new_password" name="new_password" 
                           placeholder="Enter new password (min 6 characters)" 
                           required minlength="6">
                </div>
                
                <div class="form-group">
                    <label for="confirm_password">Confirm New Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" 
                           placeholder="Confirm your new password" 
                           required>
                </div>
                
                <button type="submit" class="btn">Reset Password</button>
            </form>
            
            <div class="login-link">
                <a href="login.php">Back to Login</a>
            </div>
        </div>
    </div>
</body>
</html>