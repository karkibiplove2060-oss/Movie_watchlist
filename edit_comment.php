<?php
session_start();
require_once 'dbconnect.php';

// Set JSON header
header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

// Only handle POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

// Get and validate input
$comment_id = isset($_POST['comment_id']) ? (int)$_POST['comment_id'] : 0;
$comment_text = isset($_POST['comment_text']) ? trim($_POST['comment_text']) : '';
$rating = isset($_POST['rating']) ? $_POST['rating'] : null;

// Convert rating to float if provided
if (!empty($rating)) {
    $rating = (float)$rating;
    // Validate rating range
    if ($rating < 0.5 || $rating > 5.0) {
        echo json_encode(['success' => false, 'message' => 'Rating must be between 0.5 and 5.0']);
        exit;
    }
}

$user_id = $_SESSION['user_id'];

// Validation
$errors = [];

if ($comment_id <= 0) {
    $errors[] = 'Invalid comment ID';
}

if (empty($comment_text)) {
    $errors[] = 'Comment text is required';
}

if (strlen($comment_text) > 1000) {
    $errors[] = 'Comment cannot exceed 1000 characters';
}

// If there are errors, return them
if (!empty($errors)) {
    echo json_encode(['success' => false, 'message' => implode(', ', $errors)]);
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
        echo json_encode(['success' => false, 'message' => 'You can only edit your own comments']);
        exit;
    }
    
    // Update the comment
    $update_stmt = $pdo->prepare("UPDATE movie_comments SET comment_text = ?, rating = ?, updated_at = CURRENT_TIMESTAMP WHERE comment_id = ?");
    $update_stmt->execute([$comment_text, $rating, $comment_id]);
    
    // Get the updated comment with username
    $comment_stmt = $pdo->prepare("SELECT mc.*, u.username FROM movie_comments mc JOIN users u ON mc.user_id = u.user_id WHERE mc.comment_id = ?");
    $comment_stmt->execute([$comment_id]);
    $updated_comment = $comment_stmt->fetch(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true, 
        'message' => 'Comment updated successfully',
        'comment' => $updated_comment
    ]);
    
} catch (PDOException $e) {
    error_log("Edit comment error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to update comment: ' . $e->getMessage()]);
}
?>