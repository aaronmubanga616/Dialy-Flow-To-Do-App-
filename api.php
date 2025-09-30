<?php
// api.php - Main API endpoint handler
require_once 'config.php';
require_once 'DailyFlowUsers.php';
require_once 'DailyFlowItems.php';

$method = $_SERVER['REQUEST_METHOD'];
$input = json_decode(file_get_contents('php://input'), true);
$action = $_GET['action'] ?? '';

$users = new DailyFlowUsers();
$items = new DailyFlowItems();

try {
    switch ($action) {
        // User Authentication Routes
        case 'register':
            if ($method !== 'POST') {
                http_response_code(405);
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                break;
            }
            
            $email = $input['email'] ?? '';
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                echo json_encode(['success' => false, 'message' => 'Invalid email format']);
                break;
            }
            
            $result = $users->createAccount($email);
            echo json_encode($result);
            break;
            
        case 'verify':
            if ($method !== 'POST') {
                http_response_code(405);
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                break;
            }
            
            $verCode = $input['ver_code'] ?? '';
            $password = $input['password'] ?? '';
            
            if (strlen($password) < 6) {
                echo json_encode(['success' => false, 'message' => 'Password must be at least 6 characters']);
                break;
            }
            
            $result = $users->verifyAccount($verCode, $password);
            echo json_encode($result);
            break;
            
        case 'login':
            if ($method !== 'POST') {
                http_response_code(405);
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                break;
            }
            
            $email = $input['email'] ?? '';
            $password = $input['password'] ?? '';
            
            if (!$email || !$password) {
                echo json_encode(['success' => false, 'message' => 'Email and password required']);
                break;
            }
            
            $result = $users->login($email, $password);
            echo json_encode($result);
            break;
            
        case 'logout':
            $result = $users->logout();
            echo json_encode($result);
            break;
            
        case 'update_email':
            if ($method !== 'POST') {
                http_response_code(405);
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                break;
            }
            
            if (!$users->isLoggedIn()) {
                http_response_code(401);
                echo json_encode(['success' => false, 'message' => 'Not authenticated']);
                break;
            }
            
            $newEmail = $input['email'] ?? '';
            if (!filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
                echo json_encode(['success' => false, 'message' => 'Invalid email format']);
                break;
            }
            
            $currentUser = $users->getCurrentUser();
            $result = $users->updateEmail($currentUser['user_id'], $newEmail);
            echo json_encode($result);
            break;
            
        case 'update_password':
            if ($method !== 'POST') {
                http_response_code(405);
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                break;
            }
            
            if (!$users->isLoggedIn()) {
                http_response_code(401);
                echo json_encode(['success' => false, 'message' => 'Not authenticated']);
                break;
            }
            
            $newPassword = $input['password'] ?? '';
            if (strlen($newPassword) < 6) {
                echo json_encode(['success' => false, 'message' => 'Password must be at least 6 characters']);
                break;
            }
            
            $currentUser = $users->getCurrentUser();
            $result = $users->updatePassword($currentUser['user_id'], $newPassword);
            echo json_encode($result);
            break;
            
        case 'delete_account':
            if ($method !== 'POST') {
                http_response_code(405);
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                break;
            }
            
            if (!$users->isLoggedIn()) {
                http_response_code(401);
                echo json_encode(['success' => false, 'message' => 'Not authenticated']);
                break;
            }
            
            $currentUser = $users->getCurrentUser();
            $result = $users->deleteAccount($currentUser['user_id']);
            echo json_encode($result);
            break;
            
        // List Item Routes
        case 'get_items':
            if (!$users->isLoggedIn()) {
                http_response_code(401);
                echo json_encode(['success' => false, 'message' => 'Not authenticated']);
                break;
            }
            
            $currentUser = $users->getCurrentUser();
            $result = $items->getUserListItems($currentUser['user_id']);
            echo json_encode($result);
            break;
            
        case 'add_item':
            if ($method !== 'POST') {
                http_response_code(405);
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                break;
            }
            
            if (!$users->isLoggedIn()) {
                http_response_code(401);
                echo json_encode(['success' => false, 'message' => 'Not authenticated']);
                break;
            }
            
            $text = trim($input['text'] ?? '');
            $color = $input['color'] ?? 'blue';
            
            if (!$text) {
                echo json_encode(['success' => false, 'message' => 'Item text required']);
                break;
            }
            
            $currentUser = $users->getCurrentUser();
            $result = $items->createListItem($currentUser['user_id'], $text, $color);
            echo json_encode($result);
            break;
            
        case 'update_item':
            if ($method !== 'POST') {
                http_response_code(405);
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                break;
            }
            
            if (!$users->isLoggedIn()) {
                http_response_code(401);
                echo json_encode(['success' => false, 'message' => 'Not authenticated']);
                break;
            }
            
            $itemId = $input['item_id'] ?? 0;
            $text = trim($input['text'] ?? '');
            
            if (!$itemId || !$text) {
                echo json_encode(['success' => false, 'message' => 'Item ID and text required']);
                break;
            }
            
            $currentUser = $users->getCurrentUser();
            $result = $items->updateListItem($currentUser['user_id'], $itemId, $text);
            echo json_encode($result);
            break;
            
        case 'toggle_done':
            if ($method !== 'POST') {
                http_response_code(405);
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                break;
            }
            
            if (!$users->isLoggedIn()) {
                http_response_code(401);
                echo json_encode(['success' => false, 'message' => 'Not authenticated']);
                break;
            }
            
            $itemId = $input['item_id'] ?? 0;
            if (!$itemId) {
                echo json_encode(['success' => false, 'message' => 'Item ID required']);
                break;
            }
            
            $currentUser = $users->getCurrentUser();
            $result = $items->toggleItemDone($currentUser['user_id'], $itemId);
            echo json_encode($result);
            break;
            
        case 'delete_item':
            if ($method !== 'POST') {
                http_response_code(405);
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                break;
            }
            
            if (!$users->isLoggedIn()) {
                http_response_code(401);
                echo json_encode(['success' => false, 'message' => 'Not authenticated']);
                break;
            }
            
            $itemId = $input['item_id'] ?? 0;
            if (!$itemId) {
                echo json_encode(['success' => false, 'message' => 'Item ID required']);
                break;
            }
            
            $currentUser = $users->getCurrentUser();
            $result = $items->deleteListItem($currentUser['user_id'], $itemId);
            echo json_encode($result);
            break;
            
        case 'change_color':
            if ($method !== 'POST') {
                http_response_code(405);
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                break;
            }
            
            if (!$users->isLoggedIn()) {
                http_response_code(401);
                echo json_encode(['success' => false, 'message' => 'Not authenticated']);
                break;
            }
            
            $itemId = $input['item_id'] ?? 0;
            $color = $input['color'] ?? '';
            
            if (!$itemId || !$color) {
                echo json_encode(['success' => false, 'message' => 'Item ID and color required']);
                break;
            }
            
            $currentUser = $users->getCurrentUser();
            $result = $items->changeItemColor($currentUser['user_id'], $itemId, $color);
            echo json_encode($result);
            break;
            
        case 'reorder_items':
            if ($method !== 'POST') {
                http_response_code(405);
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                break;
            }
            
            if (!$users->isLoggedIn()) {
                http_response_code(401);
                echo json_encode(['success' => false, 'message' => 'Not authenticated']);
                break;
            }
            
            $itemId = $input['item_id'] ?? 0;
            $newPosition = $input['new_position'] ?? 0;
            
            if (!$itemId || !$newPosition) {
                echo json_encode(['success' => false, 'message' => 'Item ID and new position required']);
                break;
            }
            
            $currentUser = $users->getCurrentUser();
            $result = $items->reorderItems($currentUser['user_id'], $itemId, $newPosition);
            echo json_encode($result);
            break;
            
        case 'get_share_url':
            if (!$users->isLoggedIn()) {
                http_response_code(401);
                echo json_encode(['success' => false, 'message' => 'Not authenticated']);
                break;
            }
            
            $currentUser = $users->getCurrentUser();
            $result = $items->getShareUrl($currentUser['user_id']);
            echo json_encode($result);
            break;
            
        case 'get_shared_list':
            $listUrl = $_GET['list_url'] ?? '';
            if (!$listUrl) {
                echo json_encode(['success' => false, 'message' => 'List URL required']);
                break;
            }
            
            $result = $items->getSharedListItems($listUrl);
            echo json_encode($result);
            break;
            
        case 'get_user_info':
            if (!$users->isLoggedIn()) {
                http_response_code(401);
                echo json_encode(['success' => false, 'message' => 'Not authenticated']);
                break;
            }
            
            $currentUser = $users->getCurrentUser();
            echo json_encode([
                'success' => true,
                'user' => $currentUser
            ]);
            break;
            
        case 'forgot_password':
            if ($method !== 'POST') {
                http_response_code(405);
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                break;
            }
            
            $email = $input['email'] ?? '';
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                echo json_encode(['success' => false, 'message' => 'Invalid email format']);
                break;
            }
            
            $result = $users->requestPasswordReset($email);
            echo json_encode($result);
            break;
            
        default:
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Endpoint not found']);
            break;
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}
?>