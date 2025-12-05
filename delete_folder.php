<?php
require_once 'includes/auth.php';
$user_id=requireAuth();
require_once 'dbconnect.php';


$UserID = $_SESSION['UserId'] ?? 1;
$id = $_GET['id'] ?? null;

if ($id) {
    $stmt = $pdo->prepare("DELETE FROM folders WHERE FolderID = ? AND user_id = ?");
    $stmt->execute([$id, $user_id]);
}

// Redirect back to folders page
header("Location: your_categories.php");
exit;
?>
