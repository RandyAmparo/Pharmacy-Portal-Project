<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
        <title>Medication Inventory | Pharmacy Portal 2.0</title>
        <link rel="stylesheet" href="/Pharmacy_Project/styles.css">
    </head>
<body>
    <header><h1>Medication Inventory</h1>
        <nav>
            <a href="index.php">Home</a> 
            | <a href="index.php?action=addPrescription">Add Prescription</a> 
            | <a href="index.php?action=viewPrescription">View Prescriptions</a> 
            | <a href="index.php?action=viewInventory">Inventory</a>
        </nav>
    </header>
    <main>

    <?php /* TODO: controller passes $inventory rows from medicationInventory(). */ ?>

    <!-- TODO: Display MedicationInventoryView rows in a table. Escape every displayed value. -->

    <?php if (!empty($inventory)): ?>

        <table border="1" cellpadding="6">
            <thead>
                <tr>
                    <?php foreach (array_keys($inventory[0]) as $column): ?>

                        <th><?= htmlspecialchars($column) ?></th>

                    <?php endforeach; ?>
                </tr>
            </thead>

            <tbody>
                <?php foreach ($inventory as $row): ?>

                    <tr>
                        <?php foreach ($row as $value): ?>

                            <td><?= htmlspecialchars((string) $value) ?></td>

                        <?php endforeach; ?>
                    </tr>

                <?php endforeach; ?>
            </tbody>
        </table>

    <?php else: ?>

        <p>No inventory records found.</p>

    <?php endif; ?>

</main>
</body>
</html>
