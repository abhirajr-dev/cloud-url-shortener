<?php

    header('Content-Type: application/json');
    header('Cache-Control: no-store');

    require_once __DIR__ . '/../config/database.php';

    function respond($status, array $payload)
    {
        http_response_code($status);
        echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
        exit;
    }

    $method = $_SERVER['REQUEST_METHOD'];

    if (!in_array($method, ['GET', 'PUT', 'DELETE'], true)) {
        header('Allow: GET, PUT, DELETE');
        respond(405, ['success' => false, 'error' => 'Method not allowed']);
    }

    if (in_array($method, ['PUT', 'DELETE'], true)) {
        $data = json_decode(file_get_contents('php://input'), true);
        if (!is_array($data)) {
            respond(400, ['success' => false, 'error' => 'Invalid JSON body']);
        }

        $id = filter_var($data['id'] ?? null, FILTER_VALIDATE_INT);
        if ($id === false || $id < 1) {
            respond(400, ['success' => false, 'error' => 'Invalid link ID']);
        }
    }

    if ($method === 'PUT') {
        $url = isset($data['original_url']) && is_string($data['original_url'])
            ? trim($data['original_url'])
            : '';

        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            respond(400, ['success' => false, 'error' => 'Invalid destination URL']);
        }

        $scheme = strtolower(parse_url($url, PHP_URL_SCHEME) ?? '');
        if (!in_array($scheme, ['http', 'https'], true)) {
            respond(400, ['success' => false, 'error' => 'Only HTTP and HTTPS destinations are allowed']);
        }

        if (!array_key_exists('expires_at', $data)) {
            respond(400, ['success' => false, 'error' => 'Expiration date is required; use null to clear it']);
        }

        $expirationValue = $data['expires_at'];
        $expirationDate = null;
        if ($expirationValue !== null) {
            if (!is_string($expirationValue)) {
                respond(400, ['success' => false, 'error' => 'Expiration date must be a date string']);
            }

            $expirationValue = trim($expirationValue);
            if ($expirationValue !== '') {
                $parsedExpiration = DateTimeImmutable::createFromFormat('!Y-m-d', $expirationValue);
                $dateErrors = DateTimeImmutable::getLastErrors();
                if (!$parsedExpiration ||
                    ($dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0)) ||
                    $parsedExpiration->format('Y-m-d') !== $expirationValue) {
                    respond(400, ['success' => false, 'error' => 'Expiration date must be a valid calendar date']);
                }

                $expirationDate = $expirationValue;
            }
        }
    }

    try {
        $db = new Database();
        $conn = $db->connect();

        if (!$conn) {
            respond(500, ['success' => false, 'error' => 'Database connection failed']);
        }

        if ($method === 'GET') {
            $stmt = $conn->query(
                "SELECT id, original_url, short_code, clicks, created_at,
                    DATE_FORMAT(expires_at, '%Y-%m-%d') AS expires_on,
                    (expires_at IS NOT NULL AND expires_at <= CURRENT_TIMESTAMP) AS is_expired
                FROM urls
                ORDER BY id DESC"
            );

            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                ? 'https'
                : 'http';
            $host = $_SERVER['HTTP_HOST'] ?? 'localhost:8000';
            $links = [];

            foreach ($rows as $row) {
                $links[] = [
                    'id' => (int)$row['id'],
                    'slug' => $row['short_code'],
                    'shortUrl' => $scheme . '://' . $host . '/r.php?code=' . rawurlencode($row['short_code']),
                    'originalUrl' => $row['original_url'],
                    'clicks' => (int)$row['clicks'],
                    'createdAt' => (int)strtotime($row['created_at']) * 1000,
                    'expiresAt' => $row['expires_on'],
                    'expiration' => $row['expires_on'] ?? 'Never',
                    'isExpired' => (bool)$row['is_expired'],
                    'utmSource' => '',
                    'utmCampaign' => ''
                ];
            }

            respond(200, ['success' => true, 'data' => $links]);
        }

        if ($method === 'PUT') {
            $lookup = $conn->prepare(
                "SELECT short_code, DATE_FORMAT(expires_at, '%Y-%m-%d') AS expires_on
                 FROM urls
                 WHERE id = ?
                 LIMIT 1"
            );
            $lookup->execute([$id]);
            $existing = $lookup->fetch(PDO::FETCH_ASSOC);

            if (!$existing) {
                respond(404, ['success' => false, 'error' => 'Link not found']);
            }

            if ($expirationDate !== null) {
                $today = $conn->query('SELECT CURDATE()')->fetchColumn();
                if ($expirationDate < $today && $expirationDate !== $existing['expires_on']) {
                    respond(400, ['success' => false, 'error' => 'Expiration date cannot be in the past']);
                }
            }

            $expiresAt = $expirationDate === null ? null : $expirationDate . ' 23:59:59';
            $update = $conn->prepare(
                'UPDATE urls
                 SET original_url = ?, expires_at = ?
                 WHERE id = ?'
            );
            $update->execute([$url, $expiresAt, $id]);

            $updated = $conn->prepare(
                "SELECT id, original_url, short_code, clicks,
                    DATE_FORMAT(expires_at, '%Y-%m-%d') AS expires_on,
                    (expires_at IS NOT NULL AND expires_at <= CURRENT_TIMESTAMP) AS is_expired
                 FROM urls
                 WHERE id = ?
                 LIMIT 1"
            );
            $updated->execute([$id]);
            $row = $updated->fetch(PDO::FETCH_ASSOC);

            if (!$row) {
                respond(404, ['success' => false, 'error' => 'Link not found']);
            }

            respond(200, [
                'success' => true,
                'data' => [
                    'id' => (int)$row['id'],
                    'originalUrl' => $row['original_url'],
                    'shortCode' => $row['short_code'],
                    'clicks' => (int)$row['clicks'],
                    'expiresAt' => $row['expires_on'],
                    'isExpired' => (bool)$row['is_expired']
                ]
            ]);
        }

        $stmt = $conn->prepare('DELETE FROM urls WHERE id = ?');
        $stmt->execute([$id]);

        if ($stmt->rowCount() === 0) {
            respond(404, ['success' => false, 'error' => 'Link not found']);
        }

        respond(200, ['success' => true, 'data' => ['id' => (int)$id]]);
    } catch (Throwable $e) {
        error_log($e->getMessage());
        respond(500, ['success' => false, 'error' => 'Unable to process links request']);
    }

