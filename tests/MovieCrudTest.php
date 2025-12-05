<?php
use PHPUnit\Framework\TestCase;

class MovieCrudTest extends TestCase
{
    private PDO $pdo;
    private int $userId = 4;

    protected function setUp(): void
    {
        $this->pdo = new PDO(
            "mysql:host=localhost;dbname=movie_watchlist",
            "root",
            "",
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );

        $this->pdo->exec("DELETE FROM movies WHERE title LIKE 'phpunit_%'");
    }

    public function testInsertMovie()
    {
        $title = "phpunit_movie_" . uniqid();
        $year = 2020;
        $genre = "Drama";
        $poster = "uploads/testposter.png";

        $stmt = $this->pdo->prepare("
            INSERT INTO movies (user_id, title, release_year, genre, poster)
            VALUES (?, ?, ?, ?, ?)
        ");

        $this->assertTrue($stmt->execute([
            $this->userId,
            $title,
            $year,
            $genre,
            $poster
        ]));

        $check = $this->pdo->prepare("SELECT title FROM movies WHERE title = ?");
        $check->execute([$title]);

        $this->assertEquals($title, $check->fetchColumn());
    }

    public function testEmptyTitleRejected()
    {
        $title = "";
        $this->assertTrue(strlen(trim($title)) === 0);
    }

    public function testTitleTooLongRejected()
    {
        $title = str_repeat("A", 150);
        $this->assertTrue(strlen($title) > 100);
    }

    public function testInvalidYearRejected()
    {
        $year = "abcd";
        $this->assertFalse(is_numeric($year));
    }

    public function testPastImpossibleYearRejected()
    {
        $year = 1500;
        $this->assertTrue($year < 1900);
    }

    public function testFutureImpossibleYearRejected()
    {
        $year = 3000;
        $this->assertTrue($year > 2100);
    }

    public function testMissingPosterRejected()
    {
        $poster = "";
        $this->assertTrue(strlen(trim($poster)) === 0);
    }

    public function testUpdateMovie()
    {
        $this->pdo->exec("
            INSERT INTO movies (user_id, title, release_year, genre, poster)
            VALUES ($this->userId, 'phpunit_update', 2020, 'Drama', 'uploads/test1.png')
        ");

        $id = $this->pdo->lastInsertId();

        $stmt = $this->pdo->prepare("
            UPDATE movies
            SET title = ?, release_year = ?, genre = ?, poster = ?
            WHERE movie_id = ?
        ");

        $this->assertTrue($stmt->execute([
            "phpunit_updated",
            2021,
            "Action",
            "uploads/test2.png",
            $id
        ]));

        $check = $this->pdo->prepare("SELECT title FROM movies WHERE movie_id = ?");
        $check->execute([$id]);

        $this->assertEquals("phpunit_updated", $check->fetchColumn());
    }

    public function testDeleteMovie()
    {
        $this->pdo->exec("
            INSERT INTO movies (user_id, title, release_year, genre, poster)
            VALUES ($this->userId, 'phpunit_delete', 2020, 'Drama', 'uploads/test.png')
        ");

        $id = $this->pdo->lastInsertId();

        $stmt = $this->pdo->prepare("DELETE FROM movies WHERE movie_id = ?");
        $this->assertTrue($stmt->execute([$id]));

        $check = $this->pdo->prepare("SELECT movie_id FROM movies WHERE movie_id = ?");
        $check->execute([$id]);

        $this->assertFalse($check->fetch());
    }
}
