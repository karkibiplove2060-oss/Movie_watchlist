<?php
require_once 'includes/auth.php';
$user_id= requireAuth();
require_once 'dbconnect.php';

// Checking if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Making sure the watchlist ID is provided
if (!isset($_GET['id'])) {
    die("Watchlist not found.");
}

$watchlist_id = intval($_GET['id']);

// Getting watchlist info for this user only
$wl_stmt = $pdo->prepare("SELECT * FROM watchlists WHERE watchlist_id = ? AND user_id = ?");
$wl_stmt->execute([$watchlist_id, $user_id]);
$watchlist = $wl_stmt->fetch(PDO::FETCH_ASSOC);

// Checking if watchlist exists and belongs to the current user
if (!$watchlist) {
    // If not, stop the page so user cannot open someone else's watchlist
    die("Watchlist not found or unauthorized.");
}

// Getting movies added to this watchlist
$movie_stmt = $pdo->prepare("
    SELECT m.movie_id, m.title, m.genre, m.release_year, m.poster
    FROM watchlist_item wi
    JOIN movies m ON wi.movie_id = m.movie_id
    WHERE wi.watchlist_id = ?
    ORDER BY wi.added_at DESC
");
$movie_stmt->execute([$watchlist_id]);
$movies = $movie_stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars($watchlist['name']); ?></title>
    <link rel="stylesheet" href="style1.css">

    <style>
        .watchlist-header {
            text-align: center;
            margin-top: 40px;
            color: white;
        }

        .btn-add-movie {
            background: #ff4b4b;
            padding: 12px 24px;
            border-radius: 30px;
            border: none;
            color: white;
            font-size: 16px;
            cursor: pointer;
            margin-top: 10px;
        }

        .movie-list {
            width: 60%;
            margin: 40px auto;
            color: white;
        }

        .movie-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 14px 20px;
            background: #112233;
            border-radius: 12px;
            margin-bottom: 12px;
        }

        .menu-btn {
            background: none;
            border: none;
            color: white;
            font-size: 22px;
            cursor: pointer;
        }

        .menu-box {
            display: none;
            position: absolute;
            background: #1c1c1c;
            padding: 10px;
            border-radius: 8px;
        }

        .menu-box a {
            display: block;
            padding: 6px 10px;
            color: white;
            text-decoration: none;
        }

        .menu-box a:hover {
            background: #333;
        }
    </style>
</head>
<body>

<!-- NAVBAR -->
<nav class="navbar">
    <div class="nav-left">
        <a href="dashboard.php" class="nav-link">Home</a>
        <a href="your_categories.php" class="nav-link">Your Folders</a>
        <a href="watchlists.php" class="nav-link active">Watchlists</a>
    </div>
</nav>

<!-- Watchlist title + date -->
<div class="watchlist-header">
    <h1><?php echo htmlspecialchars($watchlist['name']); ?></h1>
    <p>Planned Date: <?php echo htmlspecialchars($watchlist['planned_date']); ?></p>

    <!-- Button to add new movie into this watchlist -->
    <button class="btn-add-movie" function openAddMoviePopup(id) {
    window.location.href = "add_movie_to_watchlist.php?id=" + id;
}

            onclick="openAddMoviePopup(<?php echo $watchlist_id; ?>)">
        + Add Movie to Watchlist
        
    </button>
    
</div>

<!-- Movie list section -->
<div class="movie-list">

    <?php if (empty($movies)): ?>
        <!-- If no movies in this list -->
        <p style="text-align:center; margin-top:20px; font-size:20px;">
            No movies added yet.
        </p>
    <?php else: ?>

        <?php foreach ($movies as $m): ?>
            <!-- Showing each movie -->
            <div class="movie-item">

                <div>
                    <!-- Movie name -->
                    <strong><?php echo htmlspecialchars($m['title']); ?></strong><br>
                    <!-- Genre and year -->
                    <small><?php echo $m['genre'] . " | " . $m['release_year']; ?></small>
                </div>

                <!-- Three-dot menu container -->
                <div style="position:relative;">
                    <button class="menu-btn" onclick="toggleMenu(this)">⋮</button>

                    <!-- Menu for removing movie -->
                    <div class="menu-box">
                        <a href="remove_from_watchlist.php?watchlist_id=<?php echo $watchlist_id; ?>&movie_id=<?php echo $m['movie_id']; ?>">
                            Remove
                        </a>
                    </div>
                </div>

            </div>
        <?php endforeach; ?>

    <?php endif; ?>
</div>

<script>
    // Opening and closing the small remove menu
    function toggleMenu(btn) {
        const menu = btn.nextElementSibling;
        menu.style.display = (menu.style.display === "block") ? "none" : "block";
    }

    // Redirecting to page where user chooses a movie to add
    function openAddMoviePopup(id) {
        window.location.href = "add_movie_to_watchlist.php?id=" + id;
    }
</script>

</body>
</html>
