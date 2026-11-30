<?php
/**
 * CloudBackup CLI Micro-Unit Test
 * Validates bin/cloud_backup.php encrypted snapshot generation, plaintext cleanup,
 * CryptoService decryption, and retention pruning logic.
 */

require_once __DIR__ . '/../../TestCase.php';
require_once __DIR__ . '/../../../app/Services/CryptoService.php';
require_once __DIR__ . '/../../../app/Services/CloudBackupService.php';

class CloudBackupTest extends TestCase {
    private string $scriptPath;
    private string $logFile;
    private array $initialBackupFiles = [];
    private ?int $initialLogSize = null;
    private array $tempFiles = [];

    public function setUp(): void {
        parent::setUp();
        $this->scriptPath = BASE_DIR . DIRECTORY_SEPARATOR . 'bin' . DIRECTORY_SEPARATOR . 'cloud_backup.php';
        $this->logFile = STORAGE_DIR . DIRECTORY_SEPARATOR . 'logs' . DIRECTORY_SEPARATOR . 'cloud_backup.log';

        $this->initialBackupFiles = $this->listFiles(BACKUP_DIR);
        $this->initialLogSize = is_file($this->logFile) ? filesize($this->logFile) : null;
        $this->tempFiles = [];
    }

    public function tearDown(): void {
        foreach ($this->tempFiles as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
        }

        // Remove any new files created in storage/backups/ during the test
        $currentBackupFiles = $this->listFiles(BACKUP_DIR);
        foreach ($currentBackupFiles as $file) {
            if (!in_array($file, $this->initialBackupFiles, true) && is_file($file)) {
                @unlink($file);
            }
        }

        // Restore storage/logs/cloud_backup.log to its pre-test state
        if ($this->initialLogSize === null) {
            if (is_file($this->logFile)) {
                @unlink($this->logFile);
            }
        } elseif (is_file($this->logFile) && filesize($this->logFile) > $this->initialLogSize) {
            $fp = @fopen($this->logFile, 'c');
            if ($fp) {
                @ftruncate($fp, $this->initialLogSize);
                @fclose($fp);
            }
        }

        parent::tearDown();
    }

    private function listFiles(string $dir): array {
        if (!is_dir($dir)) {
            return [];
        }
        $entries = glob($dir . DIRECTORY_SEPARATOR . '*') ?: [];
        return array_values(array_filter($entries, 'is_file'));
    }

    private function runCloudBackup(string $flags): array {
        $cmd = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($this->scriptPath) . ' ' . $flags . ' 2>&1';
        $output = [];
        $exitCode = 1;
        exec($cmd, $output, $exitCode);
        return [
            'exitCode' => $exitCode,
            'output' => implode("\n", $output),
        ];
    }

    public function testDryRunNoSyncCreatesEncryptedBackupAndDecryptsCleanly(): void {
        $res = $this->runCloudBackup('--dry-run --no-sync');
        $this->assertSame(0, $res['exitCode'], "cloud_backup.php --dry-run --no-sync should exit 0. Output:\n" . $res['output']);

        $currentFiles = $this->listFiles(BACKUP_DIR);
        $newFiles = array_values(array_diff($currentFiles, $this->initialBackupFiles));

        $newEncFiles = array_values(array_filter($newFiles, fn($f) => preg_match('/^SecureFaculty_DB_.*\.enc$/', basename($f)) === 1));
        $this->assertCount(1, $newEncFiles, 'Exactly one encrypted SecureFaculty_DB_*.enc file must be created in storage/backups/');

        $newPlaintextFiles = array_values(array_filter($newFiles, fn($f) => preg_match('/\.(sql|sqlite)$/i', basename($f)) === 1));
        $this->assertCount(0, $newPlaintextFiles, 'No plaintext .sql or .sqlite dump files may remain in storage/backups/');

        $encFile = $newEncFiles[0];
        $this->assertTrue(file_exists($encFile) && filesize($encFile) > 0, 'Encrypted backup file must exist and be non-empty');

        $decrypted = CryptoService::decryptFileToMemory($encFile);
        $this->assertTrue($decrypted !== null && strlen($decrypted) > 0, 'CryptoService::decryptFileToMemory() must cleanly decrypt the backup');

        if (str_ends_with($encFile, '.sqlite.enc')) {
            $this->assertTrue(str_starts_with($decrypted, 'SQLite format 3'), 'Decrypted SQLite backup must have valid SQLite header');
        }
    }

    public function testRetentionPruningRemovesExpiredAndKeepsRecentBackups(): void {
        $retentionDays = (int)Env::get('CLOUD_BACKUP_RETENTION_DAYS', 30);
        if ($retentionDays <= 0) {
            $retentionDays = 30;
        }

        $expiredFile = BACKUP_DIR . DIRECTORY_SEPARATOR . 'db_backup_20200101_000000.test.enc';
        $recentFile = BACKUP_DIR . DIRECTORY_SEPARATOR . 'db_backup_20990101_000000.test.enc';
        $this->tempFiles[] = $expiredFile;
        $this->tempFiles[] = $recentFile;

        file_put_contents($expiredFile, 'EXPIRED_DUMMY_ENCRYPTED_BACKUP');
        file_put_contents($recentFile, 'RECENT_DUMMY_ENCRYPTED_BACKUP');

        touch($expiredFile, time() - (($retentionDays + 5) * 86400));
        touch($recentFile, time() - 3600);

        $res = $this->runCloudBackup('--no-sync');
        $this->assertSame(0, $res['exitCode'], "cloud_backup.php --no-sync should exit 0. Output:\n" . $res['output']);

        $this->assertFalse(file_exists($expiredFile), 'Expired db_backup_*.enc file older than retention days must be pruned');
        $this->assertTrue(file_exists($recentFile), 'Recent db_backup_*.enc file within retention window must be preserved');
    }

    public function testCloudBackupServiceReminderSettingsAndRecordRun(): void {
        $statePath = CloudBackupService::getStateFilePath();
        $origExists = is_file($statePath);
        $origContent = $origExists ? file_get_contents($statePath) : null;

        try {
            $bad = CloudBackupService::saveReminderSettings('25:99', true);
            $this->assertFalse($bad['success'], 'Invalid HH:MM reminder time must be rejected');

            $ok = CloudBackupService::saveReminderSettings('14:30', false);
            $this->assertTrue($ok['success']);
            $this->assertSame('14:30', $ok['state']['reminder_time']);
            $this->assertFalse($ok['state']['reminder_enabled']);

            $recorded = CloudBackupService::recordRun('success', 'SecureFaculty_DB_2026-11-30_143000.sql.enc', 'Synced OK');
            $this->assertSame(date('Y-m-d'), $recorded['last_backup_date']);
            $this->assertSame('SecureFaculty_DB_2026-11-30_143000.sql.enc', $recorded['last_backup_file']);
            $this->assertTrue(strlen(CloudBackupService::resolvePhpCliBinary()) > 0, 'PHP CLI binary must resolve');
        } finally {
            if ($origExists && $origContent !== null) {
                file_put_contents($statePath, $origContent);
            } elseif (is_file($statePath)) {
                @unlink($statePath);
            }
        }
    }
}
