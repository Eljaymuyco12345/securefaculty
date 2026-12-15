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
                    responded_at DATETIME NULL
                )
            ");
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
                    INDEX idx_cert_dean (certificate_id, dean_id),
                    INDEX idx_faculty_status (faculty_id, status)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");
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
}
