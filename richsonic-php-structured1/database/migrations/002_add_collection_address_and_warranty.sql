-- Richsonic ServiceHub migration 002
-- Run this ONCE against the existing Richsonic database after backing it up.

ALTER TABLE jobs
    ADD COLUMN recipient_name VARCHAR(120) NULL AFTER address,
    ADD COLUMN collection_phone VARCHAR(35) NULL AFTER recipient_name,
    ADD COLUMN building VARCHAR(180) NULL AFTER collection_phone,
    ADD COLUMN street VARCHAR(180) NULL AFTER building,
    ADD COLUMN city VARCHAR(120) NULL AFTER street,
    ADD COLUMN district VARCHAR(120) NULL AFTER city,
    ADD COLUMN postal_code VARCHAR(20) NULL AFTER district,
    ADD COLUMN landmark VARCHAR(180) NULL AFTER postal_code,
    ADD COLUMN address_type ENUM('home', 'work', 'other') NOT NULL DEFAULT 'home' AFTER landmark,
    ADD COLUMN additional_notes TEXT NULL AFTER address_type,
    ADD COLUMN has_warranty TINYINT(1) NOT NULL DEFAULT 0 AFTER additional_notes,
    ADD COLUMN warranty_status VARCHAR(40) NOT NULL DEFAULT 'Not Applicable' AFTER has_warranty;

CREATE TABLE warranty_documents (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    job_id BIGINT UNSIGNED NOT NULL,
    file_name VARCHAR(255) NOT NULL,
    original_name VARCHAR(255) NOT NULL,
    mime_type VARCHAR(100) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_warranty_documents_job (job_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
