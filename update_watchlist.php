<?php
require_once 'includes/auth.php';
$user_id= requireAuth();

require_once 'dbconnect.php';


$watchlist_id = $_POST['watchlist_id'];
$name = trim($_POST['name']);
$date = trim($_POST['planned_date']);

$stmt = $pdo->prepare("
    UPDATE watchlists SET name = ?, planned_date = ? 
    WHERE watchlist_id = ? AND user_id = ?
");
$stmt->execute([$name, $date, $watchlist_id, $user_id]);

header("Location: watchlists.php?updated=1");
exit;
