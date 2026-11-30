# Richsonic PHP API — structured version

This is a modular reorganization of the supplied single-file PHP API. It keeps the existing action names and the existing MySQL table/column expectations.

## Setup

1. Copy `config/config.example.php` to `config/config.php`.
2. Edit `config/config.php` with your actual database credentials and frontend origin.
3. Ensure the MySQL database and tables (`users`, `sessions`, `jobs`, `job_events`, `photos`) already exist with the columns used by the original API.
4. Ensure PHP has the PDO MySQL and Fileinfo extensions enabled. The `mbstring` extension is also needed for `mb_strlen`.
5. Make `private_uploads/` writable by the PHP process. Keep it outside the public web root where possible; this sample places it beside `index.php`, so configure the web server to deny direct HTTP access to that directory.
6. Point the web server's API entry point to `index.php`, or configure URL rewriting if you want clean URLs.

## Endpoint compatibility

The API still uses query-string actions, for example:

- `index.php?action=health`
- `index.php?action=register` (POST)
- `index.php?action=login` (POST)
- `index.php?action=me` (GET, Bearer token required)
- `index.php?action=logout` (POST, Bearer token required)
- `index.php?action=jobs` (GET, Bearer token required)
- `index.php?action=create_job` (POST, Bearer token required)
- `index.php?action=job&id=123` (GET, Bearer token required)
- `index.php?action=update_job` (POST, admin only)
- `index.php?action=upload` (multipart POST, Bearer token required)
- `index.php?action=photo&id=123` (GET, Bearer token required)

## Structure

- `config/`: environment-specific configuration
- `core/`: database connection, response helpers, input validation
- `middleware/`: authentication, admin authorization and job ownership checks
- `controllers/`: authentication, job and photo business logic
- `routes/`: maps action + HTTP method to controller functions
- `index.php`: application entry point

## Notes

- This is an MVC-inspired procedural structure, not a full MVC framework.
- The original database schema was not supplied; no schema migration is included.
- Before production deployment, add rate limiting, strict CORS origin configuration, CSRF considerations appropriate to your authentication model, upload storage hardening, and tests. Do not expose `private_uploads/` directly over HTTP.
- The original code advertised PATCH in CORS but did not implement PATCH actions. This reorganization preserves that header; current actions still use GET and POST.
