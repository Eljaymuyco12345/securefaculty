<?php
/**
 * DownloadRequestDAO
 * Manages Dean-to-Faculty download permission requests (Request & Approve workflow).
 */
class DownloadRequestDAO {
    private static function ensureTable(): void {
        $pdo = Database::getConnection();
        $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        if ($driver === 'sqlite') {
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS download_requests (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    certificate_id INTEGER NOT NULL,
                    dean_id INTEGER NOT NULL,
                    faculty_id INTEGER NOT NULL,
                    status TEXT NOT NULL DEFAULT 'pending',
                    reason TEXT NULL,
                    requested_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                    responded_at DATETIME NULL,
                    dean_notified INTEGER NOT NULL DEFAULT 0
                )
            ");
            $cols = $pdo->query("PRAGMA table_info(download_requests)")->fetchAll(PDO::FETCH_ASSOC);
            $hasNotified = false;
            foreach ($cols as $col) {
                if (($col['name'] ?? '') === 'dean_notified') {
                    $hasNotified = true;
                    break;
                }
            }
            if (!$hasNotified) {
                $pdo->exec("ALTER TABLE download_requests ADD COLUMN dean_notified INTEGER NOT NULL DEFAULT 0");
            }
        } else {
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS download_requests (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    certificate_id INT NOT NULL,
                    dean_id INT NOT NULL,
                    faculty_id INT NOT NULL,
                    status VARCHAR(20) NOT NULL DEFAULT 'pending',
                    reason TEXT NULL,
                    requested_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                    responded_at DATETIME NULL,
                    dean_notified TINYINT(1) NOT NULL DEFAULT 0,
                    INDEX idx_cert_dean (certificate_id, dean_id),
                    INDEX idx_faculty_status (faculty_id, status)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");
            $colCheck = $pdo->query("SHOW COLUMNS FROM download_requests LIKE 'dean_notified'")->fetch(PDO::FETCH_ASSOC);
            if (!$colCheck) {
                $pdo->exec("ALTER TABLE download_requests ADD COLUMN dean_notified TINYINT(1) NOT NULL DEFAULT 0");
            }
        }
    }

    public static function getStatus(int $certificateId, int $deanId): ?array {
        self::ensureTable();
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("
            SELECT * FROM download_requests
            WHERE certificate_id = ? AND dean_id = ?
            ORDER BY id DESC LIMIT 1
        ");
        $stmt->execute([$certificateId, $deanId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public static function isApproved(int $certificateId, int $deanId): bool {
        $row = self::getStatus($certificateId, $deanId);
        return $row !== null && ($row['status'] ?? '') === 'approved';
    }

    public static function createRequest(int $certificateId, int $deanId, int $facultyId, string $reason = ''): int {
        self::ensureTable();
        $existing = self::getStatus($certificateId, $deanId);
        if ($existing && in_array($existing['status'], ['pending', 'approved'], true)) {
            return (int)$existing['id'];
        }
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("
            INSERT INTO download_requests (certificate_id, dean_id, faculty_id, status, reason)
            VALUES (?, ?, ?, 'pending', ?)
        ");
        $stmt->execute([$certificateId, $deanId, $facultyId, trim($reason) !== '' ? trim($reason) : null]);
        return (int)$pdo->lastInsertId();
    }

    public static function getForFaculty(int $facultyId): array {
        self::ensureTable();
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("
            SELECT dr.*, c.title AS certificate_title, c.file_type,
                   u.full_name AS dean_name, u.username AS dean_username
            FROM download_requests dr
            JOIN certificates c ON c.id = dr.certificate_id
            JOIN users u ON u.id = dr.dean_id
            WHERE dr.faculty_id = ?
            ORDER BY CASE WHEN dr.status = 'pending' THEN 0 ELSE 1 END, dr.id DESC
            LIMIT 50
        ");
        $stmt->execute([$facultyId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function countPendingForFaculty(int $facultyId): int {
        self::ensureTable();
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM download_requests WHERE faculty_id = ? AND status = 'pending'");
        $stmt->execute([$facultyId]);
        return (int)$stmt->fetchColumn();
    }

    public static function respond(int $requestId, int $facultyId, string $decision): bool {
        self::ensureTable();
        if (!in_array($decision, ['approved', 'denied'], true)) {
            return false;
        }
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("
            UPDATE download_requests
            SET status = ?, responded_at = CURRENT_TIMESTAMP
            WHERE id = ? AND faculty_id = ? AND status = 'pending'
        ");
        $stmt->execute([$decision, $requestId, $facultyId]);
        return $stmt->rowCount() > 0;
    }

    public static function getDeanNotifications(int $deanId): array {
        self::ensureTable();
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("
            SELECT dr.id, dr.certificate_id, dr.dean_id, dr.faculty_id, dr.status,
                   dr.responded_at, dr.dean_notified,
                   c.title AS certificate_title,
                   u.full_name AS faculty_name
            FROM download_requests dr
            JOIN certificates c ON c.id = dr.certificate_id
            JOIN users u ON u.id = dr.faculty_id
            WHERE dr.dean_id = ? AND dr.status IN ('approved', 'denied')
            ORDER BY dr.responded_at DESC, dr.id DESC
            LIMIT 30
        ");
        $stmt->execute([$deanId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function markDeanNotificationsRead(int $deanId): void {
        self::ensureTable();
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("
            UPDATE download_requests
            SET dean_notified = 1
            WHERE dean_id = ? AND status IN ('approved', 'denied') AND dean_notified = 0
        ");
        $stmt->execute([$deanId]);
    }
}
