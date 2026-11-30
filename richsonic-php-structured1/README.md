# Richsonic ServiceHub — PHP Backend

Structured PHP/PDO API for the Richsonic ServiceHub customer app and future admin web dashboard.

## What this backend supports

- Customer registration, login, bearer-token sessions and logout
- Customer-owned repair requests and admin access to all jobs
- Repair status history
- Up to 5 product/damage photos per job (JPG, PNG, WebP; 5 MB each)
- Structured collection address and customer collection instructions
- Customer warranty declaration and one optional warranty-proof image per job
- Admin-only repair status, technician, admin-note and warranty-verification updates

## Setup

1. Copy `config/config.example.php` to `config/config.php`.
2. Enter your actual MySQL credentials and the correct web origin in `config/config.php`.
3. Keep `config/config.php` out of Git; it contains credentials.
4. Ensure PHP has PDO MySQL, Fileinfo and mbstring enabled.
5. Make `private_uploads/` writable by Apache/PHP. The included `.htaccess` denies direct HTTP access; keep this folder protected.
6. Run the database migration described below.

## Database migration — important

The original project did not include its complete original SQL schema, so this update provides an additive migration rather than replacing existing tables.

1. Back up your existing Richsonic database in phpMyAdmin first.
2. Open phpMyAdmin and select the database already used by this PHP API.
3. Open the SQL tab and run `database/migrations/002_add_collection_address_and_warranty.sql` once.
4. Do not run this migration a second time; the `ALTER TABLE` adds columns that must not already exist.

The migration adds collection-address and warranty fields to `jobs`, and creates `warranty_documents` for a separate optional warranty image. It intentionally does not alter or delete existing repair records.

## API endpoints

All endpoints continue using `index.php?action=...`.

| Action | Method | Access | Purpose |
|---|---|---|---|
| `health` | GET | Public | API health check |
| `register` | POST | Public | Customer registration |
| `login` | POST | Public | Login and token creation |
| `me` | GET | Authenticated | Current account |
| `logout` | POST | Authenticated | Revoke session |
| `jobs` | GET | Authenticated | Own jobs; admins see all |
| `create_job` | POST | Authenticated | Create repair request with address and warranty fields |
| `job&id=ID` | GET | Authenticated | Job, events, product photos and warranty-document metadata |
| `update_job` | POST | Admin | Update job status, technician, admin note and optionally warranty status |
| `upload` | POST multipart | Authenticated | Upload product/damage photo (`photo` field) |
| `photo&id=ID` | GET | Authenticated | Stream protected product photo |
| `warranty_upload` | POST multipart | Authenticated | Upload one optional warranty image (`warranty_image` field) |
| `warranty_photo&id=ID` | GET | Authenticated | Stream protected warranty image |

## New `create_job` JSON fields

Required fields:

- `category`, `product_name`, `description`
- `recipient_name`, `collection_phone`, `building`

Optional collection fields:

- `street`, `city`, `district`, `postal_code`, `landmark`
- `address_type`: `home`, `work` or `other` (defaults to `home`)
- `additional_notes`
- `serial_number`

Warranty fields:

- `has_warranty`: boolean (`true` or `false`)
- When true, the warranty image is optional. The initial status is `Pending Verification`.
- When false, the warranty status is `Not Applicable`.

The previous `customer_name`, `phone`, `address` and `warranty` request fields are still accepted as fallbacks for older app builds. GPS coordinates are no longer required or saved by the new create-job flow.

Example:

```json
{
  "category": "LED TV",
  "product_name": "Samsung LED TV",
  "serial_number": "SN12345",
  "description": "The screen is flickering",
  "recipient_name": "John Silva",
  "collection_phone": "0771234567",
  "building": "No. 25",
  "street": "Main Street",
  "city": "Jaffna",
  "district": "Jaffna",
  "postal_code": "40000",
  "landmark": "Near the bus stand",
  "address_type": "home",
  "additional_notes": "Please call before collection",
  "has_warranty": true
}
```

## Warranty upload

After `create_job` returns the job `id`, upload the optional warranty image as multipart form data:

- URL: `index.php?action=warranty_upload`
- Header: `Authorization: Bearer <token>`
- Form fields: `job_id` and `warranty_image`
- Accepted: JPG, PNG, WebP; maximum 5 MB
- One warranty image per job

The image is stored separately under `private_uploads/warranty/`. The response from `job&id=ID` includes `warranty_document` metadata with its database `id`. Retrieve the protected image using `index.php?action=warranty_photo&id=DOCUMENT_ID` with the same bearer-token authorization.

## Admin warranty verification

`update_job` remains admin-only. It can optionally include one of these `warranty_status` values:

- `Pending Verification`
- `Verified`
- `Not Covered`
- `Not Applicable`

Example request:

```json
{
  "id": 123,
  "status": "Approved",
  "technician": "Technician name",
  "admin_note": "Warranty document checked",
  "warranty_status": "Verified"
}
```

The customer declaring that a product has a warranty does not automatically verify the warranty. An admin must check the proof.

## Local XAMPP test

Start Apache and MySQL, then test:

`http://localhost/richsonic-php-structured/index.php?action=health`

For an Android Emulator using ADB reverse with Apache on port 80, the mobile app API URL can be:

`http://127.0.0.1:8080/richsonic-php-structured/index.php`

Forward the port with:

```powershell
adb reverse tcp:8080 tcp:80
```

## Compatibility and limitations

- Existing action names and product-photo upload remain available.
- Old app payload keys are accepted as fallbacks, but the new app should send the structured fields.
- The original SQL schema was not available when this backend was updated. Back up the database and inspect the existing `jobs.id` type and table engine before production migration.
- PHP syntax was checked, but this package has not been run against your local MySQL database or tested end-to-end with the mobile app.
- Use HTTPS, strict allowed origins, rate limiting, upload monitoring and a protected upload directory before production deployment.
