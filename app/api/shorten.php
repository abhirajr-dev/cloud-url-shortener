<?php

    header('Content-Type: application/json');

    require_once __DIR__ . '/../config/database.php';

    function respond($status, array $payload)
    {
        http_response_code($status);
        echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Allow: POST');
        respond(405, ['success' => false, 'error' => 'POST method required']);
    }

    $data = json_decode(file_get_contents('php://input'), true);
    $url = is_array($data) && isset($data['url']) && is_string($data['url'])
        ? trim($data['url'])
        : '';
    $customAlias = is_array($data) && isset($data['custom_alias']) && is_string($data['custom_alias'])
        ? trim($data['custom_alias'])
        : '';
    $expirationValue = is_array($data) && array_key_exists('expires_at', $data)
        ? $data['expires_at']
        : null;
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

    if (!filter_var($url, FILTER_VALIDATE_URL)) {
        respond(400, ['success' => false, 'error' => 'Invalid URL']);
    }

    $scheme = strtolower(parse_url($url, PHP_URL_SCHEME) ?? '');

    if (!in_array($scheme, ['http', 'https'], true)) {
        respond(400, ['success' => false, 'error' => 'Only HTTP and HTTPS allowed']);
    }

    try {
        if ($customAlias !== '' && !preg_match('/^[a-zA-Z0-9_-]{1,20}$/', $customAlias)) {
            respond(400, [
                'success' => false,
                'error' => 'Alias must contain 1-20 letters, numbers, hyphens or underscores'
            ]);
        }

        $db = new Database();
        $conn = $db->connect();

        if (!$conn) {
            respond(500, ['success' => false, 'error' => 'Database connection failed']);
        }

        $expiresAt = null;
        if ($expirationDate !== null) {
            $today = $conn->query('SELECT CURDATE()')->fetchColumn();
            if ($expirationDate < $today) {
                respond(400, ['success' => false, 'error' => 'Expiration date cannot be in the past']);
            }
            $expiresAt = $expirationDate . ' 23:59:59';
        }

        if ($customAlias !== '') {
            $shortCode = $customAlias;
        } else {
            $shortCode = null;
            $check = $conn->prepare('SELECT id FROM urls WHERE short_code = ?');

            for ($i = 0; $i < 5; $i++) {
                $candidate = bin2hex(random_bytes(4));
                $check->execute([$candidate]);

                if (!$check->fetch()) {
                    $shortCode = $candidate;
                    break;
                }
            }

            if ($shortCode === null) {
                throw new RuntimeException('Could not generate unique code');
            }
        }

        $check = $conn->prepare('SELECT id FROM urls WHERE short_code = ?');
        $check->execute([$shortCode]);

        if ($check->fetch()) {
            respond(409, ['success' => false, 'error' => 'This alias is already in use']);
        }

        $stmt = $conn->prepare(
            'INSERT INTO urls (original_url, short_code, expires_at) VALUES (?, ?, ?)'
        );
        $stmt->execute([$url, $shortCode, $expiresAt]);

        $host = $_SERVER['HTTP_HOST'] ?? 'localhost:8000';
        $requestScheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            ? 'https'
            : 'http';
        $shortUrl = $requestScheme . '://' . $host . '/r.php?code=' . rawurlencode($shortCode);

        respond(201, [
            'success' => true,
            'data' => [
                'id' => (int)$conn->lastInsertId(),
                'slug' => $shortCode,
                'shortUrl' => $shortUrl,
                'originalUrl' => $url,
                'clicks' => 0,
                'createdAt' => (int)(microtime(true) * 1000),
                'expiresAt' => $expirationDate,
                'expiration' => $expirationDate ?? 'Never',
                'isExpired' => false,
                'utmSource' => '',
                'utmCampaign' => ''
            ]
        ]);

    } catch (Throwable $e) {
        error_log($e->getMessage());
        respond(500, ['success' => false, 'error' => 'Unable to shorten URL']);
    }
