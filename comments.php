<?php
session_start();
require_once 'dbconnect.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

if (isset($_GET['action']) && $_GET['action'] === 'get_comments') {
    $movie_id = isset($_GET['movie_id']) ? (int)$_GET['movie_id'] : 0;
    
    if ($movie_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid movie ID']);
        exit;
    }
    
    try {
        $search = isset($_GET['search']) ? trim($_GET['search']) : '';
        $rating_filter = isset($_GET['filter_rating']) ? $_GET['filter_rating'] : '';
        
        // Build query with rating support
        $sql = "SELECT mc.*, u.username FROM movie_comments mc 
                JOIN users u ON mc.user_id = u.user_id 
                WHERE mc.movie_id = ?";
        $params = [$movie_id];
        
        if (!empty($search)) {
            $sql .= " AND mc.comment_text LIKE ?";
            $params[] = "%$search%";
        }
        
        // Add rating filter
        if (!empty($rating_filter) && $rating_filter !== 'all') {
            $sql .= " AND mc.rating = ?";
            $params[] = (float)$rating_filter;
        }
        
        $sql .= " ORDER BY mc.created_at DESC";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $comments = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Get rating statistics
        $rating_stmt = $pdo->prepare("SELECT 
                AVG(rating) as avg_rating, 
                COUNT(*) as total_comments,
                COUNT(rating) as total_ratings
            FROM movie_comments 
            WHERE movie_id = ?");
        $rating_stmt->execute([$movie_id]);
        $rating_info = $rating_stmt->fetch();
        
        echo json_encode([
            'success' => true, 
            'comments' => $comments,
            'rating_info' => $rating_info
        ]);
        
    } catch (PDOException $e) {
        error_log("Database error in get_comments: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Database error']);
    }
    exit;
}

echo json_encode(['success' => false, 'message' => 'Invalid action']);
?>