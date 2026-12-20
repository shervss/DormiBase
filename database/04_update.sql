-- =====================================================================
-- DormiBase - 04_update.sql
-- ONLY for a database made with the first version of DormiBase. New
-- installations do not need it: 01_schema.sql already has this structure.
-- Updates the database WITHOUT deleting it. All tenants, stays, bills,
-- payments, and receipts are kept. It is safe to run more than once.
-- Adds: middle name, profile picture, dormitory ID date, checked mobile
-- numbers, 7-digit cash invoice numbers, and receipt replacement.
-- =====================================================================
USE dormibase;
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

DROP FUNCTION IF EXISTS has_column;
DROP PROCEDURE IF EXISTS update_tables;
DELIMITER $$

CREATE FUNCTION has_column(p_table VARCHAR(64), p_column VARCHAR(64)) RETURNS INT READS SQL DATA
RETURN (SELECT COUNT(*) FROM information_schema.columns
        WHERE table_schema = DATABASE() AND table_name = p_table AND column_name = p_column)$$

CREATE PROCEDURE update_tables()
BEGIN
    -- ----- Tenants: new details and a required, checked mobile number -----
    IF has_column('tenants', 'middle_name') = 0 THEN
        -- 0917 123 4567, 0917-123-4567, and +63 917 123 4567 all become 09171234567
        UPDATE tenants SET phone = REGEXP_REPLACE(phone, '[^0-9]', '');
        UPDATE tenants SET phone = CONCAT('0', SUBSTRING(phone, 3)) WHERE phone REGEXP '^639[0-9]{9}$';
        IF EXISTS (SELECT 1 FROM tenants WHERE phone NOT REGEXP '^09[0-9]{9}$') THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT =
                'Update stopped: correct the tenants whose phone is not a Philippine mobile number, then run this file again.';
        END IF;

        ALTER TABLE tenants
            ADD COLUMN middle_name  VARCHAR(60) NULL AFTER first_name,
            ADD COLUMN photo        VARCHAR(60) NULL,          -- file name in uploads/photos
            ADD COLUMN id_issued_on DATE        NULL,          -- date of the current dormitory ID
            ADD CONSTRAINT chk_tenant_phone CHECK (phone REGEXP '^09[0-9]{9}$');

        -- A tenant login must belong to a tenant, and staff logins must not.
        -- (users.tenant_id already has a FOREIGN KEY and a UNIQUE key.)
        ALTER TABLE users
            ADD CONSTRAINT chk_users_tenant CHECK ((role = 'tenant') = (tenant_id IS NOT NULL));
    END IF;

    -- ----- Stays: the original move-in date, which stays the same after a transfer -----
    IF has_column('bed_assignments', 'moved_in_on') = 0 THEN
        ALTER TABLE bed_assignments ADD COLUMN moved_in_on DATE NULL AFTER start_date;
        UPDATE bed_assignments SET moved_in_on = start_date;
        REPEAT -- a stay that starts on the day another one ended is a transfer
            UPDATE bed_assignments a
            JOIN bed_assignments before_it ON before_it.tenant_id = a.tenant_id
             AND before_it.end_date = a.start_date AND before_it.assignment_id < a.assignment_id
            SET a.moved_in_on = before_it.moved_in_on
            WHERE a.moved_in_on <> before_it.moved_in_on;
        UNTIL ROW_COUNT() = 0 END REPEAT;
        ALTER TABLE bed_assignments MODIFY moved_in_on DATE NOT NULL;
    END IF;

    -- ----- Payments: cash invoice number instead of reference number -----
    IF has_column('payments', 'cash_invoice_no') = 0 THEN
        -- CHAR(7) keeps the zeros in front, e.g. 0000123.
        -- The UNIQUE key is on a generated column, so a number can be used by only
        -- ONE valid payment, but a voided payment can be recorded again correctly.
        ALTER TABLE payments
            ADD COLUMN cash_invoice_no CHAR(7) NULL AFTER method,
            ADD COLUMN valid_invoice_no CHAR(7) AS (IF(voided_at IS NULL, cash_invoice_no, NULL)) VIRTUAL,
            ADD UNIQUE KEY uq_valid_invoice (valid_invoice_no),
            ADD CONSTRAINT chk_invoice_no CHECK (cash_invoice_no REGEXP '^[0-9]{7}$');

        -- Keep old reference numbers (except the made-up DEMO ones) in the notes
        UPDATE payments SET notes = LEFT(CONCAT_WS('. ', notes, CONCAT('Old reference: ', reference_no)), 255)
        WHERE reference_no IS NOT NULL AND reference_no NOT LIKE 'DEMO-%';
        ALTER TABLE payments DROP COLUMN reference_no;
    END IF;

    -- ----- Receipts: a replaced file is kept, but only one is current -----
    IF has_column('receipts', 'replaced_at') = 0 THEN
        ALTER TABLE receipts ADD COLUMN replaced_at DATETIME NULL;
        UPDATE receipts r
        JOIN (SELECT payment_id, MAX(receipt_id) AS newest FROM receipts GROUP BY payment_id) n
          ON n.payment_id = r.payment_id AND r.receipt_id < n.newest
        SET r.replaced_at = NOW();
        ALTER TABLE receipts
            ADD COLUMN current_payment INT UNSIGNED AS (IF(replaced_at IS NULL, payment_id, NULL)) VIRTUAL,
            ADD UNIQUE KEY uq_current_receipt (current_payment);
    END IF;

    -- From now on every payment needs a cash invoice number
    IF NOT EXISTS (SELECT 1 FROM payments WHERE cash_invoice_no IS NULL) THEN
        ALTER TABLE payments MODIFY cash_invoice_no CHAR(7) NOT NULL;
    END IF;
END$$

DELIMITER ;
CALL update_tables();

-- ---------------------------------------------------------------------
-- VIEWS (the same as in 01_schema.sql)
-- ---------------------------------------------------------------------

-- Every bill with its total VALID payments, balance, and current status.
CREATE OR REPLACE VIEW v_bills AS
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
CREATE OR REPLACE VIEW v_payments AS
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

-- Every tenant with the bed they currently occupy (if any).
CREATE OR REPLACE VIEW v_tenants AS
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
-- BILLING PROCEDURE (the same as in 01_schema.sql)
-- ---------------------------------------------------------------------
DROP PROCEDURE IF EXISTS generate_bills;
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

DROP PROCEDURE update_tables;
DROP FUNCTION has_column;

SELECT 'Update finished' AS result,
       (SELECT COUNT(*) FROM tenants)  AS tenants,
       (SELECT COUNT(*) FROM bills)    AS bills,
       (SELECT COUNT(*) FROM payments) AS payments,
       (SELECT COUNT(*) FROM receipts) AS receipts;

-- Refresh the table statistics. Without this, MySQL may still think the new
-- tables are empty and choose a very slow way to join them.
ANALYZE TABLE floors, rooms, beds, tenants, emergency_contacts, bed_assignments,
              bills, payments, receipts, reminders, users;
