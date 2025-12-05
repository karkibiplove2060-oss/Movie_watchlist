<?php


require_once 'includes/auth.php';  // ← LOAD FIRST
$user_id = requireAuth();          // ← CALL SECOND  
require_once 'dbconnect.php'; 

$user_id = $_SESSION['user_id'] ;
$movie_id = $_GET['id'] ?? null;

if (!$movie_id) {
    die("Invalid movie ID");
}

// Fetch poster file path first
$stmt = $pdo->prepare("SELECT Poster FROM movies WHERE movie_id = ? AND user_id = ?");
$stmt->execute([$movie_id, $user_id]);
$movie = $stmt->fetch(PDO::FETCH_ASSOC);

if ($movie) {
    $posterPath = __DIR__ . '/' . $movie['Poster'];
    if (file_exists($posterPath)) {
        unlink($posterPath); // delete poster file
    }

    // Delete movie from DB
    $delete = $pdo->prepare("DELETE FROM movies WHERE movie_id = ? AND user_id = ?");
    $delete->execute([$movie_id, $user_id]);
}

header("Location: dashboard.php?deleted=1");
exit;
?>
