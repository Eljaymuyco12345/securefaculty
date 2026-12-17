<?php
/**
 * UserController
 * Faculty & Administrative User Management
 * Controller Layer
 */

require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../Services/UserService.php';

class UserController extends BaseController {
    public function index(): void {
        AuthService::requireDean();
        $currentUser = AuthService::user();

        $users = UserModel::getAllWithProfiles();
        $stats = UserModel::getStats();

        $search = trim($_GET['search'] ?? '');
        $statusFilter = $_GET['status'] ?? 'all';

        if ($search !== '' || $statusFilter !== 'all') {
            $searchLower = strtolower($search);
            $users = array_values(array_filter($users, function($u) use ($searchLower, $statusFilter) {
                $matchStatus = true;
                if ($statusFilter === 'active') {
                    $matchStatus = ((int)$u['is_active'] === 1);
                } elseif ($statusFilter === 'inactive') {
                    $matchStatus = ((int)$u['is_active'] === 0);
                }

                $matchSearch = true;
                if ($searchLower !== '') {
                    $matchSearch = (
                        str_contains(strtolower($u['full_name'] ?? ''), $searchLower) ||
                        str_contains(strtolower($u['username'] ?? ''), $searchLower) ||
                        str_contains(strtolower($u['email'] ?? ''), $searchLower) ||
                        str_contains(strtolower($u['employee_id'] ?? ''), $searchLower) ||
                        str_contains(strtolower($u['academic_rank'] ?? ''), $searchLower) ||
                        str_contains(strtolower($u['specialization'] ?? ''), $searchLower)
                    );
                }

                return $matchStatus && $matchSearch;
            }));
        }

        $this->renderView('users/index.php', [
            'currentUser' => $currentUser,
            'users' => $users,
            'search' => $search,
            'statusFilter' => $statusFilter,
            'totalUsers' => $stats['totalUsers'],
            'activeUsers' => $stats['activeUsers'],
            'deanCount' => $stats['deanCount'],
            'inactiveUsers' => $stats['inactiveUsers'],
            'activeNav' => 'users',
            'pageTitle' => 'Faculty & User Management'
        ]);
    }

    public function handleApi(): void {
        if (!headers_sent()) header('Content-Type: application/json');
        AuthService::initSession();

        if (!AuthService::check()) {
            $this->jsonResponse(['status' => 'error', 'message' => 'Access Denied: Authentication required.'], 403);
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonResponse(['status' => 'error', 'message' => 'Method not allowed'], 405);
        }

        $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;

        $csrfToken = $input['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (!AuthService::verifyCsrfToken($csrfToken)) {
            $this->jsonResponse(['status' => 'error', 'message' => 'CSRF Security Violation: Invalid or expired token.'], 403);
        }

        $action = $input['action'] ?? '';
        $currentUser = AuthService::user();

        if ($action !== 'update_self_name' && $action !== 'switch_profile' && !AuthService::hasRole('admin')) {
            $this->jsonResponse(['status' => 'error', 'message' => 'Access Denied: Administrative privileges required.'], 403);
        }

        switch ($action) {
            case 'switch_profile':
                $target = trim($input['target_user'] ?? '');
                $validProfiles = ['dean', 'mikhail', 'raejan', 'eljay'];
                if (!in_array($target, $validProfiles, true)) {
                    $this->jsonResponse(['status' => 'error', 'message' => 'Invalid target profile requested.'], 400);
                }

                $targetUser = UserModel::findByUsername($target);
                if (!$targetUser) {
                    $this->jsonResponse(['status' => 'error', 'message' => 'Target user does not exist in registry.'], 400);
                }

                // Administrative session impersonation (no hardcoded passwords)
                $isOriginalAdmin = AuthService::hasRole('admin') || !empty($_SESSION['impersonator_id']) || $target === 'dean';
                if (!$isOriginalAdmin) {
                    $this->jsonResponse(['status' => 'error', 'message' => 'Access Denied: Administrative privileges required to switch profiles.'], 403);
                }

                if (empty($_SESSION['impersonator_id']) && AuthService::hasRole('admin')) {
                    $_SESSION['impersonator_id'] = $_SESSION['user_id'];
                    $_SESSION['impersonator_username'] = $_SESSION['username'];
                }

                $_SESSION['user_id'] = $targetUser['id'];
                $_SESSION['username'] = $targetUser['username'];
                $_SESSION['user_role'] = $targetUser['role'];
                $_SESSION['role'] = $targetUser['role'];
                $_SESSION['user_name'] = $targetUser['full_name'];
                $_SESSION['full_name'] = $targetUser['full_name'];
                $_SESSION['department'] = $targetUser['department'] ?? 'CICI';
                $_SESSION['is_active'] = $targetUser['is_active'] ?? 1;
                $_SESSION['last_activity'] = time();

                // If switching back to original admin, clear impersonator tracking
                if (!empty($_SESSION['impersonator_id']) && $_SESSION['user_id'] === $_SESSION['impersonator_id']) {
                    unset($_SESSION['impersonator_id'], $_SESSION['impersonator_username']);
                }

                AuditLogger::log('PROFILE_SWITCH', "Switched profile session impersonation to user: " . $target, (int)$targetUser['id']);

                $redirectUrl = ($targetUser['role'] === 'dean') ? 'dashboard.php' : 'vault.php';
                $this->jsonResponse([
                    'status' => 'success',
                    'redirect' => $redirectUrl,
                    'message' => 'Profile switched successfully to ' . $target
                ]);
                break;

            case 'update_self_name':
                $selfId = (int)($currentUser['id'] ?? 0);
                $newName = trim($input['full_name'] ?? '');
                $profilePayload = ['full_name' => $newName];
                $newUsername = null;
                if (array_key_exists('username', $input)) {
                    $newUsername = trim((string)$input['username']);
                    $profilePayload['username'] = $newUsername;
                }
                $res = UserService::updateProfile($selfId, $profilePayload, $selfId);
                if (!$res['success']) {
                    $this->jsonResponse(['status' => 'error', 'message' => $res['message']], $res['code'] ?? 400);
                }
                if ($newUsername !== null && $newUsername !== '') {
                    $_SESSION['username'] = $newUsername;
                }
                $this->jsonResponse([
                    'status' => 'success',
                    'message' => 'Your profile has been updated.',
                    'full_name' => $newName,
                    'username' => ($newUsername !== null && $newUsername !== '') ? $newUsername : ($currentUser['username'] ?? '')
                ]);
                break;

            case 'create':
                $res = UserService::create($input);
                if (!$res['success']) {
                    $this->jsonResponse(['status' => 'error', 'message' => $res['message']], $res['code'] ?? 400);
                }
                $this->jsonResponse(['status' => 'success', 'message' => 'User created successfully', 'user_id' => $res['user_id']]);

            case 'toggle_status':
                $userId = (int)($input['user_id'] ?? 0);
                $res = UserService::toggleStatus($userId, (int)$currentUser['id']);
                if (!$res['success']) {
                    $this->jsonResponse(['status' => 'error', 'message' => $res['message']], $res['code'] ?? 400);
                }
                $this->jsonResponse(['status' => 'success', 'is_active' => $res['is_active']]);

            case 'update_profile':
                $userId = (int)($input['user_id'] ?? 0);
                if ($userId <= 0) {
                    $this->jsonResponse(['status' => 'error', 'message' => 'Invalid user ID'], 400);
                }
                $res = UserService::updateProfile($userId, $input, (int)$currentUser['id']);
                if (!$res['success']) {
                    $this->jsonResponse(['status' => 'error', 'message' => $res['message']], $res['code'] ?? 400);
                }
                $this->jsonResponse(['status' => 'success', 'message' => $res['message']]);

            case 'reset_password':
                $userId = (int)($input['user_id'] ?? 0);
                $newPassword = trim($input['new_password'] ?? '');
                $res = UserService::resetPassword($userId, $newPassword);
                if (!$res['success']) {
                    $this->jsonResponse(['status' => 'error', 'message' => $res['message']], $res['code'] ?? 400);
                }
                $this->jsonResponse(['status' => 'success', 'message' => $res['message']]);

            case 'delete':
                $userId = (int)($input['user_id'] ?? 0);
                $res = UserService::delete($userId, (int)$currentUser['id']);
                if (!$res['success']) {
                    $this->jsonResponse(['status' => 'error', 'message' => $res['message']], $res['code'] ?? 400);
                }
                $this->jsonResponse(['status' => 'success', 'message' => $res['message']]);

            default:
                $this->jsonResponse(['status' => 'error', 'message' => 'Invalid action'], 400);
        }
    }
}
