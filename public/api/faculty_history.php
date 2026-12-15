<?php
/**
 * API Endpoint: Faculty Personal History
 * Returns a faculty member's profile, uploaded records, and audit activity timeline.
 */
require_once __DIR__ . '/../../app/bootstrap.php';

header('Content-Type: application/json');

if (!AuthService::check()) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Authentication required.']);
    exit;
}

$currentUserId = (int)($_SESSION['user_id'] ?? 0);
$isDean = AuthService::isDean();
$targetUserId = isset($_GET['user_id']) ? (int)$_GET['user_id'] : $currentUserId;

if (!$isDean && $targetUserId !== $currentUserId) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Access denied.']);
    exit;
}

$user = UserDAO::find($targetUserId);
if (!$user) {
    http_response_code(404);
    echo json_encode(['status' => 'error', 'message' => 'Faculty member not found.']);
    exit;
}

unset($user['password_hash']);

try {
    $certificates = CertificateDAO::getForFaculty($targetUserId);

    $pdo = Database::getConnection();
    $stmtLogs = $pdo->prepare("
        SELECT action, details, ip_address, created_at
        FROM audit_logs
        WHERE user_id = ?
          AND action NOT IN ('LOGIN_SUCCESS', 'LOGIN_FAILED', 'LOGOUT', 'SESSION_TIMEOUT')
        ORDER BY created_at DESC
        LIMIT 50
    ");
    $stmtLogs->execute([$targetUserId]);
    $activities = $stmtLogs->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'status' => 'success',
        'user' => [
            'id' => (int)$user['id'],
            'username' => $user['username'],
            'full_name' => $user['full_name'],
            'email' => $user['email'] ?? '',
            'department' => $user['department'] ?? '',
            'academic_rank' => $user['academic_rank'] ?? '',
            'role' => $user['role'],
            'created_at' => $user['created_at'] ?? ''
        ],
        'certificates' => $certificates,
        'activities' => $activities
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
