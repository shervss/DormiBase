-- =====================================================================
-- DormiBase - 01_schema.sql
-- Creates the database, tables, views, and the billing procedure.
-- WARNING: running this file deletes any existing DormiBase data.
-- To update an older database without losing its records, use 04_update.sql.
-- =====================================================================

DROP DATABASE IF EXISTS dormibase;
CREATE DATABASE dormibase CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE dormibase;
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- ROOMS AND BEDS
-- ---------------------------------------------------------------------

-- One row per floor. The floor code is the first letter of the room ID.
CREATE TABLE floors (
    floor_code  CHAR(1)      NOT NULL PRIMARY KEY,      -- A, B, C, D
    floor_name  VARCHAR(30)  NOT NULL UNIQUE            -- Ground Floor, ...
) ENGINE=InnoDB;

-- Room ID = floor code + two-digit number, e.g. A02
CREATE TABLE rooms (
    room_id       VARCHAR(5)    NOT NULL PRIMARY KEY,
    floor_code    CHAR(1)       NOT NULL,
    monthly_rate  DECIMAL(10,2) NOT NULL,               -- default rent PER BED
    CONSTRAINT fk_rooms_floor FOREIGN KEY (floor_code) REFERENCES floors(floor_code),
    CONSTRAINT chk_rooms_rate CHECK (monthly_rate >= 0)
) ENGINE=InnoDB;

-- Bed ID = room ID + '-B' + bed number, e.g. A02-B1
CREATE TABLE beds (
    bed_id             VARCHAR(10) NOT NULL PRIMARY KEY,
    room_id            VARCHAR(5)  NOT NULL,
    bed_number         TINYINT UNSIGNED NOT NULL,
    under_maintenance  TINYINT(1)  NOT NULL DEFAULT 0,
    UNIQUE KEY uq_bed_number (room_id, bed_number),
    CONSTRAINT fk_beds_room FOREIGN KEY (room_id) REFERENCES rooms(room_id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- TENANTS
-- ---------------------------------------------------------------------

CREATE TABLE tenants (
    tenant_id     INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    first_name    VARCHAR(60)  NOT NULL,
    middle_name   VARCHAR(60)  NULL,
    last_name     VARCHAR(60)  NOT NULL,
    phone         VARCHAR(20)  NOT NULL,                -- Philippine mobile: 09171234567
    email         VARCHAR(120) NULL,
    home_address  VARCHAR(255) NULL,
    occupation    VARCHAR(100) NULL,                    -- school or workplace
    created_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    photo         VARCHAR(60)  NULL,                    -- file name in uploads/photos
    id_issued_on  DATE         NULL,                    -- date of the current dormitory ID
    KEY idx_tenant_name (last_name, first_name),
    CONSTRAINT chk_tenant_phone CHECK (phone REGEXP '^09[0-9]{9}$')
) ENGINE=InnoDB;

CREATE TABLE emergency_contacts (
    contact_id    INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    tenant_id     INT UNSIGNED NOT NULL,
    full_name     VARCHAR(120) NOT NULL,
    relationship  VARCHAR(40)  NOT NULL,
    phone         VARCHAR(20)  NOT NULL,
    CONSTRAINT fk_contacts_tenant FOREIGN KEY (tenant_id)
        REFERENCES tenants(tenant_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- USER ACCOUNTS (admin, caretaker, tenant)
-- A tenant login must belong to one tenant, and staff logins to none.
-- ---------------------------------------------------------------------

CREATE TABLE users (
    user_id               INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    username              VARCHAR(50)  NOT NULL UNIQUE,
    password_hash         VARCHAR(255) NOT NULL,
    full_name             VARCHAR(120) NOT NULL,
    role                  ENUM('admin','caretaker','tenant') NOT NULL,
    tenant_id             INT UNSIGNED NULL UNIQUE,     -- only for tenant logins
    is_active             TINYINT(1)   NOT NULL DEFAULT 1,
    must_change_password  TINYINT(1)   NOT NULL DEFAULT 1,
    created_at            TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_users_tenant FOREIGN KEY (tenant_id) REFERENCES tenants(tenant_id),
    CONSTRAINT chk_users_tenant CHECK ((role = 'tenant') = (tenant_id IS NOT NULL))
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- BED ASSIGNMENTS (the digital move-in / move-out logbook)
-- end_date IS NULL means the tenant is still staying in that bed.
-- The two generated columns let the DATABASE enforce:
--   * one current tenant per bed
--   * one current bed per tenant
-- (a UNIQUE key ignores NULLs, so finished stays are not restricted)
-- ---------------------------------------------------------------------

CREATE TABLE bed_assignments (
    assignment_id   INT UNSIGNED  NOT NULL AUTO_INCREMENT PRIMARY KEY,
    tenant_id       INT UNSIGNED  NOT NULL,
    bed_id          VARCHAR(10)   NOT NULL,
    start_date      DATE          NOT NULL,             -- first day in this bed
    moved_in_on     DATE          NOT NULL,             -- original move-in, kept after a transfer
    end_date        DATE          NULL,
    monthly_rent    DECIMAL(10,2) NOT NULL,
    due_day         TINYINT UNSIGNED NOT NULL,          -- day of the month, 1-31
    billing_start   DATE          NOT NULL,             -- first month to bill (YYYY-MM-01)
    current_bed     VARCHAR(10)   AS (IF(end_date IS NULL, bed_id, NULL)) VIRTUAL,
    current_tenant  INT UNSIGNED  AS (IF(end_date IS NULL, tenant_id, NULL)) VIRTUAL,
    UNIQUE KEY uq_current_bed (current_bed),
    UNIQUE KEY uq_current_tenant (current_tenant),
    CONSTRAINT fk_assign_tenant FOREIGN KEY (tenant_id) REFERENCES tenants(tenant_id),
    CONSTRAINT fk_assign_bed FOREIGN KEY (bed_id) REFERENCES beds(bed_id),
    CONSTRAINT chk_assign_due CHECK (due_day BETWEEN 1 AND 31),
    CONSTRAINT chk_assign_dates CHECK (end_date IS NULL OR end_date >= start_date)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- BILLING AND PAYMENTS
-- ---------------------------------------------------------------------

-- One bill per tenant per month.
CREATE TABLE bills (
    bill_id        INT UNSIGNED  NOT NULL AUTO_INCREMENT PRIMARY KEY,
    tenant_id      INT UNSIGNED  NOT NULL,
    bed_id         VARCHAR(10)   NOT NULL,              -- bed occupied when billed
    billing_month  DATE          NOT NULL,              -- always the 1st of the month
    due_date       DATE          NOT NULL,
    amount         DECIMAL(10,2) NOT NULL,
    note           VARCHAR(255)  NULL,                  -- reason if an admin adjusts it
    created_at     TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_bill_month (tenant_id, billing_month),
    KEY idx_bill_month (billing_month),
    KEY idx_bill_due (due_date),
    CONSTRAINT fk_bills_tenant FOREIGN KEY (tenant_id) REFERENCES tenants(tenant_id),
    CONSTRAINT fk_bills_bed FOREIGN KEY (bed_id) REFERENCES beds(bed_id),
    CONSTRAINT chk_bill_amount CHECK (amount >= 0)
) ENGINE=InnoDB;

-- A bill can have several payments (partial payments).
-- Payments are never deleted; mistakes are VOIDED so the record stays.
-- The invoice number is CHAR(7) to keep the zeros in front, e.g. 0000123.
-- The generated column lets only ONE valid payment use a number, but a
-- voided payment can be recorded again with the same paper invoice.
CREATE TABLE payments (
    payment_id        INT UNSIGNED  NOT NULL AUTO_INCREMENT PRIMARY KEY,
    bill_id           INT UNSIGNED  NOT NULL,
    amount            DECIMAL(10,2) NOT NULL,
    payment_date      DATE          NOT NULL,
    method            ENUM('Cash','GCash','Bank Transfer','Other') NOT NULL DEFAULT 'Cash',
    cash_invoice_no   CHAR(7)       NOT NULL,
    notes             VARCHAR(255)  NULL,
    recorded_by       INT UNSIGNED  NOT NULL,
    created_at        TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    voided_at         DATETIME      NULL,
    voided_by         INT UNSIGNED  NULL,
    void_reason       VARCHAR(255)  NULL,
    valid_invoice_no  CHAR(7)       AS (IF(voided_at IS NULL, cash_invoice_no, NULL)) VIRTUAL,
    UNIQUE KEY uq_valid_invoice (valid_invoice_no),
    KEY idx_payment_date (payment_date),
    CONSTRAINT fk_pay_bill FOREIGN KEY (bill_id) REFERENCES bills(bill_id),
    CONSTRAINT fk_pay_user FOREIGN KEY (recorded_by) REFERENCES users(user_id),
    CONSTRAINT fk_pay_void_user FOREIGN KEY (voided_by) REFERENCES users(user_id),
    CONSTRAINT chk_pay_amount CHECK (amount > 0),
    CONSTRAINT chk_invoice_no CHECK (cash_invoice_no REGEXP '^[0-9]{7}$')
) ENGINE=InnoDB;

-- The file itself is saved in /uploads/receipts; this table stores its details.
-- A replaced receipt stays in the records, but each payment has one current receipt.
CREATE TABLE receipts (
    receipt_id       INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    payment_id       INT UNSIGNED NOT NULL,
    original_name    VARCHAR(150) NOT NULL,
    stored_name      VARCHAR(60)  NOT NULL UNIQUE,
    mime_type        VARCHAR(50)  NOT NULL,
    file_size        INT UNSIGNED NOT NULL,
    uploaded_by      INT UNSIGNED NOT NULL,
    uploaded_at      TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    replaced_at      DATETIME     NULL,
    current_payment  INT UNSIGNED AS (IF(replaced_at IS NULL, payment_id, NULL)) VIRTUAL,
    UNIQUE KEY uq_current_receipt (current_payment),
    CONSTRAINT fk_receipt_payment FOREIGN KEY (payment_id) REFERENCES payments(payment_id),
    CONSTRAINT fk_receipt_user FOREIGN KEY (uploaded_by) REFERENCES users(user_id)
) ENGINE=InnoDB;

-- Reminders appear in the tenant's DormiBase account.
CREATE TABLE reminders (
    reminder_id  INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    bill_id      INT UNSIGNED NOT NULL,
    message      VARCHAR(500) NOT NULL,
    sent_by      INT UNSIGNED NOT NULL,
    sent_at      TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    read_at      DATETIME     NULL,
    CONSTRAINT fk_remind_bill FOREIGN KEY (bill_id) REFERENCES bills(bill_id) ON DELETE CASCADE,
    CONSTRAINT fk_remind_user FOREIGN KEY (sent_by) REFERENCES users(user_id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- FUNCTION: how many days before the due date a bill becomes "Due soon".
-- Change the number here to change the rule everywhere.
-- ---------------------------------------------------------------------
CREATE FUNCTION due_soon_days() RETURNS INT DETERMINISTIC NO SQL RETURN 10;

-- ---------------------------------------------------------------------
-- VIEWS: statuses are always COMPUTED, never typed in or stored, so they
-- can never be out of date. The pages, the dashboard, and the reports all
-- read these views, so they always use the same rules.
-- ---------------------------------------------------------------------

-- Every bill with its total VALID payments, balance, and current status.
CREATE VIEW v_bills AS
SELECT
    x.*,
    x.amount - x.paid AS balance,
    (x.paid > 0 AND x.paid < x.amount) AS is_partial,
    CASE
        WHEN x.amount - x.paid <= 0                                           THEN 'Paid'
        WHEN x.due_date < CURDATE()                                           THEN 'Overdue'
        WHEN x.due_date <= DATE_ADD(CURDATE(), INTERVAL due_soon_days() DAY)  THEN 'Due soon'
        ELSE 'Upcoming'
    END AS status
FROM (
    SELECT
        b.bill_id, b.tenant_id, b.bed_id, bd.room_id, r.floor_code,
        CONCAT(t.first_name, ' ', t.last_name) AS tenant_name,
        t.phone, b.billing_month, b.due_date, b.amount, b.note,
        COALESCE(SUM(IF(p.voided_at IS NULL, p.amount, 0)), 0) AS paid
    FROM bills b
    JOIN tenants t       ON t.tenant_id = b.tenant_id
    JOIN beds bd         ON bd.bed_id = b.bed_id
    JOIN rooms r         ON r.room_id = bd.room_id
    LEFT JOIN payments p ON p.bill_id = b.bill_id
    GROUP BY b.bill_id
) AS x;

-- Every payment with its tenant, bed, rental month, and current receipt.
CREATE VIEW v_payments AS
SELECT
    p.payment_id, p.bill_id, p.cash_invoice_no, p.amount, p.payment_date, p.method, p.notes,
    p.created_at, p.voided_at, p.void_reason,
    b.tenant_id, b.bed_id, bd.room_id, rm.floor_code, b.billing_month, b.due_date,
    CONCAT(t.first_name, ' ', t.last_name) AS tenant_name,
    u.full_name AS recorded_by_name,
    r.receipt_id
FROM payments p
JOIN bills b         ON b.bill_id = p.bill_id
JOIN beds bd         ON bd.bed_id = b.bed_id
JOIN rooms rm        ON rm.room_id = bd.room_id
JOIN tenants t       ON t.tenant_id = b.tenant_id
JOIN users u         ON u.user_id = p.recorded_by
LEFT JOIN receipts r ON r.payment_id = p.payment_id AND r.replaced_at IS NULL;

-- Every bed with its status and current tenant (if any).
CREATE VIEW v_beds AS
SELECT
    b.bed_id, b.room_id, b.bed_number, b.under_maintenance,
    r.floor_code, f.floor_name, r.monthly_rate,
    a.assignment_id, a.tenant_id, a.start_date,
    CONCAT(t.first_name, ' ', t.last_name) AS tenant_name,
    CASE
        WHEN a.assignment_id IS NOT NULL THEN 'Occupied'
        WHEN b.under_maintenance = 1     THEN 'Maintenance'
        ELSE 'Available'
    END AS status
FROM beds b
JOIN rooms r  ON r.room_id = b.room_id
JOIN floors f ON f.floor_code = r.floor_code
LEFT JOIN bed_assignments a ON a.bed_id = b.bed_id AND a.end_date IS NULL
LEFT JOIN tenants t         ON t.tenant_id = a.tenant_id;

-- Every tenant with the bed they currently occupy (if any).
CREATE VIEW v_tenants AS
SELECT
    t.*,
    CONCAT(t.first_name, ' ', t.last_name) AS full_name,
    CONCAT_WS(' ', t.first_name, t.middle_name, t.last_name) AS complete_name,
    a.assignment_id, a.bed_id, b.bed_number, b.room_id, r.floor_code, f.floor_name,
    a.start_date, a.moved_in_on, a.monthly_rent, a.due_day,
    IF(a.assignment_id IS NULL, 'Moved out', 'Active') AS status
FROM tenants t
LEFT JOIN bed_assignments a ON a.tenant_id = t.tenant_id AND a.end_date IS NULL
LEFT JOIN beds b            ON b.bed_id = a.bed_id
LEFT JOIN rooms r           ON r.room_id = b.room_id
LEFT JOIN floors f          ON f.floor_code = r.floor_code;

-- ---------------------------------------------------------------------
-- PROCEDURE: creates any missing monthly bills (safe to run many times:
-- a tenant never gets two bills for one month). A bill is created when its
-- month starts, or a little earlier when its due date is close enough to
-- appear under "Due soon".
-- ---------------------------------------------------------------------
DELIMITER $$

CREATE PROCEDURE generate_bills()
BEGIN
    DECLARE v_month DATE;
    DECLARE v_last_due DATE;

    SET v_last_due = GREATEST(LAST_DAY(CURDATE()), DATE_ADD(CURDATE(), INTERVAL due_soon_days() DAY));
    SELECT MIN(billing_start) INTO v_month FROM bed_assignments WHERE end_date IS NULL;

    WHILE v_month IS NOT NULL AND v_month <= v_last_due DO
        INSERT INTO bills (tenant_id, bed_id, billing_month, due_date, amount)
        SELECT d.tenant_id, d.bed_id, v_month, d.due_date, d.monthly_rent
        FROM (
            SELECT a.tenant_id, a.bed_id, a.monthly_rent,
                   -- Day 31 becomes day 28/29/30 in shorter months,
                   -- and a bill is never due before the tenant moved in.
                   GREATEST(
                       a.start_date,
                       DATE_ADD(v_month, INTERVAL LEAST(a.due_day, DAY(LAST_DAY(v_month))) - 1 DAY)
                   ) AS due_date
            FROM bed_assignments a
            WHERE a.billing_start <= v_month AND a.end_date IS NULL
        ) AS d
        WHERE d.due_date <= v_last_due
          AND NOT EXISTS (
              SELECT 1 FROM bills b
              WHERE b.tenant_id = d.tenant_id AND b.billing_month = v_month
          )
        ON DUPLICATE KEY UPDATE bills.bill_id = bills.bill_id;

        SET v_month = DATE_ADD(v_month, INTERVAL 1 MONTH);
    END WHILE;
END$$

DELIMITER ;

-- ---------------------------------------------------------------------
-- DATABASE LOGIN USED BY THE WEBSITE (less powerful than root)
-- If you change the password, also change it in config/config.php
-- ---------------------------------------------------------------------
CREATE USER IF NOT EXISTS 'dormibase_app'@'localhost' IDENTIFIED BY 'dormibase_local';
CREATE USER IF NOT EXISTS 'dormibase_app'@'127.0.0.1' IDENTIFIED BY 'dormibase_local';
GRANT SELECT, INSERT, UPDATE, DELETE, EXECUTE ON dormibase.* TO 'dormibase_app'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE, EXECUTE ON dormibase.* TO 'dormibase_app'@'127.0.0.1';
