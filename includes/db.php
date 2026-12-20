<?php
/**
 * Database connection and three small query helpers.
 * Every query uses prepared statements (the ? marks), which is what
 * protects the system from SQL injection.
 */

function db(): PDO
{
    static $pdo = null; // connect only once per page load

    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
            // Philippine time, so CURDATE() in SQL matches the local date
            $pdo->exec("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci, time_zone = '+08:00'");
        } catch (PDOException $error) {
            error_log('DormiBase database error: ' . $error->getMessage());
            http_response_code(503);
            exit('<h2>DormiBase cannot reach its database.</h2>
                  <p>Start MySQL in XAMPP, then check the settings in config/config.php.</p>');
        }
    }
    return $pdo;
}

/** Run any query. Example: query('DELETE FROM x WHERE id = ?', [$id]) */
function query(string $sql, array $params = []): PDOStatement
{
    $statement = db()->prepare($sql);
    $statement->execute($params);
    return $statement;
}

/** Get one row, or null when nothing matches. */
function fetch_one(string $sql, array $params = []): ?array
{
    return query($sql, $params)->fetch() ?: null;
}

/** Get all matching rows. */
function fetch_all(string $sql, array $params = []): array
{
    return query($sql, $params)->fetchAll();
}

/** Get a single value, such as a COUNT(*). */
function fetch_value(string $sql, array $params = [])
{
    return query($sql, $params)->fetchColumn();
}
