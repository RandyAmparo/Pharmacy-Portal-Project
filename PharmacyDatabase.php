<?php
/**
 * CIS 344 — Pharmacy Portal 2.0 (STUDENT STARTER)
 * Database access layer. Complete the marked TODO methods.
 * Expected tables: Users, Medications, Prescriptions, Inventory, Sales.
 * Expected view: MedicationInventoryView.
 * Uses the schema from the project handout; no real patient information.
 */
class PharmacyDatabase
{
    private mysqli $connection;

    public function __construct()
    {
        // Set these environment variables, or replace the defaults locally.
        // Never commit real credentials to a public repository.
        $host = getenv('PHARMACY_DB_HOST') ?: 'localhost';
        $port = (int) (getenv('PHARMACY_DB_PORT') ?: 3306);
        $name = getenv('PHARMACY_DB_NAME') ?: 'pharmacy_portal_db';
        $user = getenv('PHARMACY_DB_USER') ?: 'root';
        $password = getenv('PHARMACY_DB_PASSWORD') ?: '';

        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        $this->connection = new mysqli($host, $user, $password, $name, $port);
        $this->connection->set_charset('utf8mb4');
    }

    /** WORKING EXAMPLE: retrieve prescriptions and medication names with a JOIN. */
    public function getAllPrescriptions(): array
    {
        $sql = 'SELECT p.prescriptionId, p.userId, p.medicationId,
                       m.medicationName, p.prescribedDate,
                       p.dosageInstructions, p.quantity, p.refillCount
                FROM Prescriptions AS p
                INNER JOIN Medications AS m ON m.medicationId = p.medicationId
                ORDER BY p.prescribedDate DESC';
        return $this->connection->query($sql)->fetch_all(MYSQLI_ASSOC);
    }

    /** WORKING EXAMPLE: look up a patient safely using a prepared statement. */
    public function findPatientByUsername(string $userName): ?array
    {
        $stmt = $this->connection->prepare(
            "SELECT userId, userName, contactInfo, userType
             FROM Users WHERE userName = ? AND userType = 'patient'"
        );
        $stmt->bind_param('s', $userName);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row ?: null;
    }

    /** STUDENT TASK 1: complete prescription creation. */
    public function addPrescription(
        string $patientUserName,
        int $medicationId,
        string $dosageInstructions,
        int $quantity
    ): int {
        // TODO: Validate positive quantity and valid medication ID.
        if ($quantity <= 0 || $medicationId <= 0) {
            throw new InvaildArgumentExpection("Quantity and medication ID must be postive.");
         }
    
    
        // TODO: Use findPatientByUsername() to locate an existing patient.
        $patient = $this->findPatientByUsername($patientUserName);
        
        if (!$patient){
            throw new InvalidArgumentExpection("Patient not found.");
        }

        $patientId = $patient['userId'];
        // TODO: Check that the medication exists.
         $stmt->bind_param("i", $medicationId);
         $stmt->execute();

             $medication = $stmt->get_result()->fetch_assoc();
             $stmt->close();

         if (!$medication) {
             throw new Exception("Medication not found.");
             }

        // TODO: Insert using a prepared statement. Include prescribedDate
        //       (required by the original schema), e.g. NOW()
            $stmt = $this->connection->prepare("INSERT INTO Prescriptions 
        (userId, medicationId, prescribedDate, dosageInstructions, quantity, refillCount)
        VALUES (?, ?, NOW(), ?, ?, 0)"
    );
        // TODO: Return the new prescriptionId. Throw a helpful exception on failure.
            $stmt->bind_param("iisi",
        $patientId,
        $medicationId,
        $dosageInstructions,
        $quantity
    );
        $stmt->execute();
        $id = $this->connection->insert_id;
        $stmt->close();

     return $id;
    }

    

    /** STUDENT TASK 2: add a user, validating the user type and duplicates. */
    public function addUser(string $userName, string $contactInfo, string $userType): int
    {

        // TODO: Allow only 'patient' or 'pharmacist'.
        if ($userType !== 'patient' && $userType !== 'pharmacist') {
        throw new InvalidArgumentException("Invalid user type.");
    }
        // TODO: Reject blank usernames and handle duplicate usernames.
        if ($userType !== 'patient' && $userType !== 'pharmacist') {
            throw new InvalidArgumentException("Invalid user type.");
        }
        // TODO: Use a prepared INSERT and return the new userId.
     $userName = trim($userName);

        if ($userName === '') {
            throw new InvalidArgumentException("Username cannot be empty.");
        }

        $stmt = $this->connection->prepare(
            "SELECT userId FROM Users WHERE userName = ?"
        );

        $stmt->bind_param("s", $userName);
        $stmt->execute();

        $existingUser = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($existingUser) {
            throw new Exception("Username already exists.");
        }

        // TODO: Use a prepared INSERT and return the new userId.
        $stmt = $this->connection->prepare(
            "INSERT INTO Users (userName, contactInfo, userType)
             VALUES (?, ?, ?)"
        );

        $stmt->bind_param(
            "sss",
            $userName,
            $contactInfo,
            $userType
        );

        try {
            $stmt->execute();
            $id = $this->connection->insert_id;
        } catch (mysqli_sql_exception $error) {
            if ($error->getCode() === 1062) {
                throw new RuntimeException("Username already exists.");
            }

            throw $error;
        } finally {
            $stmt->close();
        }

        return $id;
    }

    /** STUDENT TASK 3: query the required database view. */
    public function medicationInventory(): array
    {
        // TODO: SELECT from MedicationInventoryView.
        $sql = "SELECT * FROM MedicationInventoryView";

        $result = $this->connection->query($sql);

        // TODO: Return an array of associative rows.
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    /** STUDENT TASK 4: patient-specific prescription history using JOINs. */
    public function getPatientPrescriptionHistory(int $patientId): array
    {
        // TODO: Query prescriptions for this patient with medication details.
        $sql = "SELECT p.prescriptionId, p.userId, p.medicationId,
                       m.medicationName, p.prescribedDate,
                       p.dosageInstructions, p.quantity, p.refillCount
                FROM Prescriptions AS p
                INNER JOIN Medications AS m
                ON m.medicationId = p.medicationId
                WHERE p.userId = ?
                ORDER BY p.prescribedDate DESC";

        // TODO: Use a prepared statement and order newest first.
        $stmt = $this->connection->prepare($sql);

        $stmt->bind_param("i", $patientId);
        $stmt->execute();

        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        $stmt->close();

        return $rows;
    }

    /** STUDENT TASK 5: low-stock report with a configurable threshold. */
    public function getLowStockMedications(int $threshold): array
    {
        // TODO: Validate threshold >= 0.
        if ($threshold < 0) {
            throw new InvalidArgumentException(
                "Threshold cannot be negative."
            );
        }

        // TODO: Join Medications with Inventory and filter low stock.
        $sql = "SELECT m.medicationId, m.medicationName,
                       i.quantityAvailable as stockQuantity
                FROM Medications AS m
                INNER JOIN Inventory AS i
                ON m.medicationId = i.medicationId
                WHERE i.quantityAvailable < ?
                ORDER BY i.quantityAvailable ASC";

        $stmt = $this->connection->prepare($sql);

        $stmt->bind_param("i", $threshold);
        $stmt->execute();

        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        $stmt->close();

        return $rows;
    }

    /** STUDENT TASK 6: call a transactional MySQL ProcessSale procedure. */
    public function processSale(
        int $prescriptionId,
        int $quantitySold
    ): void {

        // TODO: Validate inputs and CALL ProcessSale(?, ?).
        if ($prescriptionId < 1 || $quantitySold < 1) {
            throw new InvalidArgumentException(
                "Invalid prescription ID or quantity."
            );
        }

        // The stored procedure must atomically record the sale and decrement
        // inventory; insufficient stock must leave both tables unchanged.
        $stmt = $this->connection->prepare(
            "CALL ProcessSale(?, ?)"
        );

        $stmt->bind_param(
            "ii",
            $prescriptionId,
            $quantitySold
        );

        try {
            $stmt->execute();
        } finally {
            $stmt->close();
        }

        // Clear any remaining results from the stored procedure.
        while ($this->connection->more_results()) {
            $this->connection->next_result();

            $result = $this->connection->store_result();

            if ($result) {
                $result->free();
            }
        }
    }
}
