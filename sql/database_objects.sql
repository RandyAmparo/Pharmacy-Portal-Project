-- Pharmacy Portal 2.0: additional database objects
-- Fresh installation: run schema.sql, seed.sql, then database_objects.sql.
-- Existing original database: back up first. If the migration has not
-- already been applied, remove the /* and */ around Section 1 and run once.
-- If schema.sql was used or the migration already ran, leave Section 1 commented.
USE pharmacy_portal_db;

-- SECTION 1: OPTIONAL EXISTING DATABASE MIGRATION
/*
-- Optional migration for the ORIGINAL exported database only.
-- Back up your database first. Run once; do not run after schema.sql.
USE pharmacy_portal_db;
ALTER TABLE users MODIFY userId INT NOT NULL AUTO_INCREMENT;
ALTER TABLE medications MODIFY medicationId INT NOT NULL AUTO_INCREMENT;
ALTER TABLE prescriptions MODIFY prescriptionId INT NOT NULL AUTO_INCREMENT,
    ADD CONSTRAINT chk_prescription_quantity CHECK (quantity > 0),
    ADD CONSTRAINT chk_refill_count CHECK (refillCount >= 0);
ALTER TABLE inventory MODIFY inventoryId INT NOT NULL AUTO_INCREMENT,
    ADD UNIQUE KEY uq_inventory_medication (medicationId),
    ADD CONSTRAINT chk_inventory_quantity CHECK (quantityAvailable >= 0);
ALTER TABLE sales MODIFY saleId INT NOT NULL AUTO_INCREMENT,
    ADD CONSTRAINT chk_sale_quantity CHECK (quantitySold > 0),
    ADD CONSTRAINT chk_sale_amount CHECK (saleAmount >= 0);
-- Match the NOT NULL requirements of the fresh schema.
ALTER TABLE prescriptions MODIFY prescribedDate DATE NOT NULL,
    MODIFY refillCount INT NOT NULL DEFAULT 0;
ALTER TABLE sales MODIFY saleDate DATE NOT NULL,
    MODIFY saleAmount DECIMAL(10,2) NOT NULL;
-- No data deleted. Remove or anonymize any real patient data separately.
*/

-- SECTION 2: VIEWS
USE pharmacy_portal_db;

-- Required medication inventory view.
CREATE OR REPLACE VIEW MedicationInventoryView AS
SELECT m.medicationId, m.medicationName, m.dosage,
       m.manufacturer, i.quantityAvailable
FROM medications AS m
INNER JOIN inventory AS i ON m.medicationId = i.medicationId;

-- Required patient prescription summary view.
CREATE OR REPLACE VIEW PatientPrescriptionSummaryView AS
SELECT u.userName, m.medicationName, p.prescribedDate,
       p.quantity, p.refillCount
FROM prescriptions AS p
INNER JOIN users AS u ON p.userId = u.userId
INNER JOIN medications AS m ON p.medicationId = m.medicationId
WHERE u.userType = 'patient';

-- SECTION 3: STORED PROCEDURES
USE pharmacy_portal_db;
DELIMITER //

DROP PROCEDURE IF EXISTS ProcessSale//
CREATE PROCEDURE ProcessSale(IN p_prescriptionId INT, IN p_quantitySold INT)
BEGIN
    DECLARE v_medicationId INT DEFAULT NULL;
    DECLARE v_stock INT DEFAULT NULL;
    DECLARE v_price DECIMAL(10,2);

    -- Roll back both changes and propagate the original error.
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;
    DECLARE CONTINUE HANDLER FOR NOT FOUND SET v_stock = NULL;

    START TRANSACTION;

    -- Validate the input and locate the medication.
    IF p_prescriptionId IS NULL OR p_prescriptionId < 1
       OR p_quantitySold IS NULL OR p_quantitySold < 1 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Invalid prescription or quantity.';
    END IF;

    SELECT medicationId INTO v_medicationId
    FROM prescriptions WHERE prescriptionId = p_prescriptionId FOR UPDATE;
    IF v_medicationId IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Prescription not found.';
    END IF;

    -- Lock the inventory row to prevent concurrent overselling.
    SELECT quantityAvailable INTO v_stock
    FROM inventory WHERE medicationId = v_medicationId FOR UPDATE;
    IF v_stock IS NULL OR v_stock < p_quantitySold THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Insufficient inventory or missing stock record.';
    END IF;

    -- Fictional unit prices inferred from the exported historical sales.
    -- All other medication IDs use a documented default of $1.00 per unit.
    SET v_price = CASE v_medicationId
        WHEN 101 THEN 0.75
        WHEN 102 THEN 0.75
        WHEN 103 THEN 0.40
        ELSE 1.00
    END;

    INSERT INTO sales (prescriptionId, saleDate, quantitySold, saleAmount)
    VALUES (p_prescriptionId, CURDATE(), p_quantitySold, p_quantitySold * v_price);

    -- Deduct stock exactly once, at sale time.
    UPDATE inventory
    SET quantityAvailable = quantityAvailable - p_quantitySold,
        lastUpdated = CURDATE()
    WHERE medicationId = v_medicationId;

    COMMIT;
END//

DROP PROCEDURE IF EXISTS AddOrUpdateUser//
CREATE PROCEDURE AddOrUpdateUser(
    IN p_userId INT,
    IN p_userName VARCHAR(50),
    IN p_contactInfo VARCHAR(100),
    IN p_userType VARCHAR(20)
)
BEGIN
    -- NULL or zero ID creates a user; an existing positive ID updates that user.
    DECLARE EXIT HANDLER FOR 1062
    BEGIN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Username already exists.';
    END;

    IF p_userName IS NULL OR TRIM(p_userName) = '' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Username cannot be blank.';
    END IF;
    IF p_userType IS NULL OR BINARY p_userType NOT IN ('patient','pharmacist') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Invalid user type.';
    END IF;
    IF p_userId IS NOT NULL AND p_userId < 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Invalid user ID.';
    END IF;

    IF p_userId IS NULL OR p_userId = 0 THEN
        INSERT INTO users (userName, contactInfo, userType)
        VALUES (TRIM(p_userName), p_contactInfo, p_userType);
    ELSE
        IF NOT EXISTS (SELECT 1 FROM users WHERE userId = p_userId) THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'User not found.';
        END IF;
        UPDATE users SET userName = TRIM(p_userName),
            contactInfo = p_contactInfo, userType = p_userType
        WHERE userId = p_userId;
    END IF;
END//

DELIMITER ;

-- SECTION 4: INVENTORY TRIGGER
USE pharmacy_portal_db;
DELIMITER //

DROP TRIGGER IF EXISTS PreventNegativeInventory//
CREATE TRIGGER PreventNegativeInventory
BEFORE UPDATE ON inventory
FOR EACH ROW
BEGIN
    IF NEW.quantityAvailable < 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Inventory cannot be negative.';
    END IF;
END//

DELIMITER ;

