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

// watchlist id check
if (!isset($_GET['id'])) {
    die("No watchlist selected.");
}

$watchlist_id = intval($_GET['id']);

// fetching movies
$movie_stmt = $pdo->prepare("SELECT movie_id, title, genre, release_year FROM movies WHERE user_id = ?");
$movie_stmt->execute([$user_id]);
$movies = $movie_stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Add Movie to Watchlist</title>
    <link rel="stylesheet" href="style1.css">

    <style>
        body {
            color: white;
        }
        .movie-container {
            width: 55%;
            margin: 40px auto;
            background: #0f1c2e;
            padding: 25px;
            border-radius: 15px;
        }
        .search-bar {
            margin-bottom: 15px;
        }
        .search-bar input {
            width: 100%;
            padding: 12px;
            border-radius: 10px;
            border: none;
            outline: none;
            margin-bottom: 15px;
        }
        .filter-bar select {
            width: 100%;
            padding: 12px;
            border-radius: 10px;
            border: none;
            outline: none;
            margin-bottom: 15px;
        }
        .movie-item {
            background: #112233;
            padding: 12px;
            border-radius: 12px;
            margin-bottom: 10px;
            cursor: pointer;
        }
        .movie-item:hover {
            background: #1a2f4d;
        }
    </style>
</head>
<body>

<nav class="navbar">
    <div class="nav-left">
        <a href="dashboard.php" class="nav-link">Home</a>
        <a href="watchlists.php" class="nav-link">Watchlists</a>
    </div>
</nav>

<section class="dashboard-header">
    <h1>Select a Movie</h1>
    <p>Search and filter to add a movie to your watchlist.</p>
</section>

<div class="movie-container">

    <!-- search input -->
    <div class="search-bar">
        <input type="text" id="searchMovie" placeholder="Search by name...">
    </div>

    <!-- filter movie by genre -->
    <div class="filter-bar">
        <select id="genreFilter">
            <option value="">All Genres</option>
            <option value="Action">Action</option>
            <option value="Drama">Drama</option>
            <option value="Comedy">Comedy</option>
            <option value="Romance">Romance</option>
            <option value="Horror">Horror</option>
            <option value="Adventure">Adventure</option>
        </select>
    </div>

    <!-- list of movies -->
    <div id="movieList">

        <?php foreach ($movies as $m): ?>
            <div class="movie-item"
                data-title="<?php echo strtolower($m['title']); ?>"
                data-genre="<?php echo strtolower($m['genre']); ?>"
                onclick="addMovie(<?php echo $watchlist_id; ?>, <?php echo $m['movie_id']; ?>)">

                <strong><?php echo htmlspecialchars($m['title']); ?></strong>
                <br>
                <small><?php echo htmlspecialchars($m['genre']); ?> | <?php echo $m['release_year']; ?></small>

            </div>
        <?php endforeach; ?>

    </div>

</div>

<script>
    // searching movie by title
    document.getElementById('searchMovie').addEventListener('keyup', function() {
        let keyword = this.value.toLowerCase();
        let movies = document.querySelectorAll('.movie-item');

        movies.forEach(movie => {
            let title = movie.dataset.title;
            movie.style.display = title.includes(keyword) ? 'block' : 'none';
        });
    });

    // filtering by genre
    document.getElementById('genreFilter').addEventListener('change', function() {
        let genre = this.value.toLowerCase();
        let movies = document.querySelectorAll('.movie-item');

        movies.forEach(movie => {
            let movieGenre = movie.dataset.genre;
            movie.style.display = (genre === "" || genre === movieGenre) ? 'block' : 'none';
        });
    });

    // clicking a movie adds it to the watchlist
    function addMovie(watchlistId, movieId) {
        window.location.href =
            "store_watchlist_item.php?watchlist_id=" + watchlistId + "&movie_id=" + movieId;
    }
</script>

</body>
</html>
