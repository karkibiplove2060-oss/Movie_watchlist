<?php
require_once 'dbconnect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    
    if (empty($email)) {
        header("Location: forgot-password-init.php?message=Email is required&status=error");
        exit;
    }
    
    try {
        // Check if user exists
        $stmt = $pdo->prepare("SELECT user_id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if ($user) {
            // Store email in session
            session_start();
            $_SESSION['reset_email'] = $email;
            
            header("Location: security-questions-verify.php");
            exit;
        } else {
            header("Location: forgot-password-init.php?message=Email not found&status=error");
            exit;
        }
    } catch (PDOException $e) {
        header("Location: forgot-password-init.php?message=System error&status=error");
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - Power Rangers Movie Watchlist</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <div class="form-section">
            <h2>Forgot Your Password?</h2>
            <p class="form-subtitle">Enter your email and answer security questions to access your account</p>
            
            <?php if (isset($_GET['message'])): ?>
                <div class="message <?php echo $_GET['status'] ?? ''; ?>">
                    <?php echo htmlspecialchars($_GET['message']); ?>
                </div>
            <?php endif; ?>
            
            <form method="POST">
                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" placeholder="Enter your registered email" required>
                </div>
                
                <button type="submit" class="btn">Continue to Security Questions</button>
            </form>
            
            <div class="login-link">
                Remember your password? <a href="login.php">Back to Login</a>
            </div>
        </div>
    </div>
</body>
</html>