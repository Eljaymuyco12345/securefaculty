<?php
/**
 * SecureFaculty Automated Cloud Backup & Disaster Recovery CLI
 *
 * Usage:
 *   php bin/cloud_backup.php [--dry-run] [--no-sync] [--help]
 *
 * Flags:
 *   --dry-run   Create/verify local encrypted snapshot, preview pruning & rclone copy commands without uploading or deleting old backups.
 *   --no-sync   Skip rclone remote upload (local encrypted backup & retention pruning only).
 *   --help, -h  Display this help message.
 */

if (php_sapi_name() !== 'cli') {
    if (!headers_sent()) {
        http_response_code(403);
    }
    fwrite(STDERR, "Error: bin/cloud_backup.php can only be executed from the CLI.\n");
    exit(1);
}

$baseDir = dirname(__DIR__);

require_once $baseDir . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'config.php';
require_once $baseDir . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'Core' . DIRECTORY_SEPARATOR . 'Database.php';
require_once $baseDir . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'Services' . DIRECTORY_SEPARATOR . 'AuditLogger.php';
require_once $baseDir . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'Services' . DIRECTORY_SEPARATOR . 'CryptoService.php';
require_once $baseDir . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'Services' . DIRECTORY_SEPARATOR . 'BackupService.php';
require_once $baseDir . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'Services' . DIRECTORY_SEPARATOR . 'CloudBackupService.php';

// Parse CLI flags
$args = array_slice($argv ?? [], 1);
$dryRun = false;
$noSync = false;

foreach ($args as $arg) {
    switch ($arg) {
        case '--dry-run':
            $dryRun = true;
            break;
        case '--no-sync':
            $noSync = true;
            break;
        case '--help':
        case '-h':
            echo "SecureFaculty Cloud Backup CLI\n";
            echo "Usage: php bin/cloud_backup.php [--dry-run] [--no-sync] [--help]\n\n";
            echo "Options:\n";
            echo "  --dry-run   Preview retention pruning and print rclone copy commands without uploading.\n";
            echo "  --no-sync   Perform local encrypted backup and pruning only; skip rclone sync.\n";
            echo "  --help, -h  Show this help message.\n";
            exit(0);
        default:
            fwrite(STDERR, "Warning: Unknown argument '{$arg}' ignored.\n");
            break;
    }
}

$logDir = STORAGE_DIR . DIRECTORY_SEPARATOR . 'logs';
if (!is_dir($logDir) && !mkdir($logDir, 0755, true) && !is_dir($logDir)) {
    fwrite(STDERR, "Fatal: Unable to create log directory: {$logDir}\n");
    exit(1);
}
$logFile = $logDir . DIRECTORY_SEPARATOR . 'cloud_backup.log';

/**
 * Append a structured timestamped entry to cloud_backup.log and echo to console.
 */
function cloudBackupLog(string $level, string $message, string $logFile): void {
    $timestamp = date('Y-m-d H:i:s');
    $line = "[{$timestamp}] [{$level}] {$message}" . PHP_EOL;
    @file_put_contents($logFile, $line, FILE_APPEND | LOCK_EX);
    if ($level === 'ERROR') {
        fwrite(STDERR, $line);
    } else {
        fwrite(STDOUT, $line);
    }
}

/**
 * Check whether the configured rclone binary is available on the system.
 */
function isRcloneAvailable(string $binary): bool {
    if ($binary === '') {
        return false;
    }

    // Explicit path check
    if (strpbrk($binary, '/\\') !== false || file_exists($binary)) {
        return is_file($binary) && (PHP_OS_FAMILY === 'Windows' || is_executable($binary));
    }

    $cmd = PHP_OS_FAMILY === 'Windows'
        ? 'where ' . escapeshellarg($binary) . ' 2>NUL'
        : 'command -v ' . escapeshellarg($binary) . ' >/dev/null 2>&1';

    $output = [];
    $exitCode = 1;
    @exec($cmd, $output, $exitCode);
    return $exitCode === 0;
}

$modeLabel = ($dryRun ? 'DRY-RUN' : 'LIVE') . ($noSync ? ' + NO-SYNC' : '');
cloudBackupLog('INFO', "Starting SecureFaculty cloud backup pipeline ({$modeLabel}).", $logFile);

// Validate AES-256 master key before attempting encryption
$aesKeyHex = defined('AES_KEY_HEX') ? trim((string)AES_KEY_HEX) : '';
if (strlen($aesKeyHex) !== 64 || !ctype_xdigit($aesKeyHex)) {
    cloudBackupLog(
        'ERROR',
        'Invalid or missing SECUREFACULTY_MASTER_KEY (must be a 64-character hex string). Aborting backup.',
        $logFile
    );
    exit(1);
}

$snapshotPath = '';
$encryptedPath = '';

try {
    // Step 1: Create fresh database snapshot (SQLite or MySQL via BackupService)
    $backupResult = BackupService::createBackup();
    if (empty($backupResult['success']) || empty($backupResult['filepath'])) {
        $errMsg = $backupResult['message'] ?? 'Unknown BackupService failure.';
        throw new RuntimeException("Database snapshot failed: {$errMsg}");
    }

    $snapshotPath = $backupResult['filepath'];
    $ext = pathinfo($snapshotPath, PATHINFO_EXTENSION) ?: 'db';

    if (defined('DB_DRIVER') && DB_DRIVER === 'mysql' && $ext === 'sqlite') {
        cloudBackupLog(
            'WARN',
            'DB_DRIVER is set to mysql, but MySQL was unreachable so Plan B SQLite fallback was backed up instead. Start XAMPP MySQL to back up MySQL.',
            $logFile
        );
    }

    $encryptedFilename = 'SecureFaculty_DB_' . date('Y-m-d_His') . '.' . $ext . '.enc';
    $encryptedPath = BACKUP_DIR . DIRECTORY_SEPARATOR . $encryptedFilename;

    cloudBackupLog(
        'INFO',
        "Created temporary plaintext snapshot ({$backupResult['filename']}, {$backupResult['size_kb']} KB). Encrypting with AES-256-CBC...",
        $logFile
    );

    // Step 2: Encrypt snapshot with CryptoService::encryptFile()
    if (!CryptoService::encryptFile($snapshotPath, $encryptedPath)) {
        throw new RuntimeException("CryptoService::encryptFile() failed for {$snapshotPath}.");
    }

    if (!is_file($encryptedPath) || filesize($encryptedPath) === 0) {
        throw new RuntimeException("Encrypted backup file is missing or empty: {$encryptedPath}");
    }

    $encSizeKb = round(filesize($encryptedPath) / 1024, 2);
    cloudBackupLog('INFO', "Encrypted database backup saved: {$encryptedFilename} ({$encSizeKb} KB).", $logFile);
} catch (Throwable $e) {
    cloudBackupLog('ERROR', $e->getMessage(), $logFile);
    if ($snapshotPath !== '' && is_file($snapshotPath)) {
        @unlink($snapshotPath);
    }
    exit(1);
} finally {
    // Immediately delete temporary plaintext snapshot
    if ($snapshotPath !== '' && is_file($snapshotPath)) {
        if (@unlink($snapshotPath)) {
            cloudBackupLog('INFO', 'Removed temporary plaintext snapshot immediately after encryption.', $logFile);
        } else {
            cloudBackupLog('WARN', "Failed to delete temporary plaintext snapshot: {$snapshotPath}", $logFile);
        }
    }
}

// Step 3: Prune encrypted backups older than CLOUD_BACKUP_RETENTION_DAYS (default 30)
$rawRetention = Env::get('CLOUD_BACKUP_RETENTION_DAYS', 30);
$retentionDays = (int)$rawRetention;
if ($retentionDays <= 0) {
    $retentionDays = 30;
}
$cutoffTimestamp = time() - ($retentionDays * 86400);
$encFiles = array_merge(
    glob(BACKUP_DIR . DIRECTORY_SEPARATOR . 'SecureFaculty_DB_*.enc') ?: [],
    glob(BACKUP_DIR . DIRECTORY_SEPARATOR . 'db_backup_*.enc') ?: []
);
$prunedCount = 0;

foreach ($encFiles as $file) {
    if (!is_file($file)) {
        continue;
    }
    $mtime = @filemtime($file);
    if ($mtime !== false && $mtime < $cutoffTimestamp) {
        $basename = basename($file);
        if ($dryRun) {
            cloudBackupLog('INFO', "[DRY-RUN] Would prune expired backup (>{$retentionDays}d): {$basename}", $logFile);
        } else {
            if (@unlink($file)) {
                $prunedCount++;
                cloudBackupLog('INFO', "Pruned expired backup (>{$retentionDays}d): {$basename}", $logFile);
            } else {
                cloudBackupLog('WARN', "Could not delete expired backup: {$basename}", $logFile);
            }
        }
    }
}

if (!$dryRun) {
    cloudBackupLog('INFO', "Retention pruning complete (retention={$retentionDays} days, removed={$prunedCount}).", $logFile);
}

// Step 4: Record AuditLogger entry if DB is available
try {
    $auditDetails = sprintf(
        'Automated cloud backup completed (%s): %s (%.2f KB), pruned=%d, sync=%s',
        $modeLabel,
        basename($encryptedPath),
        round(filesize($encryptedPath) / 1024, 2),
        $prunedCount,
        $noSync ? 'skipped(--no-sync)' : ($dryRun ? 'dry-run' : 'enabled')
    );
    AuditLogger::log('SYSTEM_BACKUP', $auditDetails);
    cloudBackupLog('INFO', 'Recorded SYSTEM_BACKUP audit log entry.', $logFile);
} catch (Throwable $ae) {
    cloudBackupLog('WARN', 'AuditLogger skipped (database unavailable): ' . $ae->getMessage(), $logFile);
}

// Step 5: Remote rclone sync (append-only `rclone copy`, never `rclone sync` with delete)
if ($noSync) {
    cloudBackupLog('INFO', 'Remote cloud sync skipped (--no-sync flag provided).', $logFile);
    cloudBackupLog('INFO', 'Backup pipeline finished successfully.', $logFile);
    exit(0);
}

$remote = trim((string)Env::get('CLOUD_BACKUP_REMOTE', ''));
if ($remote === '') {
    cloudBackupLog('WARN', 'CLOUD_BACKUP_REMOTE is not configured; skipping remote cloud sync. Local encrypted backup succeeded.', $logFile);
    if (!$dryRun) {
        CloudBackupService::recordRun('warning', basename($encryptedPath), 'Local encrypted backup succeeded, but CLOUD_BACKUP_REMOTE is not configured.');
    }
    exit(0);
}
$remote = rtrim($remote, '/');

$rcloneConfigArg = trim((string)Env::get('RCLONE_BINARY', 'rclone')) ?: 'rclone';
$rcloneResolved = CloudBackupService::resolveRcloneBinary($rcloneConfigArg);
$rcloneBin = $rcloneResolved ?? $rcloneConfigArg;
$rcloneFound = ($rcloneResolved !== null);
$rcloneConfPath = CloudBackupService::resolveRcloneConfig();

$syncTargets = [
    [
        'label' => 'db',
        'src' => BACKUP_DIR,
        'dst' => $remote . '/db',
        'flags' => ['--include', 'SecureFaculty_DB_*.enc'],
    ],
    [
        'label' => 'vault',
        'src' => VAULT_DIR,
        'dst' => $remote . '/vault',
        'flags' => ['--exclude', '.gitkeep'],
    ],
    [
        'label' => 'avatars',
        'src' => BASE_DIR . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'avatars',
        'dst' => $remote . '/avatars',
        'flags' => ['--exclude', '.gitkeep'],
    ],
];

if (!$dryRun && !$rcloneFound) {
    cloudBackupLog(
        'WARN',
        "rclone binary '{$rcloneConfigArg}' is not installed or not in PATH. Local encrypted backup succeeded, but remote upload was skipped.",
        $logFile
    );
    CloudBackupService::recordRun('warning', basename($encryptedPath), "rclone binary '{$rcloneConfigArg}' not found. Local backup succeeded, but Google Drive upload was skipped.");
    exit(0);
}

if ($dryRun && !$rcloneFound) {
    cloudBackupLog('WARN', "[DRY-RUN] Note: rclone binary '{$rcloneConfigArg}' was not found on this host.", $logFile);
}

$syncFailed = false;
foreach ($syncTargets as $target) {
    $src = $target['src'];
    $dst = $target['dst'];

    if (!is_dir($src)) {
        cloudBackupLog('WARN', "Source directory missing for '{$target['label']}', skipping: {$src}", $logFile);
        continue;
    }

    $extraFlags = '';
    if ($rcloneConfPath !== null) {
        $extraFlags .= ' --config ' . escapeshellarg($rcloneConfPath);
    }
    if (!empty($target['flags']) && is_array($target['flags'])) {
        $extraFlags .= ' ' . implode(' ', array_map('escapeshellarg', $target['flags']));
    }

    $cmd = sprintf(
        '%s copy %s %s%s',
        escapeshellarg($rcloneBin),
        escapeshellarg($src),
        escapeshellarg($dst),
        $extraFlags
    );

    if ($dryRun) {
        cloudBackupLog('INFO', "[DRY-RUN] {$cmd}", $logFile);
        continue;
    }

    cloudBackupLog('INFO', "Running remote copy ({$target['label']}): {$cmd}", $logFile);
    $cmdOutput = [];
    $cmdExit = 0;
    exec($cmd . ' 2>&1', $cmdOutput, $cmdExit);

    if ($cmdExit !== 0) {
        $syncFailed = true;
        $detail = implode(' | ', $cmdOutput);
        cloudBackupLog('ERROR', "rclone copy failed for '{$target['label']}' (exit {$cmdExit}): {$detail}", $logFile);
    } else {
        cloudBackupLog('INFO', "rclone copy succeeded for '{$target['label']}' -> {$dst}", $logFile);
    }
}

if ($syncFailed) {
    cloudBackupLog('ERROR', 'Cloud backup pipeline finished with remote sync errors.', $logFile);
    if (!$dryRun) {
        CloudBackupService::recordRun('error', basename($encryptedPath), 'Cloud sync failed. Check storage/logs/cloud_backup.log.');
    }
    exit(1);
}

cloudBackupLog('INFO', 'Cloud backup pipeline finished successfully.', $logFile);
if (!$dryRun) {
    CloudBackupService::recordRun('success', basename($encryptedPath), 'Encrypted DB & vault synced to Google Drive.');
}
exit(0);
