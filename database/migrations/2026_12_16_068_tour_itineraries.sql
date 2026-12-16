-- =====================================================================
-- Migration 068 — tour itineraries
--
-- The day-by-day plan of a package: Day 1 arrive and transfer, Day 2 game
-- drives, and so on. It is what a traveller actually reads, and it prints
-- on the booking voucher, so it belongs with the package it describes.
--
-- One row per day, ordered by sort_order. Day numbers are kept as typed
-- (a "day 0" arrival night, or two entries sharing a day, are real), so
-- the label is stored rather than derived from the row's position.
--
-- Safe to re-run. Apply with:  php migrate.php  (or open upgrade.php)
-- =====================================================================

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS tour_itinerary_items (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  package_id   INT UNSIGNED NOT NULL,

  -- Shown as "Day 1", "Day 2". A label, not a position: the row's place
  -- in the list is sort_order's job.
  day_number   SMALLINT UNSIGNED NOT NULL DEFAULT 1,

  title        VARCHAR(200) NOT NULL,
  description  TEXT DEFAULT NULL,

  -- Where the night is spent, and which meals the day includes — the two
  -- things a traveller asks about every day of a trip.
  overnight    VARCHAR(160) DEFAULT NULL,
  meals        VARCHAR(40)  DEFAULT NULL COMMENT 'e.g. B, B/L, B/L/D',

  sort_order   SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

  KEY idx_itinerary_package (package_id),

  CONSTRAINT fk_itinerary_package FOREIGN KEY (package_id)
    REFERENCES tour_packages(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
