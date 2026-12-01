<link rel="stylesheet" href="styles.css">
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Patient History — Student TODO | Pharmacy Portal 2.0</title>
</head>

<body>
    <header>
        <h1>Patient History — Student TODO</h1>
        <nav><a href="index.php">Home</a> | <a href="index.php?action=addPrescription">Add Prescription</a> | <a
                href="index.php?action=viewPrescription">View Prescriptions</a> | <a
                href="index.php?action=viewInventory">Inventory</a></nav>
    </header>
    <main>
        <form method="get" action="index.php"><input type="hidden" name="action" value="patientHistory">
            <label>Patient ID <input type="number" name="patient_id" min="1" required></label><button
                type="submit">Search</button>
        </form>
        <?php if (isset($_GET['patient_id'])): ?>

    <?php if (!empty($prescriptions)): ?>

        <table border="1" cellpadding="6">

            <thead>
                <tr>
                    <th>Prescription ID</th>
                    <th>Patient ID</th>
                    <th>Medication ID</th>
                    <th>Medication Name</th>
                    <th>Prescribed Date</th>
                    <th>Dosage Instructions</th>
                    <th>Quantity</th>
                    <th>Refill Count</th>
                </tr>
            </thead>

            <tbody>
                <?php foreach ($prescriptions as $p): ?>

                    <tr>
                        <td><?= htmlspecialchars((string) $p['prescriptionId']) ?></td>

                        <td><?= htmlspecialchars((string) $p['userId']) ?></td>

                        <td><?= htmlspecialchars((string) $p['medicationId']) ?></td>

                        <td><?= htmlspecialchars($p['medicationName']) ?></td>

                        <td><?= htmlspecialchars($p['prescribedDate']) ?></td>

                        <td><?= htmlspecialchars((string) $p['dosageInstructions']) ?></td>

                        <td><?= htmlspecialchars((string) $p['quantity']) ?></td>

                        <td><?= htmlspecialchars((string) $p['refillCount']) ?></td>
                    </tr>

                <?php endforeach; ?>
            </tbody>

        </table>

    <?php else: ?>

        <p>No prescriptions found for this patient.</p>

    <?php endif; ?>

<?php endif; ?>
    </main>
</body>

</html>
