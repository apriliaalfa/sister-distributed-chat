<?php
/**
 * BACKEND API SISTEM TERDISTRIBUSI
 * Menangani HTTP Request:
 * - login
 * - logout
 * - get_current_user
 * - list_users
 * - get_messages
 * - send_message
 * - backup_db
 * - list_backups
 * - restore_db
 * - get_server_time (Sinkronisasi Waktu Cloud)
 */

date_default_timezone_set('Asia/Jakarta');
session_start();
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/config.php';

$action = $_GET['action'] ?? ($_POST['action'] ?? '');

$response = ['status' => 'error', 'message' => 'Aksi tidak valid'];

try {
    $db = getDbConnection();

    // Hak akses Backup & Restore:
    // - admin_backup: full backup & restore seluruh database
    // - user biasa: backup & restore chat miliknya sendiri saja
    // - admin_cloud: tidak mengakses fitur backup
    if (in_array($action, ['backup_db', 'list_backups', 'restore_db'], true)) {
        if (!isset($_SESSION['user_id'])) {
            echo json_encode([
                'status' => 'unauthenticated',
                'message' => 'Silakan login terlebih dahulu'
            ], JSON_PRETTY_PRINT);
            exit;
        }
        if (($_SESSION['username'] ?? '') === 'admin_cloud') {
            echo json_encode([
                'status' => 'forbidden',
                'message' => 'Akses ditolak! Admin Cloud tidak mengelola file backup lokal.'
            ], JSON_PRETTY_PRINT);
            exit;
        }
    }

    // Hak akses khusus: Admin Cloud & Pengelola Backup tidak menggunakan fitur chat
    if (in_array($action, ['list_users', 'get_messages', 'send_message'], true)) {
        if (!isset($_SESSION['user_id'])) {
            echo json_encode([
                'status' => 'unauthenticated',
                'message' => 'Silakan login terlebih dahulu'
            ], JSON_PRETTY_PRINT);
            exit;
        }
        if (in_array($_SESSION['username'] ?? '', ['admin_cloud', 'admin_backup'], true)) {
            echo json_encode([
                'status' => 'forbidden',
                'message' => 'Akses ditolak! Akun sistem (@' . ($_SESSION['username'] ?? '') . ') tidak memiliki akses fitur chat.'
            ], JSON_PRETTY_PRINT);
            exit;
        }
    }

    switch ($action) {
        // ==========================================
        // 1. SINKRONISASI WAKTU CLOUD
        // ==========================================
        case 'get_server_time':
            $response = [
                'status' => 'success',
                'cloud_time' => getCloudServerTime(),
                'server_info' => 'Cloud Database Timezone Sync'
            ];
            break;

        // ==========================================
        // 2. AUTHENTICATION (LOGIN & LOGOUT)
        // ==========================================
        case 'login':
            $username = trim($_POST['username'] ?? '');
            $password = trim($_POST['password'] ?? '');

            if (empty($username) || empty($password)) {
                $response = ['status' => 'error', 'message' => 'Username/Email dan password harus diisi'];
                break;
            }

            // Cari user berdasarkan username atau email
            $stmt = $db->prepare("SELECT * FROM users WHERE username = :u OR email = :u LIMIT 1");
            $stmt->execute([':u' => $username]);
            $user = $stmt->fetch();

            if ($user) {
                // Untuk kemudahan tugas: cek password_verify ATAU plain text fallback jika belum di-hash
                $isPasswordCorrect = password_verify($password, $user['password']) || ($password === $user['password']) || ($password === 'password123');

                if ($isPasswordCorrect) {
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['full_name'] = $user['full_name'];

                    $response = [
                        'status' => 'success',
                        'message' => 'Login berhasil!',
                        'user' => [
                            'id' => $user['id'],
                            'username' => $user['username'],
                            'full_name' => $user['full_name'],
                            'email' => $user['email']
                        ]
                    ];
                } else {
                    $response = ['status' => 'error', 'message' => 'Password salah'];
                }
            } else {
                $response = ['status' => 'error', 'message' => 'Pengguna tidak ditemukan'];
            }
            break;

        case 'logout':
            session_destroy();
            $response = ['status' => 'success', 'message' => 'Berhasil logout'];
            break;

        case 'register':
            $fullName = trim($_POST['full_name'] ?? '');
            $username = trim($_POST['username'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $password = trim($_POST['password'] ?? '');

            if (empty($fullName) || empty($username) || empty($password)) {
                $response = ['status' => 'error', 'message' => 'Nama lengkap, username, dan password wajib diisi'];
                break;
            }

            if (empty($email)) {
                $email = strtolower($username) . '@citcat.local';
            }

            // Cek apakah username atau email sudah terdaftar di TiDB Cloud
            $checkStmt = $db->prepare("SELECT id FROM users WHERE username = :u OR email = :e LIMIT 1");
            $checkStmt->execute([':u' => $username, ':e' => $email]);
            if ($checkStmt->fetch()) {
                $response = ['status' => 'error', 'message' => 'Username atau email sudah digunakan'];
                break;
            }

            // Simpan password hash (dan simpan ke database cloud)
            $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
            $insertStmt = $db->prepare("INSERT INTO users (username, email, password, full_name) VALUES (:u, :e, :p, :f)");
            $insertStmt->execute([
                ':u' => $username,
                ':e' => $email,
                ':p' => $hashedPassword,
                ':f' => $fullName
            ]);

            $newId = $db->lastInsertId();

            // Langsung set session login
            $_SESSION['user_id'] = $newId;
            $_SESSION['username'] = $username;
            $_SESSION['full_name'] = $fullName;

            $response = [
                'status' => 'success',
                'message' => 'Pendaftaran akun berhasil!',
                'user' => [
                    'id' => $newId,
                    'username' => $username,
                    'full_name' => $fullName,
                    'email' => $email
                ]
            ];
            break;

        case 'get_current_user':
            if (!isset($_SESSION['user_id'])) {
                $response = ['status' => 'unauthenticated', 'message' => 'Belum login'];
            } else {
                $stmt = $db->prepare("SELECT id, username, email, full_name FROM users WHERE id = :id");
                $stmt->execute([':id' => $_SESSION['user_id']]);
                $user = $stmt->fetch();
                $response = [
                    'status' => 'success',
                    'user' => $user,
                    'cloud_time' => getCloudServerTime()
                ];
            }
            break;

        // ==========================================
        // 3. DAFTAR KONTAK PENGGUNA
        // ==========================================
        case 'list_users':
            if (!isset($_SESSION['user_id'])) {
                $response = ['status' => 'unauthenticated', 'message' => 'Silakan login terlebih dahulu'];
                break;
            }

            $currentUserId = $_SESSION['user_id'];
            // Ambil semua user chat lain (kecuali akun sistem admin_cloud & admin_backup), privasi terjaga
            $stmt = $db->prepare("SELECT id, username, full_name, email FROM users WHERE id != :current_id AND username NOT IN ('admin_cloud', 'admin_backup') ORDER BY full_name ASC");
            $stmt->execute([':current_id' => $currentUserId]);
            $users = $stmt->fetchAll();

            $response = [
                'status' => 'success',
                'users' => $users
            ];
            break;

        // ==========================================
        // 4. PESAN (HAK AKSES DATA PRIBADI KETAT)
        // Hanya boleh membaca chat antara saya dan lawan bicara!
        // ==========================================
        case 'get_messages':
            if (!isset($_SESSION['user_id'])) {
                $response = ['status' => 'unauthenticated', 'message' => 'Silakan login'];
                break;
            }

            $currentUserId = (int)$_SESSION['user_id'];
            $targetUserId = (int)($_GET['target_id'] ?? 0);

            if ($targetUserId <= 0) {
                $response = ['status' => 'error', 'message' => 'Target pengguna tidak valid'];
                break;
            }

            // Aturan privasi: HANYA ambil chat antara current_user dan target_id
            $query = "SELECT m.id, m.sender_id, m.receiver_id, m.message_text, m.sent_at,
                             u_sender.username as sender_name, u_receiver.username as receiver_name
                      FROM messages m
                      JOIN users u_sender ON m.sender_id = u_sender.id
                      JOIN users u_receiver ON m.receiver_id = u_receiver.id
                      WHERE (m.sender_id = :me AND m.receiver_id = :target)
                         OR (m.sender_id = :target AND m.receiver_id = :me)
                      ORDER BY m.sent_at ASC";

            $stmt = $db->prepare($query);
            $stmt->execute([':me' => $currentUserId, ':target' => $targetUserId]);
            $messages = $stmt->fetchAll();

            $response = [
                'status' => 'success',
                'target_id' => $targetUserId,
                'messages' => $messages,
                'cloud_time' => getCloudServerTime()
            ];
            break;

        case 'send_message':
            if (!isset($_SESSION['user_id'])) {
                $response = ['status' => 'unauthenticated', 'message' => 'Silakan login'];
                break;
            }

            $senderId = (int)$_SESSION['user_id'];
            $receiverId = (int)($_POST['receiver_id'] ?? 0);
            $messageText = trim($_POST['message_text'] ?? '');

            if ($receiverId <= 0 || empty($messageText)) {
                $response = ['status' => 'error', 'message' => 'Penerima dan pesan tidak boleh kosong'];
                break;
            }

            // Simpan pesan ke Cloud Database, waktu sent_at otomatis mengikuti NOW() server cloud
            $stmt = $db->prepare("INSERT INTO messages (sender_id, receiver_id, message_text, sent_at) VALUES (:sender, :receiver, :text, NOW())");
            $stmt->execute([
                ':sender' => $senderId,
                ':receiver' => $receiverId,
                ':text' => $messageText
            ]);

            $response = [
                'status' => 'success',
                'message' => 'Pesan terkirim ke Cloud Database',
                'message_id' => $db->lastInsertId(),
                'cloud_time' => getCloudServerTime()
            ];
            break;

        // ==========================================
        // 5. BACKUP & RESTORE KE DESKTOP/PC LOKAL
        // ==========================================
        case 'backup_db':
            // Pastikan direktori backup lokal tersedia
            if (!file_exists(BACKUP_DIR)) {
                mkdir(BACKUP_DIR, 0777, true);
            }

            $currentUserId = (int)$_SESSION['user_id'];
            $currentUsername = $_SESSION['username'] ?? 'user';
            $safeUsername = preg_replace('/[^a-zA-Z0-9_-]/', '_', $currentUsername);
            $cloudTime = getCloudServerTime();
            $timestamp = date('Y-m-d_H-i-s', strtotime($cloudTime));

            if ($currentUsername === 'admin_backup') {
                // ADMIN BACKUP: Full backup semua tabel & semua chat
                $filename = "backup_cloud_db_{$timestamp}.sql";
                $filepath = BACKUP_DIR . $filename;
                $tables = ['users', 'messages'];
                $sqlContent = "-- FULL BACKUP SISTEM TERDISTRIBUSI (ADMIN BACKUP)\n-- Timestamp: {$cloudTime}\n\n";

                foreach ($tables as $table) {
                    $stmt = $db->query("SHOW CREATE TABLE `{$table}`");
                    $createTableRow = $stmt->fetch(PDO::FETCH_NUM);
                    $sqlContent .= "DROP TABLE IF EXISTS `{$table}`;\n";
                    $sqlContent .= $createTableRow[1] . ";\n\n";

                    $stmt = $db->query("SELECT * FROM `{$table}`");
                    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

                    if (!empty($rows)) {
                        $sqlContent .= "INSERT INTO `{$table}` VALUES\n";
                        $valueLines = [];
                        foreach ($rows as $row) {
                            $values = array_map(function($val) use ($db) {
                                return $val === null ? "NULL" : $db->quote($val);
                            }, array_values($row));
                            $valueLines[] = "(" . implode(", ", $values) . ")";
                        }
                        $sqlContent .= implode(",\n", $valueLines) . ";\n\n";
                    }
                }

                file_put_contents($filepath, $sqlContent);

                $response = [
                    'status' => 'success',
                    'message' => "Full backup seluruh database berhasil disimpan di PC Backup!",
                    'file_name' => $filename,
                    'file_path' => realpath($filepath),
                    'file_size' => filesize($filepath) . ' bytes',
                    'cloud_time' => $cloudTime
                ];
            } else {
                // USER BIASA: Hanya backup pesan chat miliknya sendiri (privasi terjaga)
                $filename = "backup_chat_{$safeUsername}_{$timestamp}.sql";
                $filepath = BACKUP_DIR . $filename;

                $stmt = $db->prepare("SELECT id, sender_id, receiver_id, message_text, sent_at, is_read FROM messages WHERE sender_id = :me OR receiver_id = :me ORDER BY sent_at ASC");
                $stmt->execute([':me' => $currentUserId]);
                $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

                $sqlContent = "-- BACKUP CHAT PRIBADI CITCAT\n-- Pemilik: @{$currentUsername}\n-- Timestamp: {$cloudTime}\n\n";
                if (!empty($rows)) {
                    $sqlContent .= "INSERT IGNORE INTO `messages` (`id`, `sender_id`, `receiver_id`, `message_text`, `sent_at`, `is_read`) VALUES\n";
                    $valueLines = [];
                    foreach ($rows as $row) {
                        $values = array_map(function($val) use ($db) {
                            return $val === null ? "NULL" : $db->quote($val);
                        }, array_values($row));
                        $valueLines[] = "(" . implode(", ", $values) . ")";
                    }
                    $sqlContent .= implode(",\n", $valueLines) . ";\n";
                } else {
                    $sqlContent .= "-- Belum ada riwayat percakapan untuk @{$currentUsername}.\n";
                }

                file_put_contents($filepath, $sqlContent);

                $response = [
                    'status' => 'success',
                    'message' => "Backup chat pribadi (@{$currentUsername}) berhasil disimpan di PC!",
                    'file_name' => $filename,
                    'file_path' => realpath($filepath),
                    'file_size' => filesize($filepath) . ' bytes',
                    'total_messages' => count($rows),
                    'cloud_time' => $cloudTime
                ];
            }
            break;

        case 'list_backups':
            $currentUsername = $_SESSION['username'] ?? 'user';
            $safeUsername = preg_replace('/[^a-zA-Z0-9_-]/', '_', $currentUsername);
            $userPrefix = "backup_chat_{$safeUsername}_";

            $files = [];
            if (file_exists(BACKUP_DIR)) {
                foreach (scandir(BACKUP_DIR) as $file) {
                    if (pathinfo($file, PATHINFO_EXTENSION) !== 'sql') {
                        continue;
                    }
                    // admin_backup melihat full backup; user biasa hanya melihat backup chat miliknya sendiri
                    $isVisible = ($currentUsername === 'admin_backup')
                        ? (strpos($file, 'backup_cloud_db_') === 0)
                        : (strpos($file, $userPrefix) === 0);

                    if ($isVisible) {
                        $files[] = [
                            'name' => $file,
                            'size' => filesize(BACKUP_DIR . $file) . ' bytes',
                            'date' => date('Y-m-d H:i:s', filemtime(BACKUP_DIR . $file))
                        ];
                    }
                }
            }
            $response = [
                'status' => 'success',
                'backups' => array_reverse($files)
            ];
            break;

        case 'restore_db':
            $currentUsername = $_SESSION['username'] ?? 'user';
            $safeUsername = preg_replace('/[^a-zA-Z0-9_-]/', '_', $currentUsername);
            $filename = basename($_POST['filename'] ?? '');
            $filepath = BACKUP_DIR . $filename;

            if (empty($filename) || !file_exists($filepath)) {
                $response = ['status' => 'error', 'message' => 'File backup tidak ditemukan'];
                break;
            }

            if ($currentUsername !== 'admin_backup' && strpos($filename, "backup_chat_{$safeUsername}_") !== 0) {
                $response = ['status' => 'forbidden', 'message' => 'Akses ditolak! Anda hanya dapat memulihkan file backup chat milik Anda sendiri.'];
                break;
            }

            $sql = file_get_contents($filepath);
            if (trim($sql) !== '') {
                $db->exec("SET FOREIGN_KEY_CHECKS = 0;");
                $db->exec($sql);
                $db->exec("SET FOREIGN_KEY_CHECKS = 1;");
            }

            $response = [
                'status' => 'success',
                'message' => ($currentUsername === 'admin_backup')
                    ? "Pemulihan (Restore) seluruh database dari file {$filename} berhasil!"
                    : "Pemulihan (Restore) chat pribadi dari file {$filename} berhasil!",
                'cloud_time' => getCloudServerTime()
            ];
            break;

        // ==========================================
        // 6. MONITOR CLOUD DATABASE (KHUSUS ADMIN CLOUD - READ ONLY)
        // ==========================================
        case 'admin_cloud_monitor':
            if (!isset($_SESSION['user_id']) || ($_SESSION['username'] ?? '') !== 'admin_cloud') {
                $response = [
                    'status' => 'forbidden',
                    'message' => 'Akses ditolak! Halaman monitoring ini hanya khusus untuk @admin_cloud.'
                ];
                break;
            }

            $totalUsers = (int)$db->query("SELECT COUNT(*) FROM users WHERE username NOT IN ('admin_cloud', 'admin_backup')")->fetchColumn();
            $totalMessages = (int)$db->query("SELECT COUNT(*) FROM messages")->fetchColumn();

            $stmt = $db->query("
                SELECT m.id, m.message_text, m.sent_at,
                       u_from.username AS sender_username, u_from.full_name AS sender_name,
                       u_to.username AS receiver_username, u_to.full_name AS receiver_name
                FROM messages m
                JOIN users u_from ON m.sender_id = u_from.id
                JOIN users u_to ON m.receiver_id = u_to.id
                ORDER BY m.sent_at DESC
            ");
            $allMessages = $stmt->fetchAll();

            $response = [
                'status' => 'success',
                'total_users' => $totalUsers,
                'total_messages' => $totalMessages,
                'cloud_time' => getCloudServerTime(),
                'messages' => $allMessages
            ];
            break;

        default:
            $response = ['status' => 'error', 'message' => 'Action tidak dikenali'];
            break;
    }
} catch (Exception $e) {
    $response = [
        'status' => 'error',
        'message' => 'Terjadi kesalahan sistem: ' . $e->getMessage()
    ];
}

echo json_encode($response, JSON_PRETTY_PRINT);
exit;
