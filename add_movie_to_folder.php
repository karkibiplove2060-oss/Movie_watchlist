<?php
require_once 'includes/auth.php';
$user_id = requireAuth();
require_once 'dbconnect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Handle both lowercase and uppercase variations
    $folder_id = $_POST['FolderID'] ?? $_POST['folder_id'] ?? null;
    $movie_id  = $_POST['movie_id'] ?? null;

    if ($folder_id && $movie_id) {
        try {
            // Check if already exists
            $check = $pdo->prepare("SELECT COUNT(*) FROM folder_movies WHERE FolderID = ? AND movie_id = ?");
            $check->execute([$folder_id, $movie_id]);
            $exists = $check->fetchColumn();

            if (!$exists) {
                // Insert new record
                $insert = $pdo->prepare("INSERT INTO folder_movies (FolderID, movie_id) VALUES (?, ?)");
                $insert->execute([$folder_id, $movie_id]);
                $_SESSION['success'] = "Movie added to folder successfully!";
            } else {
                $_SESSION['info'] = "Movie is already in this folder.";
            }

        } catch (PDOException $e) {
            $_SESSION['error'] = "Database error: " . $e->getMessage();
        }
    } else {
        $_SESSION['error'] = "Missing folder or movie information.";
    }

    // Redirect back to folder
    header("Location: view_folder.php?id=" . urlencode($folder_id));
    exit;
}
?>