<?php
/**
 * SocialWave - Database Configuration
 * Production Ready Config
 */

// Database settings
define('DB_HOST', 'localhost');
define('DB_NAME', 'afrino3_inmedia_db');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// 🔥 IMPORTANT: Updated Base URL (FIXED)
define('BASE_URL', 'http://localhost/inmedia');


// Paths
define('UPLOAD_PATH', __DIR__ . '/../uploads/');
define('AVATAR_PATH', __DIR__ . '/../uploads/avatars/');
define('POST_IMG_PATH', __DIR__ . '/../uploads/posts/');
define('STORY_IMG_PATH', __DIR__ . '/../uploads/stories/');

// File settings
define('MAX_FILE_SIZE', 10 * 1024 * 1024); // 10MB
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/gif', 'image/webp']);

/**
 * Get PDO database connection (singleton)
 */
function getDB(): PDO {
    static $pdo = null;

    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            die(json_encode([
                'error' => 'Database connection failed. Please check your config.',
                'details' => $e->getMessage() // optional (remove in production if needed)
            ]));
        }
    }

    return $pdo;
}