-- =====================================================================
-- IsdaDiretso - live rider tracking
-- Run ONCE in phpMyAdmin: select the `isdadiretso` database -> SQL tab -> paste -> Go.
-- (Fresh installs already get these columns from database/schema.sql.)
-- =====================================================================
ALTER TABLE delivery_details
  ADD COLUMN rider_latitude    DECIMAL(10,7) NULL AFTER longitude,
  ADD COLUMN rider_longitude   DECIMAL(10,7) NULL AFTER rider_latitude,
  ADD COLUMN rider_accuracy_m  DECIMAL(8,1)  NULL AFTER rider_longitude,
  ADD COLUMN rider_updated_at  DATETIME      NULL AFTER rider_accuracy_m;
