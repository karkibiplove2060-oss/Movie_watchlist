<?php

require_once 'includes/auth.php';  // ← LOAD FIRST
$user_id = requireAuth();          // ← CALL SECOND  
require_once 'dbconnect.php';
require_once 'validation.php'; 


// 🧩 1. Protect the page (login required)
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$movie_id = $_GET['id'] ?? null;

if (!$movie_id) {
    die("<p style='color:red;text-align:center;'>❌ Invalid request — no movie selected.</p>");
}

// 🧩 2. Fetch movie from DB
$stmt = $pdo->prepare("SELECT * FROM movies WHERE movie_id = ? AND user_id = ?");
$stmt->execute([$movie_id, $user_id]);
$movie = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$movie) {
    die("<p style='color:red;text-align:center;'>⚠️ Movie not found or you don't have permission to edit it.</p>");
}

// 🧩 3. Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = clean_input($_POST['title'] ?? '');
    $genre = clean_input($_POST['genre'] ?? '');
    $year = clean_input($_POST['release_year'] ?? '');
    $posterPath = $movie['poster']; // default = old poster

    // ✅ Validation
    if (empty($title) || empty($genre) || empty($year)) {
        set_flash("All fields are required.");
    }

    if (!validate_year($year)) {
        set_flash(" Invalid year format. Use YYYY.");
    }

    // ✅ Prevent duplicate (same title by same user, excluding this movie)
    $dupCheck = $pdo->prepare("SELECT COUNT(*) FROM movies WHERE LOWER(TRIM(title)) = LOWER(TRIM(?)) AND user_id = ? AND movie_id != ?");
    $dupCheck->execute([$title, $user_id, $movie_id]);
    if ($dupCheck->fetchColumn() > 0) {
        set_flash(" Another movie with this title already exists!");
    }

    // ✅ Handle new poster upload (optional)
    if (!empty($_FILES['poster']['name'])) {
        if (!validate_poster($_FILES['poster'])) {
            set_flash(" Invalid poster file. Only JPG, PNG, WEBP under 3MB allowed.");
        }

        $newPoster = save_poster($_FILES['poster']);
        if ($newPoster) {
            $posterPath = $newPoster;
        }
    }

    // ✅ Update DB record
    $update = $pdo->prepare("UPDATE movies SET title = ?, genre = ?, release_year = ?, poster = ? WHERE movie_id = ? AND user_id = ?");
    $update->execute([$title, $genre, $year, $posterPath, $movie_id, $user_id]);

    set_flash(" Movie updated successfully!");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Edit Movie - <?= htmlspecialchars($movie['title']); ?></title>
  <link rel="stylesheet" href="edit_movie.css">
</head>
<body>

<nav class="navbar">
  <div class="nav-left">
    <a href="dashboard.php" class="nav-link"> Home</a>
    <a href="your_categories.php" class="nav-link">📂 Your Folders</a>
  </div>
  <div class="nav-right">
    <a href="logout.php" class="nav-link">Logout</a>
  </div>
</nav>

<section class="edit-section">
  <h2>Edit Movie: <?= htmlspecialchars($movie['title']); ?></h2>

  <form action="edit_movie.php?id=<?= $movie['movie_id']; ?>" method="POST" enctype="multipart/form-data" class="edit-form">
    <label>Title:</label>
    <input type="text" name="title" value="<?= htmlspecialchars($movie['title']); ?>" required>

    <label>Genre:</label>
    <input type="text" name="genre" value="<?= htmlspecialchars($movie['genre']); ?>" required>

    <label>Release Year:</label>
    <input type="number" name="release_year" value="<?= htmlspecialchars($movie['release_year']); ?>" required>

    <label>Current Poster:</label><br>
    <img src="<?= htmlspecialchars($movie['poster']); ?>" alt="Poster" style="width:120px;border-radius:8px;margin:10px 0;"><br>

    <label>Upload New Poster (optional):</label>
    <input type="file" name="poster" accept=".jpg,.jpeg,.png,.webp">

    <div class="form-buttons">
      <button type="submit" class="save-btn"> Save Changes</button>
      <a href="dashboard.php" class="cancel-btn">❌ Cancel</a>
    </div>
  </form>
</section>

</body>
</html>
