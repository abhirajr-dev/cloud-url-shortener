
<?php

$host = getenv('TEST_DB_HOST') ?: 'test-db';
$name = getenv('TEST_DB_NAME') ?: 'shortio_test';
$user = getenv('TEST_DB_USERNAME') ?: 'shortio_test_user';
$password = getenv('TEST_DB_PASSWORD');

if ($name !== 'shortio_test') {
    exit("FAIL: Refusing to run against a non-test database.\n");
}

if ($password === false || $password === '') {
    exit("FAIL: TEST_DB_PASSWORD is not configured.\n");
}

$pdo = new PDO(
    "mysql:host={$host};port=3306;dbname={$name};charset=utf8mb4",
    $user,
    $password,
    [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]
);

$testsPassed = 0;

function check(bool $condition, string $message): void
{
    global $testsPassed;

    if (!$condition) {
        throw new RuntimeException("FAIL: {$message}");
    }

    $testsPassed++;
    echo "PASS: {$message}\n";
}

try {
    // Prepare the isolated test schema.
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS urls (
            id BIGINT NOT NULL AUTO_INCREMENT,
            user_id BIGINT DEFAULT NULL,
            original_url TEXT NOT NULL,
            short_code VARCHAR(20) NOT NULL,
            clicks BIGINT DEFAULT 0,
            created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
            expires_at DATETIME DEFAULT NULL,
            is_expired TINYINT(1) NOT NULL DEFAULT 0,
            PRIMARY KEY (id),
            UNIQUE KEY short_code (short_code)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS click_events (
            id BIGINT NOT NULL AUTO_INCREMENT,
            url_id BIGINT NOT NULL,
            clicked_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_url_clicked (url_id, clicked_at),
            CONSTRAINT fk_test_click_events_url
                FOREIGN KEY (url_id) REFERENCES urls(id)
                ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    $pdo->beginTransaction();

    $code = 'test' . bin2hex(random_bytes(4));
    $url = 'https://example.com/integration-test';

    // URL creation.
    $insert = $pdo->prepare(
        'INSERT INTO urls (original_url, short_code) VALUES (?, ?)'
    );
    $insert->execute([$url, $code]);
    $urlId = (int) $pdo->lastInsertId();

    check($urlId > 0, 'URL creation');

    // URL lookup.
    $lookup = $pdo->prepare(
        'SELECT original_url FROM urls WHERE short_code = ?'
    );
    $lookup->execute([$code]);

    check(
        $lookup->fetchColumn() === $url,
        'Short-code lookup'
    );

    // Duplicate short-code rejection.
    $duplicateRejected = false;

    try {
        $insert->execute([$url, $code]);
    } catch (PDOException $e) {
        $duplicateRejected = $e->getCode() === '23000';
    }

    check($duplicateRejected, 'Duplicate short-code protection');

    // Click event and click counter.
    $click = $pdo->prepare(
        'INSERT INTO click_events (url_id) VALUES (?)'
    );
    $click->execute([$urlId]);

    $update = $pdo->prepare(
        'UPDATE urls SET clicks = clicks + 1 WHERE id = ?'
    );
    $update->execute([$urlId]);

    $stats = $pdo->prepare("
        SELECT urls.clicks, COUNT(click_events.id) AS event_count
        FROM urls
        LEFT JOIN click_events ON click_events.url_id = urls.id
        WHERE urls.id = ?
        GROUP BY urls.id
    ");
    $stats->execute([$urlId]);
    $result = $stats->fetch();

    check(
        (int) $result['clicks'] === 1 &&
        (int) $result['event_count'] === 1,
        'Click tracking and analytics data'
    );

    // Expiry handling.
    $expiredCode = $code . 'x';

    $expired = $pdo->prepare("
        INSERT INTO urls (original_url, short_code, expires_at)
        VALUES (?, ?, DATE_SUB(NOW(), INTERVAL 1 DAY))
    ");
    $expired->execute([$url, $expiredCode]);

    $expiryCheck = $pdo->prepare("
        SELECT COUNT(*) FROM urls
        WHERE short_code = ? AND expires_at <= NOW()
    ");
    $expiryCheck->execute([$expiredCode]);

    check(
        (int) $expiryCheck->fetchColumn() === 1,
        'Expired URL detection'
    );

    $pdo->rollBack();

    echo "\nAll {$testsPassed} database integration tests passed.\n";

} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    fwrite(STDERR, "\n" . $e->getMessage() . "\n");
    exit(1);
}
