<?php
require_once 'includes/auth.php';
$user_id= requireAuth();

require_once 'dbconnect.php';

// checking login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// reading URL values
$watchlist_id = isset($_GET['watchlist_id']) ? intval($_GET['watchlist_id']) : 0;
$movie_id     = isset($_GET['movie_id']) ? intval($_GET['movie_id']) : 0;

// basic validation
if ($watchlist_id <= 0 || $movie_id <= 0) {
    die("Invalid request.");
}

try {
    // delete entry from correct table
    $stmt = $pdo->prepare("
        DELETE FROM watchlist_item
        WHERE watchlist_id = ? AND movie_id = ?
    ");
    $stmt->execute([$watchlist_id, $movie_id]);

    // redirect with success flag
    header("Location: view_watchlist.php?id=$watchlist_id&removed=1");
    exit;

} catch (PDOException $e) {
    echo "Error removing movie: " . $e->getMessage();
    exit;
}
