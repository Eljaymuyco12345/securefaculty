<?php
/**
 * Cloud Backup & Daily Reminder API Endpoint (Dean Only)
 */
require_once __DIR__ . '/../../app/bootstrap.php';
require_once __DIR__ . '/../../app/Services/CloudBackupService.php';

header('Content-Type: application/json; charset=UTF-8');

if (!AuthService::check()) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Authentication required.']);
    exit;
}

if (!AuthService::isDean()) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Dean clearance required for cloud backups.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    echo json_encode([
        'status' => 'success',
        'state'  => CloudBackupService::getState(),
        'today'  => date('Y-m-d'),
    ]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Method not allowed.']);
    exit;
}

$raw = file_get_contents('php://input');
$input = json_decode($raw ?: '', true);
if (!is_array($input)) {
    $input = $_POST;
}

$csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($input['csrf_token'] ?? '');
if (!AuthService::verifyCsrfToken($csrfToken)) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Invalid or expired CSRF security token.']);
    exit;
}

$action = trim((string)($input['action'] ?? ''));

if ($action === 'save_settings') {
    $reminderTime = (string)($input['reminder_time'] ?? '12:00');
    $enabled = filter_var($input['reminder_enabled'] ?? true, FILTER_VALIDATE_BOOLEAN);
    $res = CloudBackupService::saveReminderSettings($reminderTime, $enabled);
    if (!$res['success']) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => $res['message']]);
        exit;
    }
    echo json_encode(['status' => 'success', 'message' => 'Backup reminder schedule saved.', 'state' => $res['state']]);
    exit;
}

if ($action === 'step_db_snapshot') {
    if (function_exists('set_time_limit')) {
        @set_time_limit(120);
    }
    $res = CloudBackupService::createEncryptedDbSnapshot();
    if (!$res['success']) {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => $res['message']]);
        exit;
    }
    echo json_encode([
        'status'   => 'success',
        'filename' => $res['filename'],
        'size_kb'  => $res['size_kb'],
        'message'  => $res['message'],
    ]);
    exit;
}

if (in_array($action, ['step_sync_db', 'step_sync_vault', 'step_sync_avatars'], true)) {
    if (function_exists('set_time_limit')) {
        @set_time_limit(180);
    }
    $map = [
        'step_sync_db'      => 'db',
        'step_sync_vault'   => 'vault',
        'step_sync_avatars' => 'avatars',
    ];
    $latestFile = trim((string)($input['filename'] ?? ''));
    $res = CloudBackupService::syncTargetToCloud($map[$action], $latestFile);
    if (!$res['success']) {
        http_response_code(500);
        echo json_encode([
            'status'  => 'error',
            'message' => $res['message'],
            'output'  => $res['output'] ?? '',
            'state'   => CloudBackupService::getState(),
        ]);
        exit;
    }
    echo json_encode([
        'status'  => 'success',
        'message' => $res['message'],
        'output'  => $res['output'] ?? '',
        'state'   => $res['state'] ?? CloudBackupService::getState(),
    ]);
    exit;
}

if ($action === 'run') {
    if (function_exists('set_time_limit')) {
        @set_time_limit(180);
    }
    $res = CloudBackupService::runCloudBackupNow();
    if (!$res['success']) {
        http_response_code(500);
        echo json_encode([
            'status'  => 'error',
            'message' => $res['message'],
            'output'  => $res['output'] ?? '',
            'state'   => $res['state'] ?? CloudBackupService::getState(),
        ]);
        exit;
    }
    echo json_encode([
        'status'  => 'success',
        'message' => $res['message'],
        'output'  => $res['output'] ?? '',
        'state'   => $res['state'] ?? CloudBackupService::getState(),
    ]);
    exit;
}

http_response_code(400);
echo json_encode(['status' => 'error', 'message' => 'Unsupported action.']);
