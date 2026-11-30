<?php
/**
 * CloudBackupService
 * Manages cloud backup state, daily reminder schedule, and PHP CLI resolution
 * for triggering bin/cloud_backup.php from both CLI and the Dean Dashboard.
 */

require_once __DIR__ . '/../config.php';

class CloudBackupService {
    public static function getStateFilePath(): string {
        return STORAGE_DIR . DIRECTORY_SEPARATOR . 'logs' . DIRECTORY_SEPARATOR . 'cloud_backup_state.json';
    }

    public static function getDefaultState(): array {
        return [
            'reminder_enabled' => true,
            'reminder_time'    => '12:00',
            'last_backup_at'   => null,
            'last_backup_date' => null,
            'last_backup_file' => null,
            'last_status'      => null,
            'last_message'     => null,
        ];
    }

    public static function getState(): array {
        $defaults = self::getDefaultState();
        $path = self::getStateFilePath();
        if (!is_file($path)) {
            return $defaults;
        }

        $raw = @file_get_contents($path);
        if ($raw === false || trim($raw) === '') {
            return $defaults;
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return $defaults;
        }

        return array_merge($defaults, $decoded);
    }

    public static function saveState(array $state): bool {
        $path = self::getStateFilePath();
        $dir = dirname($path);
        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            return false;
        }
        $merged = array_merge(self::getDefaultState(), $state);
        return @file_put_contents($path, json_encode($merged, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), LOCK_EX) !== false;
    }

    public static function saveReminderSettings(string $reminderTime, bool $enabled): array {
        $reminderTime = trim($reminderTime);
        if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $reminderTime)) {
            return ['success' => false, 'message' => 'Invalid reminder time format. Use HH:MM (24-hour).'];
        }

        $state = self::getState();
        $state['reminder_time'] = $reminderTime;
        $state['reminder_enabled'] = $enabled;

        if (!self::saveState($state)) {
            return ['success' => false, 'message' => 'Failed to persist backup reminder settings.'];
        }

        return ['success' => true, 'state' => $state];
    }

    public static function recordRun(string $status, ?string $backupFile, string $message): array {
        $state = self::getState();
        if ($status === 'success') {
            $state['last_backup_at'] = date('Y-m-d H:i:s');
            $state['last_backup_date'] = date('Y-m-d');
            if ($backupFile !== null && $backupFile !== '') {
                $state['last_backup_file'] = $backupFile;
            }
        }
        $state['last_status'] = $status;
        $state['last_message'] = $message;

        self::saveState($state);
        return $state;
    }

    /**
     * Resolve a valid PHP CLI binary (handles Apache mod_php where PHP_BINARY is httpd.exe).
     */
    public static function resolvePhpCliBinary(): string {
        $candidates = [];
        if (defined('PHP_BINARY') && PHP_BINARY !== '' && stripos(basename(PHP_BINARY), 'php') === 0) {
            $candidates[] = PHP_BINARY;
        }
        if (defined('PHP_BINDIR') && PHP_BINDIR !== '') {
            $exe = PHP_OS_FAMILY === 'Windows' ? 'php.exe' : 'php';
            $candidates[] = PHP_BINDIR . DIRECTORY_SEPARATOR . $exe;
        }
        if (PHP_OS_FAMILY === 'Windows') {
            $candidates[] = 'C:\\xampp\\php\\php.exe';
        }

        foreach ($candidates as $path) {
            if (is_file($path)) {
                return $path;
            }
        }
        return 'php';
    }

    /**
     * Resolve the rclone binary path, including Windows WinGet package locations
     * when Apache/XAMPP has a stale PATH.
     */
    public static function resolveRcloneBinary(string $configured = 'rclone'): ?string {
        $configured = trim($configured) ?: 'rclone';

        if (strpbrk($configured, '/\\') !== false || file_exists($configured)) {
            return (is_file($configured) && (PHP_OS_FAMILY === 'Windows' || is_executable($configured)))
                ? $configured
                : null;
        }

        $cmd = PHP_OS_FAMILY === 'Windows'
            ? 'where ' . escapeshellarg($configured) . ' 2>NUL'
            : 'command -v ' . escapeshellarg($configured) . ' 2>/dev/null';

        $out = [];
        $code = 1;
        @exec($cmd, $out, $code);
        if ($code === 0 && !empty($out[0]) && is_file(trim($out[0]))) {
            return trim($out[0]);
        }

        if (PHP_OS_FAMILY === 'Windows') {
            $patterns = [
                'C:\\Program Files\\rclone\\rclone.exe',
                'C:\\rclone\\rclone.exe',
            ];
            $localAppData = getenv('LOCALAPPDATA');
            if (is_string($localAppData) && $localAppData !== '') {
                $patterns[] = $localAppData . '\\Microsoft\\WinGet\\Links\\rclone.exe';
                $patterns[] = $localAppData . '\\Microsoft\\WinGet\\Packages\\Rclone.Rclone*\\*\\rclone.exe';
            }
            $patterns[] = 'C:\\Users\\*\\AppData\\Local\\Microsoft\\WinGet\\Links\\rclone.exe';
            $patterns[] = 'C:\\Users\\*\\AppData\\Local\\Microsoft\\WinGet\\Packages\\Rclone.Rclone*\\*\\rclone.exe';

            foreach ($patterns as $pattern) {
                if (str_contains($pattern, '*')) {
                    $matches = glob($pattern) ?: [];
                    foreach ($matches as $match) {
                        if (is_file($match)) {
                            return $match;
                        }
                    }
                } elseif (is_file($pattern)) {
                    return $pattern;
                }
            }
        }

        return null;
    }

    /**
     * Locate rclone.conf so Apache/XAMPP background runs find the user's configured remotes.
     */
    public static function resolveRcloneConfig(): ?string {
        $envConfig = trim((string)Env::get('RCLONE_CONFIG', ''));
        if ($envConfig !== '' && is_file($envConfig)) {
            return $envConfig;
        }

        if (PHP_OS_FAMILY === 'Windows') {
            $candidates = [];
            $appData = getenv('APPDATA');
            if (is_string($appData) && $appData !== '') {
                $candidates[] = $appData . '\\rclone\\rclone.conf';
            }
            $candidates[] = 'C:\\Users\\*\\AppData\\Roaming\\rclone\\rclone.conf';

            foreach ($candidates as $pattern) {
                if (str_contains($pattern, '*')) {
                    $matches = glob($pattern) ?: [];
                    foreach ($matches as $match) {
                        if (is_file($match)) {
                            return $match;
                        }
                    }
                } elseif (is_file($pattern)) {
                    return $pattern;
                }
            }
        } else {
            $home = getenv('HOME');
            if (is_string($home) && $home !== '') {
                $conf = rtrim($home, '/') . '/.config/rclone/rclone.conf';
                if (is_file($conf)) {
                    return $conf;
                }
            }
        }

        return null;
    }

    /**
     * Execute bin/cloud_backup.php synchronously and return structured result.
     */
    public static function runCloudBackupNow(): array {
        $script = BASE_DIR . DIRECTORY_SEPARATOR . 'bin' . DIRECTORY_SEPARATOR . 'cloud_backup.php';
        if (!is_file($script)) {
            return ['success' => false, 'message' => 'Cloud backup script not found.', 'output' => ''];
        }

        $phpBin = self::resolvePhpCliBinary();
        $cmd = escapeshellarg($phpBin) . ' ' . escapeshellarg($script) . ' 2>&1';

        $output = [];
        $exitCode = 1;
        @exec($cmd, $output, $exitCode);

        $outputText = implode("\n", $output);
        $state = self::getState();

        if ($exitCode !== 0 || ($state['last_status'] ?? '') !== 'success') {
            return [
                'success' => false,
                'message' => $state['last_message'] ?: 'Cloud backup did not complete remote upload. Check log below.',
                'output'  => $outputText,
                'state'   => $state,
            ];
        }

        return [
            'success' => true,
            'message' => $state['last_message'] ?: 'Cloud backup completed and synced to Google Drive.',
            'output'  => $outputText,
            'state'   => $state,
        ];
    }

    /**
     * Step 1: Create & AES-256 encrypt a fresh DB snapshot and prune expired local backups.
     */
    public static function createEncryptedDbSnapshot(): array {
        require_once __DIR__ . '/CryptoService.php';
        require_once __DIR__ . '/BackupService.php';
        require_once __DIR__ . '/AuditLogger.php';

        $aesKeyHex = defined('AES_KEY_HEX') ? trim((string)AES_KEY_HEX) : '';
        if (strlen($aesKeyHex) !== 64 || !ctype_xdigit($aesKeyHex)) {
            return ['success' => false, 'message' => 'Encryption key (SECUREFACULTY_MASTER_KEY) is missing or invalid.'];
        }

        $snapshotPath = '';
        try {
            $backupResult = BackupService::createBackup();
            if (empty($backupResult['success']) || empty($backupResult['filepath'])) {
                return ['success' => false, 'message' => $backupResult['message'] ?? 'Unable to create database snapshot.'];
            }

            $snapshotPath = $backupResult['filepath'];
            $ext = pathinfo($snapshotPath, PATHINFO_EXTENSION) ?: 'db';
            $encryptedFilename = 'SecureFaculty_DB_' . date('Y-m-d_His') . '.' . $ext . '.enc';
            $encryptedPath = BACKUP_DIR . DIRECTORY_SEPARATOR . $encryptedFilename;

            if (!CryptoService::encryptFile($snapshotPath, $encryptedPath) || !is_file($encryptedPath) || filesize($encryptedPath) === 0) {
                return ['success' => false, 'message' => 'Failed to encrypt database snapshot.'];
            }

            $retentionDays = max(1, (int)Env::get('CLOUD_BACKUP_RETENTION_DAYS', 30));
            $cutoff = time() - ($retentionDays * 86400);
            $encFiles = array_merge(
                glob(BACKUP_DIR . DIRECTORY_SEPARATOR . 'SecureFaculty_DB_*.enc') ?: [],
                glob(BACKUP_DIR . DIRECTORY_SEPARATOR . 'db_backup_*.enc') ?: []
            );
            foreach ($encFiles as $file) {
                if (is_file($file) && @filemtime($file) < $cutoff) {
                    @unlink($file);
                }
            }

            try {
                AuditLogger::log('SYSTEM_BACKUP', "Cloud backup encrypted DB snapshot: {$encryptedFilename}");
            } catch (Throwable $ignored) {}

            return [
                'success'  => true,
                'filename' => $encryptedFilename,
                'size_kb'  => round(filesize($encryptedPath) / 1024, 2),
                'message'  => 'Database snapshot encrypted.',
            ];
        } catch (Throwable $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        } finally {
            if ($snapshotPath !== '' && is_file($snapshotPath)) {
                @unlink($snapshotPath);
            }
        }
    }

    /**
     * Step 2-4: Upload a single target ('db', 'vault', or 'avatars') to Google Drive via rclone copy.
     */
    public static function syncTargetToCloud(string $targetKey, string $latestBackupFile = ''): array {
        $remote = trim((string)Env::get('CLOUD_BACKUP_REMOTE', ''));
        if ($remote === '') {
            return ['success' => false, 'message' => 'Google Drive destination (CLOUD_BACKUP_REMOTE) is not configured in .env.'];
        }
        $remote = rtrim($remote, '/');

        $rcloneBin = self::resolveRcloneBinary((string)Env::get('RCLONE_BINARY', 'rclone'));
        if ($rcloneBin === null) {
            return ['success' => false, 'message' => 'rclone is not installed or could not be found on this server.'];
        }

        $targets = [
            'db' => [
                'src'   => BACKUP_DIR,
                'dst'   => $remote . '/db',
                'flags' => ['--include', 'SecureFaculty_DB_*.enc'],
                'label' => 'Database backup',
            ],
            'vault' => [
                'src'   => VAULT_DIR,
                'dst'   => $remote . '/vault',
                'flags' => ['--exclude', '.gitkeep'],
                'label' => 'Encrypted vault documents',
            ],
            'avatars' => [
                'src'   => BASE_DIR . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'avatars',
                'dst'   => $remote . '/avatars',
                'flags' => ['--exclude', '.gitkeep'],
                'label' => 'Profile photos',
            ],
        ];

        if (!isset($targets[$targetKey])) {
            return ['success' => false, 'message' => 'Invalid backup target.'];
        }

        $t = $targets[$targetKey];
        if (!is_dir($t['src'])) {
            return ['success' => true, 'message' => "{$t['label']} folder is empty, skipped.", 'output' => ''];
        }

        $extraFlags = '';
        $confPath = self::resolveRcloneConfig();
        if ($confPath !== null) {
            $extraFlags .= ' --config ' . escapeshellarg($confPath);
        }
        foreach ($t['flags'] as $flag) {
            $extraFlags .= ' ' . escapeshellarg($flag);
        }

        $cmd = escapeshellarg($rcloneBin) . ' copy ' . escapeshellarg($t['src']) . ' ' . escapeshellarg($t['dst']) . $extraFlags . ' 2>&1';
        $output = [];
        $exitCode = 1;
        @exec($cmd, $output, $exitCode);

        $outputText = implode("\n", $output);
        if ($exitCode !== 0) {
            self::recordRun('error', $latestBackupFile ?: null, "Failed uploading {$t['label']} to Google Drive.");
            return [
                'success' => false,
                'message' => "Failed uploading {$t['label']} to Google Drive.",
                'output'  => $outputText,
            ];
        }

        $state = self::getState();
        if ($targetKey === 'avatars') {
            $state = self::recordRun('success', $latestBackupFile ?: null, 'Your database, encrypted documents, and profile photos are safely backed up to Google Drive.');
        }

        return [
            'success' => true,
            'message' => "{$t['label']} uploaded.",
            'output'  => $outputText,
            'state'   => $state,
        ];
    }
}
