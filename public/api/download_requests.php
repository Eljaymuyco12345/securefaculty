<?php
/**
 * API Endpoint: Dean-to-Faculty Download Permission Requests
 */
require_once __DIR__ . '/../../app/bootstrap.php';

header('Content-Type: application/json');

if (!AuthService::check()) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Authentication required.']);
    exit;
}

$userId = (int)($_SESSION['user_id'] ?? 0);
$isDean = AuthService::isDean();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    $action = $_GET['action'] ?? '';
    if ($action === 'status') {
        $certId = (int)($_GET['certificate_id'] ?? 0);
        if ($certId <= 0) {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'Invalid certificate ID.']);
            exit;
        }
        $cert = CertificateModel::find($certId);
        if (!$cert) {
            http_response_code(404);
            echo json_encode(['status' => 'error', 'message' => 'Certificate not found.']);
            exit;
        }
        $isOwner = ((int)($cert['faculty_id'] ?? $cert['user_id'] ?? 0) === $userId);
        if (!$isDean || $isOwner) {
            echo json_encode(['status' => 'success', 'permission' => 'approved', 'is_owner' => $isOwner]);
            exit;
        }
        $req = DownloadRequestDAO::getStatus($certId, $userId);
        echo json_encode([
            'status' => 'success',
            'permission' => $req ? $req['status'] : 'none',
            'is_owner' => false,
            'request' => $req
        ]);
        exit;
    }

    if ($action === 'list') {
        $requests = DownloadRequestDAO::getForFaculty($userId);
        $pendingCount = DownloadRequestDAO::countPendingForFaculty($userId);
        echo json_encode([
            'status' => 'success',
            'pending_count' => $pendingCount,
            'requests' => $requests
        ]);
        exit;
    }

    if ($action === 'dean_notifications') {
        if (!$isDean) {
            http_response_code(403);
            echo json_encode(['status' => 'error', 'message' => 'Only the Dean can view download request notifications.']);
            exit;
        }
        $notifications = DownloadRequestDAO::getDeanNotifications($userId);
        $unreadCount = 0;
        foreach ($notifications as $n) {
            if ((int)($n['dean_notified'] ?? 0) === 0) {
                $unreadCount++;
            }
        }
        echo json_encode([
            'status' => 'success',
            'unread_count' => $unreadCount,
            'notifications' => $notifications
        ]);
        exit;
    }

    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Invalid action.']);
    exit;
}

if ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
    $csrf = $input['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!AuthService::verifyCsrfToken($csrf)) {
        http_response_code(403);
        echo json_encode(['status' => 'error', 'message' => 'Invalid CSRF token.']);
        exit;
    }

    $action = $input['action'] ?? '';
    if ($action === 'request') {
        if (!$isDean) {
            http_response_code(403);
            echo json_encode(['status' => 'error', 'message' => 'Only the Dean can request download permission.']);
            exit;
        }
        $certId = (int)($input['certificate_id'] ?? 0);
        $reason = trim((string)($input['reason'] ?? ''));
        $cert = CertificateModel::find($certId);
        if (!$cert) {
            http_response_code(404);
            echo json_encode(['status' => 'error', 'message' => 'Certificate not found.']);
            exit;
        }
        $facultyId = (int)($cert['faculty_id'] ?? $cert['user_id'] ?? 0);
        if ($facultyId === $userId) {
            echo json_encode(['status' => 'success', 'permission' => 'approved', 'message' => 'You own this record.']);
            exit;
        }
        $reqId = DownloadRequestDAO::createRequest($certId, $userId, $facultyId, $reason);
        AuditLogger::log('DOWNLOAD_PERMISSION_REQUESTED', "Requested download permission for certificate #{$certId} ({$cert['title']})");
        echo json_encode([
            'status' => 'success',
            'request_id' => $reqId,
            'permission' => DownloadRequestDAO::isApproved($certId, $userId) ? 'approved' : 'pending',
            'message' => 'Download permission request sent to the faculty owner.'
        ]);
        exit;
    }

    if ($action === 'respond') {
        $reqId = (int)($input['request_id'] ?? 0);
        $decision = (string)($input['decision'] ?? '');
        if ($reqId <= 0 || !in_array($decision, ['approved', 'denied'], true)) {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'message' => 'Invalid request or decision.']);
            exit;
        }
        $ok = DownloadRequestDAO::respond($reqId, $userId, $decision);
        if (!$ok) {
            http_response_code(404);
            echo json_encode(['status' => 'error', 'message' => 'Pending request not found.']);
            exit;
        }
        AuditLogger::log('DOWNLOAD_PERMISSION_' . strtoupper($decision), "Faculty {$decision} Dean download request #{$reqId}");
        echo json_encode([
            'status' => 'success',
            'message' => $decision === 'approved' ? 'Download permission approved.' : 'Download permission denied.'
        ]);
        exit;
    }

    if ($action === 'mark_dean_notified') {
        if (!$isDean) {
            http_response_code(403);
            echo json_encode(['status' => 'error', 'message' => 'Only the Dean can mark notifications as read.']);
            exit;
        }
        DownloadRequestDAO::markDeanNotificationsRead($userId);
        echo json_encode([
            'status' => 'success',
            'message' => 'Notifications marked as read.'
        ]);
        exit;
    }

    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Invalid action.']);
    exit;
}

http_response_code(405);
echo json_encode(['status' => 'error', 'message' => 'Method not allowed.']);
