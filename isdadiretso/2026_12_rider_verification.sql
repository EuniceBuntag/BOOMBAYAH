-- =====================================================================
-- IsdaDiretso - rider self-registration with driver's-license verification
-- Run ONCE in phpMyAdmin: select the `isdadiretso` database -> SQL tab -> paste -> Go.
-- Riders that already exist stay 'verified' (the column default), so nobody is locked out.
-- Fresh installs already get these columns from database/schema.sql.
-- =====================================================================
ALTER TABLE delivery_personnel
  ADD COLUMN license_number      VARCHAR(50)  NULL AFTER plate_number,
  ADD COLUMN license_expiry      DATE         NULL AFTER license_number,
  ADD COLUMN license_photo_path  VARCHAR(255) NULL AFTER license_expiry,
  ADD COLUMN verification_status ENUM('pending','verified','rejected') NOT NULL DEFAULT 'verified' AFTER license_photo_path,
  ADD COLUMN rejection_reason    VARCHAR(255) NULL AFTER verification_status,
  ADD COLUMN reviewed_at         DATETIME     NULL AFTER rejection_reason;
