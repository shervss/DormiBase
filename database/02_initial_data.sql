-- =====================================================================
-- DormiBase - 02_initial_data.sql
-- Floors, the 66 initial rooms, their 304 beds, and the first admin login.
-- =====================================================================
USE dormibase;

INSERT INTO floors (floor_code, floor_name) VALUES
    ('A', 'Ground Floor'),
    ('B', 'Second Floor'),
    ('C', 'Third Floor'),
    ('D', 'Fourth Floor');

-- 66 rooms: A01-A16, B01-B16, C01-C17, D01-D17
-- The rate is the default monthly rent per bed.
INSERT INTO rooms (room_id, floor_code, monthly_rate) VALUES
    -- Ground Floor
    ('A01','A',5000.00), ('A02','A',5000.00), ('A03','A',5000.00), ('A04','A',5000.00),
    ('A05','A',5000.00), ('A06','A',5000.00), ('A07','A',5000.00), ('A08','A',5000.00),
    ('A09','A',5000.00), ('A10','A',5000.00), ('A11','A',5000.00), ('A12','A',5000.00),
    ('A13','A',5000.00), ('A14','A',5000.00), ('A15','A',5000.00), ('A16','A',5000.00),
    -- Second Floor
    ('B01','B',5000.00), ('B02','B',5000.00), ('B03','B',5000.00), ('B04','B',5000.00),
    ('B05','B',5000.00), ('B06','B',5000.00), ('B07','B',5000.00), ('B08','B',5000.00),
    ('B09','B',5000.00), ('B10','B',5000.00), ('B11','B',5000.00), ('B12','B',5000.00),
    ('B13','B',5000.00), ('B14','B',5000.00), ('B15','B',5000.00), ('B16','B',5000.00),
    -- Third Floor
    ('C01','C',5000.00), ('C02','C',5000.00), ('C03','C',5000.00), ('C04','C',5000.00),
    ('C05','C',5000.00), ('C06','C',5000.00), ('C07','C',5000.00), ('C08','C',5000.00),
    ('C09','C',5000.00), ('C10','C',5000.00), ('C11','C',5000.00), ('C12','C',5000.00),
    ('C13','C',5000.00), ('C14','C',5000.00), ('C15','C',5000.00), ('C16','C',5000.00),
    ('C17','C',5000.00),
    -- Fourth Floor
    ('D01','D',5000.00), ('D02','D',5000.00), ('D03','D',5000.00), ('D04','D',5000.00),
    ('D05','D',5000.00), ('D06','D',5000.00), ('D07','D',5000.00), ('D08','D',5000.00),
    ('D09','D',5000.00), ('D10','D',5000.00), ('D11','D',5000.00), ('D12','D',5000.00),
    ('D13','D',5000.00), ('D14','D',5000.00), ('D15','D',5000.00), ('D16','D',5000.00),
    ('D17','D',5000.00);

-- Every room has 4 beds...
INSERT INTO beds (bed_id, room_id, bed_number)
SELECT CONCAT(r.room_id, '-B', n.num), r.room_id, n.num
FROM rooms r
CROSS JOIN (SELECT 1 AS num UNION SELECT 2 UNION SELECT 3 UNION SELECT 4) AS n;

-- ...and these rooms have a 5th bed (76 beds per floor).
INSERT INTO beds (bed_id, room_id, bed_number)
SELECT CONCAT(room_id, '-B5'), room_id, 5
FROM rooms
WHERE room_id BETWEEN 'A01' AND 'A12'
   OR room_id BETWEEN 'B01' AND 'B12'
   OR room_id BETWEEN 'C01' AND 'C08'
   OR room_id BETWEEN 'D01' AND 'D08';

-- First administrator.  Username: admin   Password: Admin@123
INSERT INTO users (username, password_hash, full_name, role, must_change_password) VALUES
    ('admin', '$2y$10$jbFrwoYtDfAYIrtIgTQ7eOyAkd3Jv1disjFrmX4sIBbpHRQgT9wWe', 'Admin', 'admin', 0);
