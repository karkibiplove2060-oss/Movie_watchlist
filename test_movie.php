<?php
session_start();
require_once 'dbconnect.php';

$user_id = 1; // Change to your user ID

$stmt = $pdo->prepare("SELECT * FROM movies WHERE user_id = ?");
$stmt->execute([$user_id]);
$movies = $stmt->fetchAll();

echo "Found " . count($movies) . " movies";
foreach($movies as $movie) {
    echo "<br> - " . $movie['title'];
}
?>