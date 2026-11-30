<?php

// Load application configuration and shared components.
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/core/Response.php';
require_once __DIR__ . '/core/Validation.php';
require_once __DIR__ . '/core/Database.php';
require_once __DIR__ . '/middleware/AuthMiddleware.php';
require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/JobController.php';
require_once __DIR__ . '/controllers/PhotoController.php';
require_once __DIR__ . '/routes/api.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: ' . ALLOWED_ORIGIN);
header('Access-Control-Allow-Headers: Authorization, Content-Type');
header('Access-Control-Allow-Methods: GET, POST, PATCH, OPTIONS');
header('X-Content-Type-Options: nosniff');

// Respond to browser CORS preflight requests before connecting to the database.
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

try {
    $pdo = getDatabaseConnection();
    handleApiRequest($pdo);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log($e->getMessage());
    fail('Unexpected server error', 500);
}
