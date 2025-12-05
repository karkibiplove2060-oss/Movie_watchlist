<?php
session_start();
require_once 'dbconnect.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$comment_id = isset($_POST['comment_id']) ? (int)$_POST['comment_id'] : 0;
$user_id = $_SESSION['user_id'];

if ($comment_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid comment ID']);
    exit;
}

try {
    // Verify comment ownership
    $check_stmt = $pdo->prepare("SELECT user_id FROM movie_comments WHERE comment_id = ?");
    $check_stmt->execute([$comment_id]);
    $comment = $check_stmt->fetch();
    
    if (!$comment) {
        echo json_encode(['success' => false, 'message' => 'Comment not found']);
        exit;
    }
    
    if ($comment['user_id'] != $user_id) {
        echo json_encode(['success' => false, 'message' => 'You can only delete your own comments']);
        exit;
    }
    
    // Delete the comment
    $delete_stmt = $pdo->prepare("DELETE FROM movie_comments WHERE comment_id = ?");
    $delete_stmt->execute([$comment_id]);
    
    echo json_encode(['success' => true, 'message' => 'Comment deleted successfully']);
    
} catch (PDOException $e) {
    error_log("Delete comment error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to delete comment']);
}
?>