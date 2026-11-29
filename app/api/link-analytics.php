<?php

header('Content-Type: application/json');
header('Cache-Control: no-store');

require_once __DIR__ . '/../config/database.php';

function respond($status, array $payload)
{
    http_response_code($status);
    echo json_encode(
        $payload,
        JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE
    );
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    respond(405, ['success' => false, 'error' => 'Method not allowed']);
}

$shortCode = isset($_GET['code']) && is_string($_GET['code'])
    ? $_GET['code']
    : '';

if (!preg_match('/^[a-zA-Z0-9_-]{1,20}$/', $shortCode)) {
    respond(400, ['success' => false, 'error' => 'Invalid short code']);
}

try {
    $db = new Database();
    $conn = $db->connect();

    if (!$conn) {
        respond(500, ['success' => false, 'error' => 'Database connection failed']);
    }

    $linkStmt = $conn->prepare(
        "SELECT id, original_url, short_code, clicks, created_at,
            DATE_FORMAT(expires_at, '%Y-%m-%d') AS expires_on,
            (expires_at IS NOT NULL AND expires_at <= CURRENT_TIMESTAMP) AS is_expired
         FROM urls
         WHERE short_code = ?
         LIMIT 1"
    );
    $linkStmt->execute([$shortCode]);
    $link = $linkStmt->fetch(PDO::FETCH_ASSOC);

    if (!$link) {
        respond(404, ['success' => false, 'error' => 'Short link not found']);
    }

    $urlId = (int) $link['id'];
    $todayStmt = $conn->prepare(
        'SELECT COUNT(*)
         FROM click_events
         WHERE url_id = ?
         AND clicked_at >= CURDATE()
         AND clicked_at < CURDATE() + INTERVAL 1 DAY'
    );
    $todayStmt->execute([$urlId]);

    $weeklyStmt = $conn->prepare(
        'SELECT COUNT(*)
         FROM click_events
         WHERE url_id = ?
         AND clicked_at >= CURDATE() - INTERVAL 6 DAY
         AND clicked_at < CURDATE() + INTERVAL 1 DAY'
    );
    $weeklyStmt->execute([$urlId]);

    $dailyStmt = $conn->prepare(
        "WITH RECURSIVE dates AS (
            SELECT CURDATE() AS day
            UNION ALL
            SELECT day - INTERVAL 1 DAY
            FROM dates
            WHERE day > CURDATE() - INTERVAL 6 DAY
        )
        SELECT
            DATE_FORMAT(d.day, '%Y-%m-%d') AS date,
            COUNT(c.id) AS clicks
        FROM dates d
        LEFT JOIN click_events c
            ON c.url_id = ?
            AND c.clicked_at >= d.day
            AND c.clicked_at < d.day + INTERVAL 1 DAY
        GROUP BY d.day
        ORDER BY d.day ASC"
    );
    $dailyStmt->execute([$urlId]);
    $dailyClicks = $dailyStmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($dailyClicks as &$day) {
        $day['clicks'] = (int) $day['clicks'];
    }
    unset($day);

    respond(200, [
        'success' => true,
        'data' => [
            'originalUrl' => $link['original_url'],
            'shortCode' => $link['short_code'],
            'createdAt' => (int) strtotime($link['created_at']) * 1000,
            'expiresAt' => $link['expires_on'],
            'isExpired' => (bool) $link['is_expired'],
            'totalClicks' => (int) $link['clicks'],
            'todayClicks' => (int) $todayStmt->fetchColumn(),
            'weeklyClicks' => (int) $weeklyStmt->fetchColumn(),
            'dailyClicks' => $dailyClicks
        ]
    ]);
} catch (Throwable $e) {
    error_log($e->getMessage());
    respond(500, ['success' => false, 'error' => 'Unable to load link analytics']);
}
