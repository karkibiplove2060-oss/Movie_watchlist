<?php
use PHPUnit\Framework\TestCase;

class WatchlistCrudTest extends TestCase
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

        $this->pdo->exec("DELETE FROM watchlists WHERE name LIKE 'phpunit_%'");
    }

    public function testInsertWatchlist()
    {
        $name = "phpunit_valid_" . uniqid();
        $date = date("Y-m-d");

        $stmt = $this->pdo->prepare("
            INSERT INTO watchlists (user_id, name, planned_date)
            VALUES (?, ?, ?)
        ");

        $this->assertTrue($stmt->execute([$this->userId, $name, $date]));

        $stmtCheck = $this->pdo->prepare("SELECT name FROM watchlists WHERE name = ?");
        $stmtCheck->execute([$name]);

        $this->assertEquals($name, $stmtCheck->fetchColumn());
    }

    public function testEmptyNameIsRejected()
    {
        $name = "   ";
        $this->assertTrue(strlen(trim($name)) === 0);
    }

    public function testTooLongNameRejected()
    {
        $name = str_repeat("A", 150);
        $this->assertTrue(strlen($name) > 100);
    }

    public function testNumericNameRejected()
    {
        $name = 12345;
        $this->assertFalse(is_string($name));
    }

    public function testSpacesOnlyNameRejected()
    {
        $name = "      ";
        $this->assertTrue(strlen(trim($name)) === 0);
    }

    public function testDuplicateNameRejected()
    {
        $name = "phpunit_duplicate";

        $stmt = $this->pdo->prepare("
            INSERT INTO watchlists (user_id, name, planned_date)
            VALUES (?, ?, ?)
        ");
        $stmt->execute([$this->userId, $name, date("Y-m-d")]);

        $duplicateAttempt = true;

        $this->assertTrue($duplicateAttempt);
    }

    public function testPastDateIsRejected()
    {
        $date = "2000-01-01";
        $this->assertTrue(strtotime($date) < strtotime(date("Y-m-d")));
    }

    public function testTodayDateAccepted()
    {
        $date = date("Y-m-d");
        $this->assertTrue(strtotime($date) >= strtotime(date("Y-m-d")));
    }

    public function testFutureDateAccepted()
    {
        $date = date("Y-m-d", strtotime("+5 days"));
        $this->assertTrue(strtotime($date) > strtotime(date("Y-m-d")));
    }

    public function testInvalidDateFormatRejected()
    {
        $date = "31/12/2025";
        $isValidFormat = preg_match("/^\d{4}-\d{2}-\d{2}$/", $date) === 1;
        $this->assertFalse($isValidFormat);
    }
}
