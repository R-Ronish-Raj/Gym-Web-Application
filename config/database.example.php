<?php
/**
 * SP Galaxy Gym - Example Database Configuration
 *
 * Copy this file to config/database.php and update the placeholder values.
 */

define('DB_HOST', 'localhost');
define('DB_USER', 'your_db_user');
define('DB_PASS', 'your_db_password');
define('DB_NAME', 'sp_galaxy_gym');
define('DB_CHARSET', 'utf8mb4');
define('APP_TIMEZONE', 'Asia/Kolkata');

date_default_timezone_set(APP_TIMEZONE);

function appUrl(): string {
    if (!empty($_SERVER['HTTP_HOST']) && !empty($_SERVER['SCRIPT_NAME'])) {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $rootDir = basename(dirname(__DIR__));
        $scriptPath = str_replace('\\', '/', $_SERVER['SCRIPT_NAME']);
        $rootMarker = '/' . $rootDir . '/';
        $rootPos = strpos($scriptPath, $rootMarker);

        if ($rootPos !== false) {
            $basePath = substr($scriptPath, 0, $rootPos + strlen($rootMarker) - 1);
            return $scheme . '://' . $_SERVER['HTTP_HOST'] . $basePath;
        }
    }

    return 'http://localhost/project/RJ/sp-galaxy-gym';
}

define('APP_NAME', 'SP Galaxy Gym');
define('APP_URL', appUrl());
define('UPLOAD_PATH', __DIR__ . '/../uploads/');
define('UPLOAD_URL', APP_URL . '/uploads/');

define('SESSION_TIMEOUT', 3600); // 1 hour

class Database {
    private static ?PDO $instance = null;

    public static function getInstance(): PDO {
        if (self::$instance === null) {
            try {
                $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
                $options = [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ];
                self::$instance = new PDO($dsn, DB_USER, DB_PASS, $options);
                self::$instance->exec("SET time_zone = '+05:30'");
            } catch (PDOException $e) {
                die(json_encode(['error' => 'Database connection failed: ' . $e->getMessage()]));
            }
        }
        return self::$instance;
    }
}
