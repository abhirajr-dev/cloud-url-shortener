<?php

require_once __DIR__ . '/../../app/config/database.php';

try {
    $db = new Database();
    $conn = $db->connect();

    if (!$conn) {
        throw new RuntimeException('Database connection failed');
    }

    $columnCheck = $conn->prepare(
        'SELECT COUNT(*)
         FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE()
         AND TABLE_NAME = ?
         AND COLUMN_NAME = ?'
    );
    $columnCheck->execute(['urls', 'expires_at']);

    if ((int) $columnCheck->fetchColumn() > 0) {
        echo "Column urls.expires_at already exists; no migration needed.\n";
        exit(0);
    }

    $conn->exec(
        'ALTER TABLE urls
         ADD COLUMN expires_at DATETIME NULL DEFAULT NULL AFTER created_at'
    );
    echo "Added nullable urls.expires_at; existing links remain unexpired.\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'Expiration migration failed: ' . $e->getMessage() . "\n");
    exit(1);
}
