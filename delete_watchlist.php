<?php
require_once 'includes/auth.php';
$user_id= requireAuth();
session_start();
require_once "dbconnect.php";

if (!isset($_SESSION['user_id'])) {
    die("Not logged in");
}

$user_id = $_SESSION['user_id'];
$watchlist_id = $_GET['id'];

// delete items inside it
$pdo->prepare("DELETE FROM watchlist_item WHERE watchlist_id = ?")
    ->execute([$watchlist_id]);

// delete the watchlist itself
$pdo->prepare("DELETE FROM watchlists WHERE watchlist_id = ? AND user_id = ?")
    ->execute([$watchlist_id, $user_id]);

header("Location: watchlists.php?deleted=1");
exit;
