-- =====================================================================
-- Migration 066 — tour packages
--
-- The catalogue of tours this business sells: a named trip to a
-- destination, so many days and nights, priced per person or per group,
-- with what the price does and does not include. It is to a tour booking
-- what the services catalogue is to a quotation — the thing you pick from
-- when raising one — so it is shaped the same way and sits beside it.
--
-- A package is a template. Booking one (who is travelling, on what dates,
-- and the invoice for it) is a separate concern handled by its own tables
-- in a later migration; nothing here depends on those existing yet.
--
-- Safe to re-run. Apply with:  php migrate.php  (or open upgrade.php)
-- =====================================================================

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS tour_packages (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

  -- Auto-allocated reference, e.g. TUR-2026-0001. Shown on the package and
  -- quoted back to a client; filled by App\Core\Numbering, never by hand.
  code          VARCHAR(30) NOT NULL,

  name          VARCHAR(180) NOT NULL,
  destination   VARCHAR(180) DEFAULT NULL,

  -- A plain label to group and filter by — "Safari", "Beach", "City
  -- break", "Pilgrimage". Free text rather than a foreign key so the
  -- catalogue needs no category administration before it can be used.
  category      VARCHAR(60) DEFAULT NULL,

  summary       VARCHAR(255) DEFAULT NULL,
  description   TEXT DEFAULT NULL,

  -- Length of the trip. Nights can be one fewer than days, or equal for a
  -- trip that starts and ends with an overnight; both are kept rather than
  -- derived, because real itineraries vary.
  days          SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  nights        SMALLINT UNSIGNED NOT NULL DEFAULT 0,

  -- per_person | per_group | from
  -- 'from' is a per-person price that is a starting point rather than the
  -- final figure, shown as "From KES 45,000 pp".
  pricing_type  VARCHAR(20) NOT NULL DEFAULT 'per_person',
  price         DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  currency      VARCHAR(5) NOT NULL DEFAULT 'KES',

  -- Group-size limits, for packages that have them. max_pax NULL means no
  -- stated ceiling.
  min_pax       SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  max_pax       SMALLINT UNSIGNED DEFAULT NULL,

  -- One item per line; the views split on newlines into a tick list.
  inclusions    TEXT DEFAULT NULL,
  exclusions    TEXT DEFAULT NULL,

  is_active     TINYINT(1) NOT NULL DEFAULT 1,
  sort_order    SMALLINT UNSIGNED NOT NULL DEFAULT 0,

  created_by    INT UNSIGNED DEFAULT NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

  UNIQUE KEY uq_tour_package_code (code),
  KEY idx_tour_package_active (is_active),
  KEY idx_tour_package_category (category)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
