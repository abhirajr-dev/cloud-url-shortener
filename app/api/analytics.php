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

try {
    $db = new Database();
    $conn = $db->connect();

    if (!$conn) {
        respond(500, [
            'success' => false,
            'error' => 'Database connection failed'
        ]);
    }

    // Total clicks, including clicks recorded before analytics tracking.
    $totalClicks = (int) $conn->query(
        'SELECT COALESCE(SUM(clicks), 0) FROM urls'
    )->fetchColumn();

    // Clicks recorded today.
    $todayClicks = (int) $conn->query(
        'SELECT COUNT(*) FROM click_events
         WHERE clicked_at >= CURDATE()
         AND clicked_at < CURDATE() + INTERVAL 1 DAY'
    )->fetchColumn();

    // Clicks recorded during the last 7 calendar days.
    $weeklyClicks = (int) $conn->query(
        'SELECT COUNT(*) FROM click_events
         WHERE clicked_at >= CURDATE() - INTERVAL 6 DAY
         AND clicked_at < CURDATE() + INTERVAL 1 DAY'
    )->fetchColumn();

    // Daily click activity for the last 7 calendar days.
    $dailyStmt = $conn->query(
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
            ON c.clicked_at >= d.day
            AND c.clicked_at < d.day + INTERVAL 1 DAY
        GROUP BY d.day
        ORDER BY d.day ASC"
    );

    $dailyClicks = $dailyStmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($dailyClicks as &$day) {
        $day['clicks'] = (int) $day['clicks'];
    }
    unset($day);

    // Top 5 most-clicked links.
    $topStmt = $conn->query(
        'SELECT id, original_url, short_code, clicks
         FROM urls
         ORDER BY clicks DESC, id DESC
         LIMIT 5'
    );

    $topLinks = $topStmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($topLinks as &$link) {
        $link['id'] = (int) $link['id'];
        $link['clicks'] = (int) $link['clicks'];
    }
    unset($link);

    respond(200, [
        'success' => true,
        'data' => [
            'totalClicks' => $totalClicks,
            'todayClicks' => $todayClicks,
            'weeklyClicks' => $weeklyClicks,
            'dailyClicks' => $dailyClicks,
            'topLinks' => $topLinks
        ]
    ]);

} catch (Throwable $e) {
    error_log($e->getMessage());

    respond(500, [
        'success' => false,
        'error' => 'Unable to load analytics'
    ]);
}
