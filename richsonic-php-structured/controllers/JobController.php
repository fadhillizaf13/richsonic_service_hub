<?php

function listJobs(PDO $pdo, array $user): void
{
    if ($user['role'] === 'admin') {
        $statement = $pdo->query(
            'SELECT j.*, u.full_name AS reporter
             FROM jobs j JOIN users u ON j.user_id = u.id
             ORDER BY j.created_at DESC LIMIT 300'
        );
    } else {
        $statement = $pdo->prepare(
            'SELECT j.*, u.full_name AS reporter
             FROM jobs j JOIN users u ON j.user_id = u.id
             WHERE j.user_id = ?
             ORDER BY j.created_at DESC LIMIT 300'
        );
        $statement->execute([$user['id']]);
    }

    respond(['jobs' => $statement->fetchAll()]);
}

function createJob(PDO $pdo, array $body, array $user): void
{
    $category = required($body, 'category', 80);
    $product = required($body, 'product_name', 150);
    $warranty = required($body, 'warranty', 50);

    if (!in_array($warranty, ['Valid Warranty', 'No Warranty', 'Stock Repair'], true)) {
        fail('Invalid warranty');
    }

    $description = required($body, 'description', 5000);
    $customerName = required($body, 'customer_name', 120);
    $phone = required($body, 'phone', 35);
    $address = required($body, 'address', 500);
    $latitude = $body['latitude'] ?? null;
    $longitude = $body['longitude'] ?? null;

    if (($latitude !== null || $longitude !== null) &&
        (!is_numeric($latitude) || !is_numeric($longitude) ||
         $latitude < -90 || $latitude > 90 || $longitude < -180 || $longitude > 180)) {
        fail('Invalid coordinates');
    }

    $statement = $pdo->prepare(
        'INSERT INTO jobs(
            user_id, category, product_name, serial_number, warranty,
            description, customer_name, phone, address, latitude, longitude
         ) VALUES(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $statement->execute([
        $user['id'], $category, $product,
        trim((string)($body['serial_number'] ?? '')),
        $warranty, $description, $customerName, $phone, $address,
        $latitude, $longitude,
    ]);

    $jobId = $pdo->lastInsertId();
    $statement = $pdo->prepare(
        'INSERT INTO job_events(job_id, actor_id, status, note) VALUES(?, ?, ?, ?)'
    );
    $statement->execute([$jobId, $user['id'], 'Pending', 'Request submitted']);

    respond(['id' => $jobId, 'message' => 'Job created'], 201);
}

function getJob(PDO $pdo, int $jobId, array $user): void
{
    $job = getAuthorizedJob($pdo, $jobId, $user);

    $statement = $pdo->prepare(
        'SELECT id, status, note, created_at
         FROM job_events WHERE job_id = ? ORDER BY id DESC'
    );
    $statement->execute([$jobId]);
    $job['events'] = $statement->fetchAll();

    $statement = $pdo->prepare('SELECT id, file_name FROM photos WHERE job_id = ?');
    $statement->execute([$jobId]);
    $job['photos'] = $statement->fetchAll();

    respond(['job' => $job]);
}

function updateJob(PDO $pdo, array $body, array $user): void
{
    requireAdmin($user);
    $jobId = (int)($body['id'] ?? 0);
    getAuthorizedJob($pdo, $jobId, $user);

    $status = required($body, 'status', 50);
    $allowedStatuses = [
        'Pending', 'Approved', 'Pickup Scheduled', 'Collected', 'Diagnosing',
        'Waiting Parts', 'Repairing', 'Ready for Return', 'Completed', 'Rejected',
    ];

    if (!in_array($status, $allowedStatuses, true)) {
        fail('Invalid status');
    }

    $technician = trim((string)($body['technician'] ?? ''));
    $note = trim((string)($body['admin_note'] ?? ''));

    if (mb_strlen($technician) > 120 || mb_strlen($note) > 5000) {
        fail('Field too long');
    }

    $pdo->beginTransaction();
    $statement = $pdo->prepare(
        'UPDATE jobs SET status = ?, technician = ?, admin_note = ? WHERE id = ?'
    );
    $statement->execute([$status, $technician, $note, $jobId]);

    $statement = $pdo->prepare(
        'INSERT INTO job_events(job_id, actor_id, status, note) VALUES(?, ?, ?, ?)'
    );
    $statement->execute([$jobId, $user['id'], $status, $note]);

    $pdo->commit();
    respond(['message' => 'Job updated']);
}
