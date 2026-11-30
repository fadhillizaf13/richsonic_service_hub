<?php

function handleApiRequest(PDO $pdo): void
{
    $action = $_GET['action'] ?? 'health';
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    $body = json_decode(file_get_contents('php://input'), true) ?? [];

    if ($action === 'health' && $method === 'GET') {
        respond(['ok' => true, 'service' => 'Richsonic PHP API']);
    }

    // Public endpoints do not require an existing login session.
    if ($action === 'register' && $method === 'POST') {
        registerUser($pdo, $body);
    }
    if ($action === 'login' && $method === 'POST') {
        loginUser($pdo, $body);
    }

    // All remaining endpoints require a valid Bearer token.
    $user = getAuthenticatedUser($pdo);

    if ($action === 'me' && $method === 'GET') {
        getCurrentUser($user);
    }
    if ($action === 'logout' && $method === 'POST') {
        logoutUser($pdo);
    }
    if ($action === 'jobs' && $method === 'GET') {
        listJobs($pdo, $user);
    }
    if ($action === 'create_job' && $method === 'POST') {
        createJob($pdo, $body, $user);
    }
    if ($action === 'job' && $method === 'GET') {
        getJob($pdo, (int)($_GET['id'] ?? 0), $user);
    }
    if ($action === 'update_job' && $method === 'POST') {
        updateJob($pdo, $body, $user);
    }
    if ($action === 'upload' && $method === 'POST') {
        uploadJobPhoto($pdo, $user);
    }
    if ($action === 'photo' && $method === 'GET') {
        getJobPhoto($pdo, (int)($_GET['id'] ?? 0), $user);
    }
    if ($action === 'warranty_upload' && $method === 'POST') {
        uploadWarrantyDocument($pdo, $user);
    }
    if ($action === 'warranty_photo' && $method === 'GET') {
        getWarrantyDocument($pdo, (int)($_GET['id'] ?? 0), $user);
    }

    fail('Unknown action', 404);
}
