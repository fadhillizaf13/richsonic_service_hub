<?php

function uploadJobPhoto(PDO $pdo, array $user): void
{
    $jobId = (int)($_POST['job_id'] ?? 0);
    getAuthorizedJob($pdo, $jobId, $user);

    if (!isset($_FILES['photo']) || $_FILES['photo']['error'] !== UPLOAD_ERR_OK) {
        fail('Photo upload failed');
    }

    if ($_FILES['photo']['size'] > 5 * 1024 * 1024) {
        fail('Photo must be under 5MB');
    }

    $statement = $pdo->prepare('SELECT COUNT(*) FROM photos WHERE job_id = ?');
    $statement->execute([$jobId]);
    if ($statement->fetchColumn() >= 5) {
        fail('Maximum 5 photos');
    }

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($_FILES['photo']['tmp_name']);
    $extensions = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];
    $extension = $extensions[$mime] ?? null;

    if (!$extension) {
        fail('Only JPG, PNG and WebP supported');
    }

    $fileName = bin2hex(random_bytes(20)) . '.' . $extension;
    $uploadDirectory = dirname(__DIR__) . '/private_uploads';

    if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0700, true) && !is_dir($uploadDirectory)) {
        fail('Unable to create upload directory', 500);
    }

    $destination = $uploadDirectory . '/' . $fileName;
    if (!move_uploaded_file($_FILES['photo']['tmp_name'], $destination)) {
        fail('Unable to save photo', 500);
    }

    try {
        $statement = $pdo->prepare('INSERT INTO photos(job_id, file_name) VALUES(?, ?)');
        $statement->execute([$jobId, $fileName]);
    } catch (Throwable $e) {
        if (is_file($destination)) {
            unlink($destination);
        }
        throw $e;
    }

    respond(['message' => 'Photo uploaded'], 201);
}

function getJobPhoto(PDO $pdo, int $photoId, array $user): void
{
    $statement = $pdo->prepare('SELECT file_name, job_id FROM photos WHERE id = ?');
    $statement->execute([$photoId]);
    $photo = $statement->fetch();

    if (!$photo) {
        fail('Not found', 404);
    }

    getAuthorizedJob($pdo, (int)$photo['job_id'], $user);

    $filePath = dirname(__DIR__) . '/private_uploads/' . $photo['file_name'];
    if (!is_file($filePath)) {
        fail('Not found', 404);
    }

    header_remove('Content-Type');
    header('Content-Type: ' . mime_content_type($filePath));
    header('Content-Length: ' . filesize($filePath));
    header('X-Content-Type-Options: nosniff');
    readfile($filePath);
    exit;
}
