-- =====================================================================
-- Migration 067 — tour bookings and travellers
--
-- A booking is one client taking one trip: which package (or a bespoke
-- arrangement), on what dates, for how many people, at what price, and
-- where it has got to. It is the transactional record the business runs
-- on — the equivalent of a job card in the system this was rebuilt from.
--
-- Two tables. The booking is the sale and its state. The travellers are
-- the manifest — the named people going, with the passport details a
-- tour operator has to collect. They are separate because the headcount
-- on the booking is known long before the names are, and a booking is
-- still a booking with nobody named on it yet.
--
-- The invoice for a booking is an ordinary row in `documents`, linked
-- here by document_id. Nothing about billing is duplicated; a booking
-- points at its invoice and the money lives where all money lives.
--
-- Safe to re-run. Apply with:  php migrate.php  (or open upgrade.php)
-- =====================================================================

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS bookings (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

  -- Auto-allocated, e.g. BKG-2026-0001. Filled by App\Core\Numbering.
  reference     VARCHAR(30) NOT NULL,

  client_id     INT UNSIGNED NOT NULL,

  -- The package this came from, where there is one. NULL for a bespoke
  -- trip put together for the client. ON DELETE SET NULL so retiring a
  -- package never erases the bookings made from it.
  package_id    INT UNSIGNED DEFAULT NULL,

  -- What to call this booking. Defaults from the package name but can be
  -- made specific — "Mara Safari — Ochieng family, Dec 2026".
  title         VARCHAR(200) NOT NULL,
  destination   VARCHAR(180) DEFAULT NULL,

  start_date    DATE DEFAULT NULL,
  end_date      DATE DEFAULT NULL,

  -- Headcount. The named manifest lives in booking_travellers and may be
  -- filled in later, so these counts stand on their own.
  pax_adults    SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  pax_children  SMALLINT UNSIGNED NOT NULL DEFAULT 0,

  -- enquiry | confirmed | deposit_paid | paid | travelling | completed | cancelled
  status        VARCHAR(20) NOT NULL DEFAULT 'enquiry',

  currency      VARCHAR(5) NOT NULL DEFAULT 'KES',
  -- What the trip costs the client in total, and the deposit asked for to
  -- confirm it. Both are plain figures the operator sets; the invoice,
  -- when raised, is what actually tracks paid vs outstanding.
  total_amount   DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  deposit_amount DECIMAL(14,2) NOT NULL DEFAULT 0.00,

  -- The invoice raised for this booking, once there is one.
  document_id   INT UNSIGNED DEFAULT NULL,

  notes         TEXT DEFAULT NULL,
  created_by    INT UNSIGNED DEFAULT NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

  UNIQUE KEY uq_booking_reference (reference),
  KEY idx_booking_client (client_id),
  KEY idx_booking_package (package_id),
  KEY idx_booking_status (status),
  KEY idx_booking_start (start_date),
  KEY idx_booking_document (document_id),

  CONSTRAINT fk_booking_client   FOREIGN KEY (client_id)   REFERENCES clients(id)        ON DELETE CASCADE,
  CONSTRAINT fk_booking_package  FOREIGN KEY (package_id)  REFERENCES tour_packages(id)  ON DELETE SET NULL,
  CONSTRAINT fk_booking_document FOREIGN KEY (document_id) REFERENCES documents(id)      ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- The people travelling on a booking.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS booking_travellers (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  booking_id      INT UNSIGNED NOT NULL,

  full_name       VARCHAR(160) NOT NULL,
  -- adult | child | infant
  traveller_type  VARCHAR(10) NOT NULL DEFAULT 'adult',

  -- The one the operator deals with. Shown first and used as the contact
  -- on documents when the booking has no other steer.
  is_lead         TINYINT(1) NOT NULL DEFAULT 0,

  -- What a tour operator collects for tickets, visas and hotels.
  passport_number VARCHAR(40)  DEFAULT NULL,
  nationality     VARCHAR(60)  DEFAULT NULL,
  date_of_birth   DATE         DEFAULT NULL,
  notes           VARCHAR(255) DEFAULT NULL COMMENT 'Dietary needs, mobility, room-sharing',

  sort_order      SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

  KEY idx_traveller_booking (booking_id),

  CONSTRAINT fk_traveller_booking FOREIGN KEY (booking_id)
    REFERENCES bookings(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
