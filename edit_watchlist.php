<?php
require_once 'includes/auth.php';
$user_id= requireAuth();

require_once "dbconnect.php";

if (!isset($_SESSION['user_id'])) {
    die("Not logged in.");
}

$user_id = $_SESSION['user_id'];
$watchlist_id = $_GET['id'];

// Fetch watchlist
$stmt = $pdo->prepare("SELECT * FROM watchlists WHERE watchlist_id = ? AND user_id = ?");
$stmt->execute([$watchlist_id, $user_id]);
$watchlist = $stmt->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html>
<head>
    <link rel="stylesheet" href="style1.css">
    <title>Edit Watchlist</title>
</head>
<body>

<section class="dashboard-header">
    <h1>Edit Watchlist</h1>
</section>

<form action="update_watchlist.php" method="POST" class="popup-content" style="max-width:400px; margin:auto;">
    <input type="hidden" name="watchlist_id" value="<?php echo $watchlist_id; ?>">

    <label>Name:</label>
    <input type="text" name="name" value="<?php echo htmlspecialchars($watchlists['name']); ?>" required>

    <label>Planned Date:</label>
    <input type="date" name="planned_date" value="<?php echo $watchlists['planned_date']; ?>" required>

    <button type="submit" class="btn-red">Save</button>
</form>

</body>
</html>
