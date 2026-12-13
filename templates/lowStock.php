<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Low Stock | Pharmacy Portal 2.0</title>
    <link rel="stylesheet" href="/Pharmacy_Project/styles.css">
</head>

<body>
    <header>
        <h1>Low Stock </h1>
        <nav><a href="index.php">Home</a> | <a href="index.php?action=addPrescription">Add Prescription</a> | <a
                href="index.php?action=viewPrescription">View Prescriptions</a> | <a
                href="index.php?action=viewInventory">Inventory</a></nav>
    </header>
    <main>
        <form method="get" action="index.php"><input type="hidden" name="action" value="lowStock">
            <label>Threshold <input type="number" name="threshold" min="0"
       value="<?= htmlspecialchars((string) $threshold) ?>" required></label><button
                type="submit">Show</button>
        </form>
        <!-- TODO: Display results from getLowStockMedications(). -->

<?php if (!empty($medications)): ?>

    <table border="1" cellpadding="6">

        <thead>
            <tr>
                <th>Medication ID</th>
                <th>Medication Name</th>
                <th>Stock Quantity</th>
            </tr>
        </thead>

        <tbody>
            <?php foreach ($medications as $medication): ?>

                <tr>
                    <td>
                        <?= htmlspecialchars((string) $medication['medicationId']) ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($medication['medicationName']) ?>
                    </td>

                    <td>
                        <?= htmlspecialchars((string) $medication['stockQuantity']) ?>
                    </td>
                </tr>

            <?php endforeach; ?>
        </tbody>

    </table>

<?php else: ?>

    <p>No medications below the specified threshold.</p>

<?php endif; ?>
    </main>
</body>

</html>
