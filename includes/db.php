<?php
// ============================================================
// includes/db.php - PDO Database Connection
// ============================================================
require_once __DIR__ . '/../config.php';

function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            die('<div style="font-family:monospace;padding:20px;background:#fee;border:2px solid #c00;margin:20px;">
                <h3>Database Connection Error</h3>
                <p>' . htmlspecialchars($e->getMessage()) . '</p>
                <p>Please check your <code>config.php</code> settings.</p>
            </div>');
        }
    }
    return $pdo;
}
