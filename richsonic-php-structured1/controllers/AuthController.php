<?php

function registerUser(PDO $pdo, array $body): void
{
    $name = required($body, 'full_name', 120);
    $email = strtolower(required($body, 'email', 190));
    $password = (string)($body['password'] ?? '');

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 10) {
        fail('Valid email and password of at least 10 characters required');
    }

    $statement = $pdo->prepare(
        "INSERT INTO users(full_name, email, password_hash, role) VALUES(?, ?, ?, 'user')"
    );

    try {
        $statement->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            fail('Email already registered', 409);
        }
        throw $e;
    }

    respond(['message' => 'Account created. Please log in.'], 201);
}

function loginUser(PDO $pdo, array $body): void
{
    $email = strtolower(required($body, 'email', 190));
    $password = (string)($body['password'] ?? '');

    $statement = $pdo->prepare('SELECT * FROM users WHERE email = ?');
    $statement->execute([$email]);
    $user = $statement->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        fail('Invalid email or password', 401);
    }

    $token = bin2hex(random_bytes(32));
    $statement = $pdo->prepare(
        'INSERT INTO sessions(user_id, token_hash, expires_at)
         VALUES(?, ?, DATE_ADD(NOW(), INTERVAL 30 DAY))'
    );
    $statement->execute([$user['id'], hash('sha256', $token)]);

    respond([
        'token' => $token,
        'user' => [
            'id' => $user['id'],
            'full_name' => $user['full_name'],
            'email' => $user['email'],
            'role' => $user['role'],
            'phone' => $user['phone'],
        ],
    ]);
}

function getCurrentUser(array $user): void
{
    respond(['user' => $user]);
}

function logoutUser(PDO $pdo): void
{
    $header = $_SERVER['HTTP_AUTHORIZATION'] ?? ($_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');

    if (preg_match('/^Bearer ([a-f0-9]{64})$/i', $header, $match)) {
        $statement = $pdo->prepare('DELETE FROM sessions WHERE token_hash = ?');
        $statement->execute([hash('sha256', $match[1])]);
    }

    respond(['ok' => true]);
}
