<?php
require_once'includes/auth.php';
$user_id=requireAuth();
require_once 'dbconnect.php'; 
require_once 'validation.php';



if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = clean_input($_POST['title']);
    $genre = clean_input($_POST['genre']);
    $release_year = clean_input($_POST['release_year']);
    
    $errors = [];
    
    // Validation
    if (empty($title)) $errors[] = "Title is required";
    if (empty($genre)) $errors[] = "Genre is required";
    if (!validate_year($release_year)) $errors[] = "Invalid release year";
    
    // Handle poster upload
    $posterPath = null;
    if (isset($_FILES['poster']) && $_FILES['poster']['error'] === UPLOAD_ERR_OK) {
        if (validate_poster($_FILES['poster'])) {
            $posterPath = save_poster($_FILES['poster']);
            if (!$posterPath) {
                $errors[] = "Failed to upload poster";
            }
        } else {
            $errors[] = "Invalid poster file (max 3MB, JPG/PNG/WEBP only)";
        }
    }
    
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO movies (user_id, title, genre, release_year, poster) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$user_id, $title, $genre, $release_year, $posterPath]);
            
            header("Location: dashboard.php?success=1");
            exit;
        } catch (PDOException $e) {
            error_log("Database error: " . $e->getMessage());
            header("Location: dashboard.php?error=database");
            exit;
        }
    } else {
        $_SESSION['form_errors'] = $errors;
        header("Location: dashboard.php");
        exit;
    }
}
?>