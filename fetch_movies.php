<?php
session_start();
require_once 'dbconnect.php';

if (!isset($_SESSION['user_id'])) {
    echo "<p style='color:#bbb;text-align:center;'>Please log in to view movies.</p>";
    exit;
}

$user_id = $_SESSION['user_id'];
$search = $_GET['search'] ?? '';
$genre = $_GET['genre'] ?? '';
$year = $_GET['year'] ?? '';

// Build query
$where = ["m.user_id = ?"];
$params = [$user_id];

if ($search) {
    $where[] = "m.title LIKE ?";
    $params[] = "%$search%";
}

if ($genre) {
    $where[] = "m.genre = ?";
    $params[] = $genre;
}

if ($year) {
    $where[] = "m.release_year = ?";
    $params[] = $year;
}

// FIXED: Use subquery for accurate comment counting
$sql = "SELECT m.*, 
               (SELECT COUNT(*) FROM movie_comments mc WHERE mc.movie_id = m.movie_id) as comments_count 
        FROM movies m 
        WHERE " . implode(" AND ", $where) . " 
        ORDER BY m.created_at DESC";
        
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$movies = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (!$movies) {
    echo "<p style='color:#bbb;text-align:center;'>No movies found matching your criteria.</p>";
    exit;
}

foreach ($movies as $m) {
    $posterPath = 'assets/no-poster.png';
    $poster = $m['poster'] ?? '';
    
    if (!empty($poster)) {
        if (!str_starts_with($poster, 'uploads/')) {
            $poster = 'uploads/' . $poster;
        }
        if (file_exists($poster)) {
            $posterPath = $poster;
        }
    }

    // Debug: log the comment count to check if it's working
    error_log("Movie: {$m['title']} - Comment Count: {$m['comments_count']}");
    
    $commentCount = $m['comments_count'] > 0 ? "<span class='comments-count'>{$m['comments_count']}</span>" : "";
    
    echo "
    <div class='movie-card'>
        <button class='comments-toggle' data-movie-id='{$m['movie_id']}' data-movie-title='" . htmlspecialchars($m['title'], ENT_QUOTES) . "'>
            💬
            {$commentCount}
        </button>
        <img src='{$posterPath}' alt='" . htmlspecialchars($m['title']) . " Poster'>
        <h3>" . htmlspecialchars($m['title']) . "</h3>
        <p>" . htmlspecialchars($m['genre']) . " | " . htmlspecialchars($m['release_year']) . "</p>
        <div class='movie-actions'>
            <a href='edit_movie.php?id=" . $m['movie_id'] . "' class='edit-btn'>Edit</a>
            <a href='#' class='delete-btn' onclick='openDeleteModal(" . $m['movie_id'] . ")'>Delete</a>
        </div>
    </div>";
}

?>