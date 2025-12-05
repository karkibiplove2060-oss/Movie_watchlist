<?php

require_once 'includes/auth.php';  // ← LOAD FIRST
$user_id = requireAuth();          // ← CALL SECOND  
require_once 'dbconnect.php'; 

$user_id = $_SESSION['user_id'] ?? 1;
$movie_id = $_GET['movie_id'] ?? null;
$folder_id = $_GET['folder_id'] ?? null;

if ($movie_id && $folder_id) {
    try {
        // Verify the folder belongs to the user
        $check_stmt = $pdo->prepare("SELECT * FROM folders WHERE FolderID = ? AND user_id = ?");
        $check_stmt->execute([$folder_id, $user_id]);
        $folder = $check_stmt->fetch();
        
        if ($folder) {
            $delete_stmt = $pdo->prepare("DELETE FROM folder_movies WHERE folder_id = ? AND movie_id = ?");
            $delete_stmt->execute([$folder_id, $movie_id]);
        }
    } catch (PDOException $e) {
        // Handle error
    }
}

header("Location: view_folder.php?id=" . urlencode($folder_id));
exit;
?>