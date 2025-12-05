<?php
session_start();
require_once 'dbconnect.php';

header('Content-Type: application/json');

// Enable detailed error logging
error_log("=== ADD COMMENT REQUEST ===");
error_log("POST data: " . print_r($_POST, true));
error_log("SESSION user_id: " . ($_SESSION['user_id'] ?? 'not set'));

if (!isset($_SESSION['user_id'])) {
    error_log("User not logged in");
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    error_log("Invalid request method: " . $_SERVER['REQUEST_METHOD']);
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

// Get and validate input
$movie_id = isset($_POST['movie_id']) ? (int)$_POST['movie_id'] : 0;
$comment_text = isset($_POST['comment_text']) ? trim($_POST['comment_text']) : '';
$rating = isset($_POST['rating']) ? $_POST['rating'] : null;

error_log("Received - movie_id: $movie_id, comment_text: '$comment_text', rating: " . ($rating ?? 'null'));

// Convert rating to float if provided
if (!empty($rating) && $rating !== 'null') {
    $rating = (float)$rating;
    // Validate rating range
    if ($rating < 0.5 || $rating > 5.0) {
        error_log("Invalid rating: $rating");
        echo json_encode(['success' => false, 'message' => 'Rating must be between 0.5 and 5.0']);
        exit;
    }
}

$user_id = $_SESSION['user_id'];

// Validation
$errors = [];

if ($movie_id <= 0) {
    $errors[] = 'Invalid movie ID';
    error_log("Invalid movie ID: $movie_id");
}

if (empty($comment_text)) {
    $errors[] = 'Comment text is required';
    error_log("Empty comment text received");
}

if (strlen($comment_text) > 1000) {
    $errors[] = 'Comment cannot exceed 1000 characters';
    error_log("Comment too long: " . strlen($comment_text));
}

// Check if movie exists and belongs to user
try {
    $movie_check = $pdo->prepare("SELECT movie_id FROM movies WHERE movie_id = ? AND user_id = ?");
    $movie_check->execute([$movie_id, $user_id]);
    if (!$movie_check->fetch()) {
        $errors[] = 'Movie not found or access denied';
        error_log("Movie not found or access denied: movie_id=$movie_id, user_id=$user_id");
    }
} catch (PDOException $e) {
    error_log("Movie check error: " . $e->getMessage());
    $errors[] = 'Database error';
}

// If there are errors, return them
if (!empty($errors)) {
    error_log("Validation errors: " . implode(', ', $errors));
    echo json_encode(['success' => false, 'message' => implode(', ', $errors)]);
    exit;
}

// Insert the comment
try {
    error_log("Attempting to insert comment...");
    
    $stmt = $pdo->prepare("INSERT INTO movie_comments (movie_id, user_id, comment_text, rating) VALUES (?, ?, ?, ?)");
    $result = $stmt->execute([$movie_id, $user_id, $comment_text, $rating]);
    
    error_log("Insert result: " . ($result ? 'success' : 'failed'));
    
    if ($result) {
        $new_comment_id = $pdo->lastInsertId();
        error_log("New comment ID: $new_comment_id");
        
        // Get the newly created comment with username
        $comment_stmt = $pdo->prepare("SELECT mc.*, u.username FROM movie_comments mc JOIN users u ON mc.user_id = u.user_id WHERE mc.comment_id = ?");
        $comment_stmt->execute([$new_comment_id]);
        $new_comment = $comment_stmt->fetch(PDO::FETCH_ASSOC);
        
        error_log("Comment added successfully: " . print_r($new_comment, true));
        
        echo json_encode([
            'success' => true, 
            'message' => 'Comment added successfully',
            'comment' => $new_comment, 
            'movie_id' => $movie_id 

        ]);
    } else {
        error_log("Insert failed without exception");
        echo json_encode(['success' => false, 'message' => 'Failed to add comment']);
    }
    
} catch (PDOException $e) {
    error_log("Add comment error: " . $e->getMessage());
    error_log("Error code: " . $e->getCode());
    echo json_encode(['success' => false, 'message' => 'Failed to add comment: Database error']);
}
?>