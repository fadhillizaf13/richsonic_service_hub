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
    $description = required($body, 'description', 5000);

    // New structured collection-address fields. Legacy fields remain populated
    // so older app versions and existing admin screens continue to work.
    $recipientName = trim((string)($body['recipient_name'] ?? $body['customer_name'] ?? $user['full_name']));
    $collectionPhone = trim((string)($body['collection_phone'] ?? $body['phone'] ?? ''));
    $building = trim((string)($body['building'] ?? $body['address'] ?? ''));
    $street = trim((string)($body['street'] ?? ''));
    $city = trim((string)($body['city'] ?? ''));
    $district = trim((string)($body['district'] ?? ''));
    if ($recipientName === '' || mb_strlen($recipientName) > 120) fail('Invalid recipient_name');
    if ($collectionPhone === '' || mb_strlen($collectionPhone) > 35) fail('Invalid collection_phone');
    if ($building === '' || mb_strlen($building) > 180) fail('Invalid building');
    foreach (['street' => $street, 'city' => $city, 'district' => $district] as $field => $value) {
        if (mb_strlen($value) > 180) fail('Invalid ' . $field);
    }
    $postalCode = trim((string)($body['postal_code'] ?? ''));
    $landmark = trim((string)($body['landmark'] ?? ''));
    $addressType = trim((string)($body['address_type'] ?? 'home'));
    $additionalNotes = trim((string)($body['additional_notes'] ?? ''));

    if ($postalCode !== '' && mb_strlen($postalCode) > 20) {
        fail('Invalid postal_code');
    }
    if (mb_strlen($landmark) > 180 || mb_strlen($additionalNotes) > 3000) {
        fail('Landmark or additional notes are too long');
    }
    if (!in_array($addressType, ['home', 'work', 'other'], true)) {
        fail('Invalid address_type');
    }

    if (array_key_exists('has_warranty', $body)) {
        $hasWarranty = filter_var($body['has_warranty'], FILTER_VALIDATE_BOOLEAN);
    } else {
        // Backward compatibility with the previous mobile app payload.
        $hasWarranty = (($body['warranty'] ?? 'No Warranty') === 'Valid Warranty');
    }
    // Keep the old warranty column populated for compatibility with older clients.
    $legacyWarranty = $hasWarranty ? 'Valid Warranty' : 'No Warranty';

    $legacyAddress = implode(', ', array_filter([
        $building, $street, $city, $district, $postalCode, $landmark,
    ], static fn($part) => $part !== ''));

    $statement = $pdo->prepare(
        'INSERT INTO jobs(
            user_id, category, product_name, serial_number, warranty,
            description, customer_name, phone, address, latitude, longitude,
            recipient_name, collection_phone, building, street, city, district,
            postal_code, landmark, address_type, additional_notes,
            has_warranty, warranty_status
         ) VALUES(?, ?, ?, ?, ?, ?, ?, ?, ?, NULL, NULL, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $statement->execute([
        $user['id'], $category, $product,
        trim((string)($body['serial_number'] ?? '')),
        $legacyWarranty, $description, $recipientName, $collectionPhone, $legacyAddress,
        $recipientName, $collectionPhone, $building, $street, $city, $district,
        $postalCode, $landmark, $addressType, $additionalNotes,
        $hasWarranty ? 1 : 0,
        $hasWarranty ? 'Pending Verification' : 'Not Applicable',
    ]);

    $jobId = (int)$pdo->lastInsertId();
    $statement = $pdo->prepare(
        'INSERT INTO job_events(job_id, actor_id, status, note) VALUES(?, ?, ?, ?)'
    );
    $statement->execute([$jobId, $user['id'], 'Pending', 'Request submitted']);

    respond([
        'id' => $jobId,
        'message' => 'Job created',
        'has_warranty' => $hasWarranty,
        'warranty_status' => $hasWarranty ? 'Pending Verification' : 'Not Applicable',
    ], 201);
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

    $statement = $pdo->prepare('SELECT id, file_name FROM photos WHERE job_id = ? ORDER BY id ASC');
    $statement->execute([$jobId]);
    $job['photos'] = $statement->fetchAll();

    $statement = $pdo->prepare(
        'SELECT id, original_name, mime_type, created_at
         FROM warranty_documents WHERE job_id = ? LIMIT 1'
    );
    $statement->execute([$jobId]);
    $job['warranty_document'] = $statement->fetch() ?: null;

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

    $warrantyStatus = $body['warranty_status'] ?? null;
    $allowedWarrantyStatuses = ['Pending Verification', 'Verified', 'Not Covered', 'Not Applicable'];
    if ($warrantyStatus !== null && !in_array($warrantyStatus, $allowedWarrantyStatuses, true)) {
        fail('Invalid warranty_status');
    }

    $pdo->beginTransaction();
    if ($warrantyStatus === null) {
        $statement = $pdo->prepare(
            'UPDATE jobs SET status = ?, technician = ?, admin_note = ? WHERE id = ?'
        );
        $statement->execute([$status, $technician, $note, $jobId]);
    } else {
        $statement = $pdo->prepare(
            'UPDATE jobs SET status = ?, technician = ?, admin_note = ?, warranty_status = ? WHERE id = ?'
        );
        $statement->execute([$status, $technician, $note, $warrantyStatus, $jobId]);
    }

    $statement = $pdo->prepare(
        'INSERT INTO job_events(job_id, actor_id, status, note) VALUES(?, ?, ?, ?)'
    );
    $statement->execute([$jobId, $user['id'], $status, $note]);

    $pdo->commit();
    respond(['message' => 'Job updated']);
}
