<?php
/**
 * API Response Helper
 * Standardized JSON responses for all API endpoints
 */

function sendJsonSuccess($data = [], $message = 'Success') {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'message' => $message,
        'data' => $data
    ]);
    exit;
}

function sendJsonError($message, $statusCode = 500, $error = null) {
    header('Content-Type: application/json');
    http_response_code($statusCode);
    
    $response = [
        'success' => false,
        'message' => $message
    ];
    
    // Add error details in development/debugging mode
    if ($error !== null && (defined('DEBUG_MODE') && DEBUG_MODE === true)) {
        $response['error'] = $error;
    }
    
    echo json_encode($response);
    exit;
}

function sendJsonAccessDenied($message = 'Access denied') {
    sendJsonError($message, 403);
}

function sendJsonNotFound($message = 'Resource not found') {
    sendJsonError($message, 404);
}

function sendJsonBadRequest($message = 'Invalid request') {
    sendJsonError($message, 400);
}

function initApiEndpoint() {
    header('Content-Type: application/json');
    
    try {
        require_once __DIR__ . '/../includes/auth.php';
        require_once __DIR__ . '/../config/database.php';
        
        return $GLOBALS['pdo'];
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Server initialization error',
            'error' => $e->getMessage()
        ]);
        exit;
    }
}

function requireAdmin() {
    if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'administrator') {
        sendJsonAccessDenied('Administrator access required');
    }
}

function requireAuth() {
    if (!isset($_SESSION['user_id'])) {
        sendJsonAccessDenied('Authentication required');
    }
}
