-- Run on a new database, not over existing tables.
CREATE DATABASE IF NOT EXISTS pharmacy_portal_db;
USE pharmacy_portal_db;

CREATE TABLE users (
    userId INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    userName VARCHAR(50) NOT NULL UNIQUE,
    contactInfo VARCHAR(100),
    userType ENUM('patient','pharmacist') NOT NULL
) ENGINE=InnoDB;

CREATE TABLE medications (
    medicationId INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    medicationName VARCHAR(100) NOT NULL,
    dosage VARCHAR(50),
    manufacturer VARCHAR(100)
) ENGINE=InnoDB;

CREATE TABLE prescriptions (
    prescriptionId INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    userId INT NOT NULL,
    medicationId INT NOT NULL,
    prescribedDate DATE NOT NULL,
    dosageInstructions VARCHAR(255),
    quantity INT NOT NULL CHECK (quantity > 0),
    refillCount INT NOT NULL DEFAULT 0 CHECK (refillCount >= 0),
    FOREIGN KEY (userId) REFERENCES users(userId),
    FOREIGN KEY (medicationId) REFERENCES medications(medicationId)
) ENGINE=InnoDB;

CREATE TABLE inventory (
    inventoryId INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    medicationId INT NOT NULL UNIQUE,
    quantityAvailable INT NOT NULL CHECK (quantityAvailable >= 0),
    lastUpdated DATE,
    FOREIGN KEY (medicationId) REFERENCES medications(medicationId)
) ENGINE=InnoDB;

CREATE TABLE sales (
    saleId INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    prescriptionId INT NOT NULL,
    saleDate DATE NOT NULL,
    quantitySold INT NOT NULL CHECK (quantitySold > 0),
    saleAmount DECIMAL(10,2) NOT NULL CHECK (saleAmount >= 0),
    FOREIGN KEY (prescriptionId) REFERENCES prescriptions(prescriptionId)
) ENGINE=InnoDB;
