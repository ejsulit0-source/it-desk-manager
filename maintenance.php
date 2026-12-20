
<?php
require_once 'auth.php';
require_roles(['Admin', 'IT Staff']);

$message = '';
$messageType = 'success';

// DELETE MAINTENANCE RECORD
if (isset($_POST['delete_maintenance'])) {
    $id = (int)$_POST['maintenance_id'];

    $stmt = $conn->prepare(
        "DELETE FROM maintenance_history WHERE id = ?"
    );

    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        $message = "Maintenance record deleted successfully.";
    } else {
        $message = "Unable to delete maintenance record.";
        $messageType = 'error';
    }

    $stmt->close();
}

// ADD OR UPDATE MAINTENANCE RECORD
if (isset($_POST['save_maintenance'])) {
    $id = (int)($_POST['maintenance_id'] ?? 0);
    $assetId = (int)($_POST['asset_id'] ?? 0);
    $maintenanceType = trim($_POST['maintenance_type'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $maintenanceDate = $_POST['maintenance_date'] ?? '';
    $technician = trim($_POST['technician'] ?? '');

    if (
        $assetId <= 0 ||
        $maintenanceType === '' ||
        $description === '' ||
        $maintenanceDate === '' ||
        $technician === ''
    ) {
        $message = "Please complete all required fields.";
        $messageType = 'error';
    } else {
        // Verify that the selected asset exists
        $assetCheck = $conn->prepare(
            "SELECT id FROM assets WHERE id = ?"
        );

        $assetCheck->bind_param("i", $assetId);
        $assetCheck->execute();
        $assetExists = $assetCheck->get_result()->num_rows > 0;
        $assetCheck->close();

        if (!$assetExists) {
            $message = "The selected asset does not exist.";
            $messageType = 'error';
        } else {
            if ($id > 0) {
                $stmt = $conn->prepare("
                    UPDATE maintenance_history
                    SET asset_id = ?,
                        maintenance_type = ?,
                        description = ?,
                        maintenance_date = ?,
                        technician = ?
                    WHERE id = ?
                ");

                $stmt->bind_param(
                    "issssi",
                    $assetId,
                    $maintenanceType,
                    $description,
                    $maintenanceDate,
                    $technician,
                    $id
                );

                $successMessage = "Maintenance record updated successfully.";
            } else {
                $stmt = $conn->prepare("
                    INSERT INTO maintenance_history
                    (
                        asset_id,
                        maintenance_type,
                        description,
                        maintenance_date,
                        technician
                    )
                    VALUES (?, ?, ?, ?, ?)
                ");

                $stmt->bind_param(
                    "issss",
                    $assetId,
                    $maintenanceType,
                    $description,
                    $maintenanceDate,
                    $technician
                );

                $successMessage = "Maintenance record added successfully.";
            }

            if ($stmt->execute()) {
                $message = $successMessage;
            } else {
                $message = "Unable to save record: " . $stmt->error;
                $messageType = 'error';
            }

            $stmt->close();
        }
    }
}

// GET RECORD FOR EDITING
$editMaintenance = null;

if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];

    $stmt = $conn->prepare("
        SELECT * FROM maintenance_history
        WHERE id = ?
    ");

    $stmt->bind_param("i", $editId);
    $stmt->execute();

    $editMaintenance = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

// GET REGISTERED ASSETS
$assetOptions = $conn->query("
    SELECT id, asset_name, serial_number
    FROM assets
    ORDER BY asset_name ASC
");

// SEARCH MAINTENANCE RECORDS
$search = trim($_GET['search'] ?? '');

if ($search !== '') {
    $searchTerm = "%{$search}%";

    $stmt = $conn->prepare("
        SELECT
            m.id,
            m.asset_id,
            m.maintenance_type,
            m.description,
            m.maintenance_date,
            m.technician,
            a.asset_name,
            a.serial_number
        FROM maintenance_history m
        LEFT JOIN assets a ON m.asset_id = a.id
        WHERE
            a.asset_name LIKE ?
            OR a.serial_number LIKE ?
            OR m.maintenance_type LIKE ?
            OR m.technician LIKE ?
            OR m.description LIKE ?
        ORDER BY m.maintenance_date DESC
    ");

    $stmt->bind_param(
        "sssss",
        $searchTerm,
        $searchTerm,
        $searchTerm,
        $searchTerm,
        $searchTerm
    );

    $stmt->execute();
    $maintenanceRecords = $stmt->get_result();
} else {
    $maintenanceRecords = $conn->query("
        SELECT
            m.id,
            m.asset_id,
            m.maintenance_type,
            m.description,
            m.maintenance_date,
            m.technician,
            a.asset_name,
            a.serial_number
        FROM maintenance_history m
        LEFT JOIN assets a ON m.asset_id = a.id
        ORDER BY m.maintenance_date DESC
    ");
}

// STATISTICS
$totalMaintenance = (int)$conn->query(
    "SELECT COUNT(*) AS total FROM maintenance_history"
)->fetch_assoc()['total'];

$totalAssets = (int)$conn->query(
    "SELECT COUNT(DISTINCT asset_id) AS total FROM maintenance_history"
)->fetch_assoc()['total'];

$totalTechnicians = (int)$conn->query(
    "SELECT COUNT(DISTINCT technician) AS total
     FROM maintenance_history
     WHERE technician <> ''"
)->fetch_assoc()['total'];

$latestMaintenance = $conn->query("
    SELECT MAX(maintenance_date) AS latest
    FROM maintenance_history
")->fetch_assoc()['latest'] ?? null;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Maintenance History | IT Desk Manager</title>

    <link rel="stylesheet" href="style.css">
</head>

<body>

<div class="app">

    <?php include 'sidebar.php'; ?>

    <main class="main">

        <!-- HEADER -->
        <header class="topbar">

            <div>
                <h1 class="page-title">Maintenance History</h1>

                <p class="page-subtitle">
                    Track equipment servicing and maintenance activities.
                </p>
            </div>

            <div class="admin-profile">
                IT ADMINISTRATOR
            </div>

        </header>

        <?php if ($message !== ''): ?>
            <div class="alert <?= $messageType === 'success' ? 'alert-success' : 'alert-error' ?>">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <!-- STATISTICS -->
        <section class="stats-grid">

            <div class="stat-card">
                <div class="stat-label">Maintenance Records</div>
                <div class="stat-value">
                    <?= number_format($totalMaintenance) ?>
                </div>
                <div class="stat-note">Total recorded activities</div>
            </div>

            <div class="stat-card">
                <div class="stat-label">Assets Serviced</div>
                <div class="stat-value" style="color:var(--primary);">
                    <?= number_format($totalAssets) ?>
                </div>
                <div class="stat-note">Distinct assets with records</div>
            </div>

            <div class="stat-card">
                <div class="stat-label">Technicians</div>
                <div class="stat-value" style="color:var(--green);">
                    <?= number_format($totalTechnicians) ?>
                </div>
                <div class="stat-note">Recorded technician names</div>
            </div>

            <div class="stat-card">
                <div class="stat-label">Latest Maintenance</div>
                <div class="stat-value" style="font-size:20px;">
                    <?= $latestMaintenance
                        ? date('M d, Y', strtotime($latestMaintenance))
                        : '—' ?>
                </div>
                <div class="stat-note">Most recent maintenance date</div>
            </div>

        </section>

        <!-- ADD / EDIT MAINTENANCE -->
        <section class="panel">

            <div class="panel-header">

                <div>
                    <h2 class="panel-title">
                        <?= $editMaintenance
                            ? 'Edit Maintenance Record'
                            : 'Add Maintenance Record' ?>
                    </h2>

                    <p class="panel-subtitle">
                        Record equipment servicing information.
                    </p>
                </div>

            </div>

            <?php if (!$assetOptions || $assetOptions->num_rows === 0): ?>

                <div class="alert alert-error">
                    No registered assets are available. Please register an asset first.
                </div>

            <?php else: ?>

                <form method="POST" action="maintenance.php">

                    <input
                        type="hidden"
                        name="maintenance_id"
                        value="<?= htmlspecialchars($editMaintenance['id'] ?? '') ?>"
                    >

                    <div class="form-grid">

                        <div class="form-group">
                            <label>Select Asset *</label>

                            <select name="asset_id" required>

                                <option value="">Choose an asset</option>

                                <?php
                                $assetOptions->data_seek(0);

                                while ($asset = $assetOptions->fetch_assoc()):
                                ?>

                                    <option
                                        value="<?= (int)$asset['id'] ?>"
                                        <?= (int)($editMaintenance['asset_id'] ?? 0) === (int)$asset['id']
                                            ? 'selected'
                                            : '' ?>
                                    >
                                        <?= htmlspecialchars($asset['asset_name']) ?>
                                        — <?= htmlspecialchars($asset['serial_number']) ?>
                                    </option>

                                <?php endwhile; ?>

                            </select>
                        </div>

                        <div class="form-group">
                            <label>Maintenance Type *</label>

                            <select name="maintenance_type" required>

                                <?php
                                $types = [
                                    'Preventive Maintenance',
                                    'Corrective Maintenance',
                                    'Repair',
                                    'Inspection',
                                    'Cleaning',
                                    'Other'
                                ];

                                $selectedType = $editMaintenance['maintenance_type'] ?? '';

                                ?>

                                <option value="">Select maintenance type</option>

                                <?php foreach ($types as $type): ?>

                                    <option
                                        value="<?= htmlspecialchars($type) ?>"
                                        <?= $selectedType === $type ? 'selected' : '' ?>
                                    >
                                        <?= htmlspecialchars($type) ?>
                                    </option>

                                <?php endforeach; ?>

                            </select>
                        </div>

                        <div class="form-group">
                            <label>Maintenance Date *</label>

                            <input
                                type="date"
                                name="maintenance_date"
                                value="<?= htmlspecialchars($editMaintenance['maintenance_date'] ?? date('Y-m-d')) ?>"
                                required
                            >
                        </div>

                        <div class="form-group">
                            <label>Technician *</label>

                            <input
                                type="text"
                                name="technician"
                                placeholder="Enter technician name"
                                value="<?= htmlspecialchars($editMaintenance['technician'] ?? '') ?>"
                                required
                            >
                        </div>

                        <div class="form-group" style="grid-column:1/-1;">
                            <label>Description *</label>

                            <textarea
                                name="description"
                                placeholder="Describe the maintenance performed..."
                                required
                            ><?= htmlspecialchars($editMaintenance['description'] ?? '') ?></textarea>
                        </div>

                    </div>

                    <div class="form-actions">

                        <button
                            type="submit"
                            name="save_maintenance"
                            class="btn btn-primary"
                        >
                            <?= $editMaintenance
                                ? 'Update Record'
                                : '+ Add Maintenance Record' ?>
                        </button>

                        <?php if ($editMaintenance): ?>

                            <a href="maintenance.php" class="btn btn-secondary">
                                Cancel
                            </a>

                        <?php endif; ?>

                    </div>

                </form>

            <?php endif; ?>

        </section>

        <!-- MAINTENANCE RECORDS -->
        <section class="panel">

            <div class="panel-header">

                <div>
                    <h2 class="panel-title">Maintenance Records</h2>

                    <p class="panel-subtitle">
                        Complete history of equipment servicing.
                    </p>
                </div>

            </div>

            <form method="GET" action="maintenance.php" class="search-bar">

                <input
                    type="text"
                    name="search"
                    placeholder="Search asset, technician, or type..."
                    value="<?= htmlspecialchars($search) ?>"
                >

                <button type="submit" class="btn btn-primary">
                    Search
                </button>

                <?php if ($search !== ''): ?>

                    <a href="maintenance.php" class="btn btn-secondary">
                        Clear
                    </a>

                <?php endif; ?>

            </form>

            <div class="table-container">

                <table>

                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Asset</th>
                            <th>Serial Number</th>
                            <th>Maintenance Type</th>
                            <th>Description</th>
                            <th>Date</th>
                            <th>Technician</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if ($maintenanceRecords && $maintenanceRecords->num_rows > 0): ?>

                        <?php while ($record = $maintenanceRecords->fetch_assoc()): ?>

                            <tr>

                                <td>#<?= (int)$record['id'] ?></td>

                                <td>
                                    <strong>
                                        <?= htmlspecialchars($record['asset_name'] ?? 'Unknown Asset') ?>
                                    </strong>
                                </td>

                                <td>
                                    <?= htmlspecialchars($record['serial_number'] ?? '—') ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($record['maintenance_type'] ?? '') ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($record['description'] ?? '') ?>
                                </td>

                                <td>
                                    <?= !empty($record['maintenance_date'])
                                        ? date('M d, Y', strtotime($record['maintenance_date']))
                                        : '—' ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($record['technician'] ?? '') ?>
                                </td>

                                <td>

                                    <div class="actions">

                                        <a
                                            href="maintenance.php?edit=<?= (int)$record['id'] ?>"
                                            class="btn btn-edit"
                                        >
                                            Edit
                                        </a>

                                        <form
                                            method="POST"
                                            action="maintenance.php"
                                            onsubmit="return confirm('Delete this maintenance record?');"
                                        >

                                            <input
                                                type="hidden"
                                                name="maintenance_id"
                                                value="<?= (int)$record['id'] ?>"
                                            >

                                            <button
                                                type="submit"
                                                name="delete_maintenance"
                                                class="btn btn-delete"
                                            >
                                                Delete
                                            </button>

                                        </form>

                                    </div>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="8">

                                <div class="empty-state">
                                    <h3>No maintenance records found</h3>
                                    <p>Your maintenance activities will appear here.</p>
                                </div>

                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

    </main>

</div>

</body>
</html>
