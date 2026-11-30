<?php

function getAuthenticatedUser(PDO $pdo): array
{
    $header = $_SERVER['HTTP_AUTHORIZATION'] ?? ($_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');

    if (!preg_match('/^Bearer ([a-f0-9]{64})$/i', $header, $match)) {
        fail('Login required', 401);
    }

    $statement = $pdo->prepare(
        'SELECT u.id, u.full_name, u.email, u.phone, u.role
         FROM sessions s
         JOIN users u ON u.id = s.user_id
         WHERE s.token_hash = ? AND s.expires_at > NOW()'
    );
    $statement->execute([hash('sha256', $match[1])]);
    $user = $statement->fetch();

    if (!$user) {
        fail('Session expired', 401);
    }

    return $user;
}

function requireAdmin(array $user): void
{
    if ($user['role'] !== 'admin') {
        fail('Admin only', 403);
    }
}

function getAuthorizedJob(PDO $pdo, int $jobId, array $user): array
{
    $statement = $pdo->prepare(
        'SELECT j.*, u.email AS owner_email
         FROM jobs j
         JOIN users u ON u.id = j.user_id
         WHERE j.id = ?'
    );
    $statement->execute([$jobId]);
    $job = $statement->fetch();

    if (!$job) {
        fail('Job not found', 404);
    }

    if ($user['role'] !== 'admin' && (string)$job['user_id'] !== (string)$user['id']) {
        fail('Forbidden', 403);
    }

    return $job;
}
