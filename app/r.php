<?php

require_once __DIR__ . '/config/database.php';

function failRequest($status, $message)
{
    http_response_code($status);
    header('Content-Type: text/plain; charset=utf-8');
    echo $message;
    exit;
}

$shortCode = isset($_GET['code']) && is_string($_GET['code']) ? $_GET['code'] : '';

if (!preg_match('/^[a-zA-Z0-9_-]{1,20}$/', $shortCode)) {
    failRequest(404, 'Short link not found');
}

try {


    $db = new Database();
    $conn = $db->connect();

    if (!$conn) {
        failRequest(500, 'Unable to resolve short link');
    }

    $stmt = $conn->prepare(
        'SELECT id, original_url, expires_at,
            (expires_at IS NOT NULL AND expires_at <= CURRENT_TIMESTAMP) AS is_expired
         FROM urls
         WHERE short_code = ?'
    );
    $stmt->execute([$shortCode]);
    $link = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$link) {
        failRequest(404, 'Short link not found');
    }

    if ((int) $link['is_expired'] === 1) {
        failRequest(410, 'This short link has expired');
    }

    $destination = $link['original_url'];
    $destinationScheme = strtolower(parse_url($destination, PHP_URL_SCHEME) ?? '');

    if (!filter_var($destination, FILTER_VALIDATE_URL) ||
        !in_array($destinationScheme, ['http', 'https'], true)) {
        failRequest(500, 'Short link destination is invalid');
    }

   $conn->beginTransaction();

try {
    $update = $conn->prepare(
        'UPDATE urls
         SET clicks = clicks + 1
         WHERE id = ?
         AND (expires_at IS NULL OR expires_at > CURRENT_TIMESTAMP)'
    );
    $update->execute([(int)$link['id']]);
    if ($update->rowCount() === 0) {
        $conn->rollBack();
        failRequest(410, 'This short link has expired');
    }

    $track = $conn->prepare(
        'INSERT INTO click_events (url_id) VALUES (?)'
    );
    $track->execute([(int)$link['id']]);

    $conn->commit();
} catch (Throwable $e) {
    $conn->rollBack();
    throw $e;
}
    header('Location: ' . $destination, true, 302);
    exit;

} catch (Throwable $e) {
    error_log($e->getMessage());
    failRequest(500, 'Unable to resolve short link');
}
