<?php
/**
 * KONFIGURASI DATABASE CLOUD (TiDB Cloud Serverless)
 * Terhubung ke cluster: sisterchat-db (Singapore / AWS)
 */

define('DB_HOST', 'gateway01.ap-southeast-1.prod.aws.tidbcloud.com');
define('DB_PORT', '4000');
define('DB_USER', '3sGAnVuQmrQ5opC.root');
define('DB_PASS', 'rIjZDstHRqiko0tR');
define('DB_NAME', 'test');

// Path lokal untuk penyimpanan file backup di PC/Laptop pengelola backup
define('BACKUP_DIR', __DIR__ . '/backups/');

function getDbConnection() {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4";
        try {
            // TiDB Serverless mewajibkan koneksi terenkripsi (SSL)
            // Menggunakan @ untuk menekan warning deprecation di PHP 8.5
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_TIMEOUT => 10,
                @PDO::MYSQL_ATTR_SSL_CA => true,
                @PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT => false
            ];

            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
            // Sinkronkan zona waktu sesi TiDB Cloud ke WIB (UTC+7) agar tetap memakai jam server cloud dalam waktu Indonesia
            $pdo->exec("SET time_zone = '+07:00'");
        } catch (PDOException $e) {
            die(json_encode([
                'status' => 'error',
                'message' => 'Koneksi ke TiDB Cloud Database Gagal: ' . $e->getMessage()
            ]));
        }
    }
    return $pdo;
}

// Fungsi bantu untuk mendapatkan waktu resmi Cloud Database
function getCloudServerTime() {
    $db = getDbConnection();
    $stmt = $db->query("SELECT NOW() as cloud_time");
    $result = $stmt->fetch();
    return $result ? $result['cloud_time'] : date('Y-m-d H:i:s');
}
