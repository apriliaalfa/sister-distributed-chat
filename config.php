<?php
/**
 * KONFIGURASI DATABASE CLOUD
 * Setiap anggota tim yang menjalankan App Server (XAMPP/Laragon)
 * akan menghubungkan kodenya ke host Cloud Database ini.
 */

// Ganti nilai-nilai di bawah ini sesuai akun Cloud Database kalian
// (Contoh: Aiven, Clever Cloud, Supabase MySQL, FreeDB, atau remote IP)
define('DB_HOST', 'localhost');      // Ganti dengan host cloud, misal: mysql-xxxx.aivencloud.com
define('DB_PORT', '3306');           // Port database cloud (misal 3306 atau port custom Aiven)
define('DB_USER', 'root');           // Username database cloud
define('DB_PASS', '');               // Password database cloud
define('DB_NAME', 'distributed_chat'); // Nama database

// Path lokal untuk penyimpanan file backup di PC/Laptop pengelola backup
define('BACKUP_DIR', __DIR__ . '/backups/');

function getDbConnection() {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4";
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_TIMEOUT => 5 // Timeout 5 detik jika server cloud lambat
            ]);
        } catch (PDOException $e) {
            die(json_encode([
                'status' => 'error',
                'message' => 'Koneksi ke Cloud Database Gagal: ' . $e->getMessage()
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
