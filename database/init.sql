
CREATE DATABASE IF NOT EXISTS shortio
CHARACTER SET utf8mb4
COLLATE utf8mb4_0900_ai_ci;

USE shortio;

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
) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE IF NOT EXISTS click_events (
    id BIGINT NOT NULL AUTO_INCREMENT,
    url_id BIGINT NOT NULL,
    clicked_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_url_clicked (url_id, clicked_at),
    CONSTRAINT fk_click_events_url
        FOREIGN KEY (url_id)
        REFERENCES urls (id)
        ON DELETE CASCADE
) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_0900_ai_ci;
