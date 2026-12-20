
<?php
require_once 'auth.php';
require_roles(['Admin', 'IT Staff']);

$message = '';
$messageType = 'success';

// DELETE ASSET
if (isset($_POST['delete_asset'])) {
    $id = (int)$_POST['asset_id'];

    // Prevent deletion if maintenance records are connected
    $check = $conn->prepare(
        "SELECT COUNT(*) AS total FROM maintenance_history WHERE asset_id = ?"
    );
    $check->bind_param("i", $id);
    $check->execute();
    $maintenanceCount = (int)$check->get_result()->fetch_assoc()['total'];
    $check->close();

    if ($maintenanceCount > 0) {
        $message = "This asset has maintenance records and cannot be deleted.";
        $messageType = 'error';
    } else {
        $stmt = $conn->prepare("DELETE FROM assets WHERE id = ?");
        $stmt->bind_param("i", $id);

        if ($stmt->execute()) {
            $message = "Asset deleted successfully.";
        } else {
            $message = "Unable to delete asset: " . $stmt->error;
            $messageType = 'error';
        }

        $stmt->close();
    }
}

// ADD OR UPDATE ASSET
if (isset($_POST['save_asset'])) {
    $id = (int)($_POST['asset_id'] ?? 0);
    $assetName = trim($_POST['asset_name'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $serialNumber = trim($_POST['serial_number'] ?? '');
    $assignedTo = trim($_POST['assigned_to'] ?? '');
    $status = trim($_POST['status'] ?? 'Available');

    if ($assetName === '' || $category === '' || $serialNumber === '') {
        $message = "Please complete the required asset information.";
        $messageType = 'error';
    } else {
        // Check duplicate serial number
        $duplicate = $conn->prepare(
            "SELECT id FROM assets WHERE serial_number = ? AND id != ?"
        );
        $duplicate->bind_param("si", $serialNumber, $id);
        $duplicate->execute();
        $duplicateResult = $duplicate->get_result();

        if ($duplicateResult->num_rows > 0) {
            $message = "This serial number is already registered.";
            $messageType = 'error';
        } else {
            if ($id > 0) {
                $stmt = $conn->prepare("
                    UPDATE assets
                    SET asset_name = ?, category = ?, serial_number = ?,
                        assigned_to = ?, status = ?
                    WHERE id = ?
                ");

                $stmt->bind_param(
                    "sssssi",
                    $assetName,
                    $category,
                    $serialNumber,
                    $assignedTo,
                    $status,
                    $id
                );

                $successMessage = "Asset updated successfully.";
            } else {
                $stmt = $conn->prepare("
                    INSERT INTO assets
                    (asset_name, category, serial_number, assigned_to, status, created_at)
                    VALUES (?, ?, ?, ?, ?, NOW())
                ");

                $stmt->bind_param(
                    "sssss",
                    $assetName,
                    $category,
                    $serialNumber,
                    $assignedTo,
                    $status
                );

                $successMessage = "New asset registered successfully.";
            }

            if ($stmt->execute()) {
                $message = $successMessage;
            } else {
                $message = "Unable to save asset: " . $stmt->error;
                $messageType = 'error';
            }

            $stmt->close();
        }

        $duplicate->close();
    }
}

// GET ASSET FOR EDITING
$editAsset = null;

if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];

    $stmt = $conn->prepare("SELECT * FROM assets WHERE id = ?");
    $stmt->bind_param("i", $editId);
    $stmt->execute();

    $editAsset = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

// SEARCH ASSETS
$search = trim($_GET['search'] ?? '');

if ($search !== '') {
    $searchTerm = "%{$search}%";

    $stmt = $conn->prepare("
        SELECT * FROM assets
        WHERE asset_name LIKE ?
        OR category LIKE ?
        OR serial_number LIKE ?
        OR assigned_to LIKE ?
        OR status LIKE ?
        ORDER BY created_at DESC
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
    $assets = $stmt->get_result();
} else {
    $assets = $conn->query("
        SELECT * FROM assets
        ORDER BY created_at DESC
    ");
}

// ASSET STATISTICS
$totalAssets = (int)$conn->query(
    "SELECT COUNT(*) AS total FROM assets"
)->fetch_assoc()['total'];

$availableAssets = (int)$conn->query(
    "SELECT COUNT(*) AS total FROM assets WHERE status = 'Available'"
)->fetch_assoc()['total'];

$inUseAssets = (int)$conn->query(
    "SELECT COUNT(*) AS total FROM assets WHERE status = 'In Use'"
)->fetch_assoc()['total'];

$maintenanceAssets = (int)$conn->query(
    "SELECT COUNT(*) AS total FROM assets WHERE status = 'Under Maintenance'"
)->fetch_assoc()['total'];

function assetStatusBadge($status) {
    $status = strtolower(trim($status));

    if ($status === 'available') {
        return 'badge-success';
    }

    if ($status === 'in use') {
        return 'badge-warning';
    }

    return 'badge-danger';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Asset Management | IT Desk Manager</title>

    <link rel="stylesheet" href="style.css">
</head>

<body>

<div class="app">

    <?php include 'sidebar.php'; ?>

    <main class="main">

        <!-- HEADER -->
        <header class="topbar">
            <div>
                <h1 class="page-title">Asset Management</h1>
                <p class="page-subtitle">
                    Register, monitor, and manage your IT equipment.
                </p>
            </div>

            <div class="admin-profile">IT ADMINISTRATOR</div>
        </header>

        <?php if ($message !== ''): ?>
            <div class="alert <?= $messageType === 'success' ? 'alert-success' : 'alert-error' ?>">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <!-- ASSET STATISTICS -->
        <section class="stats-grid">

            <div class="stat-card">
                <div class="stat-label">Total Assets</div>
                <div class="stat-value">
                    <?= number_format($totalAssets) ?>
                </div>
                <div class="stat-note">All registered equipment</div>
            </div>

            <div class="stat-card">
                <div class="stat-label">Available</div>
                <div class="stat-value" style="color:var(--green);">
                    <?= number_format($availableAssets) ?>
                </div>
                <div class="stat-note">Ready for assignment</div>
            </div>

            <div class="stat-card">
                <div class="stat-label">In Use</div>
                <div class="stat-value" style="color:var(--primary);">
                    <?= number_format($inUseAssets) ?>
                </div>
                <div class="stat-note">Currently assigned equipment</div>
            </div>

            <div class="stat-card">
                <div class="stat-label">Under Maintenance</div>
                <div class="stat-value" style="color:var(--orange);">
                    <?= number_format($maintenanceAssets) ?>
                </div>
                <div class="stat-note">Equipment being serviced</div>
            </div>

        </section>

        <!-- ADD / EDIT ASSET -->
        <section class="panel">

            <div class="panel-header">
                <div>
                    <h2 class="panel-title">
                        <?= $editAsset ? 'Edit Asset' : 'Register New Asset' ?>
                    </h2>

                    <p class="panel-subtitle">
                        Enter the equipment information below.
                    </p>
                </div>
            </div>

            <form method="POST" action="assets.php">

                <input
                    type="hidden"
                    name="asset_id"
                    value="<?= htmlspecialchars($editAsset['id'] ?? '') ?>"
                >

                <div class="form-grid">

                    <div class="form-group">
                        <label>Asset Name *</label>

                        <input
                            type="text"
                            name="asset_name"
                            placeholder="Example: Desktop Computer"
                            value="<?= htmlspecialchars($editAsset['asset_name'] ?? '') ?>"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label>Category *</label>

                        <input
                            type="text"
                            name="category"
                            placeholder="Example: Computer Equipment"
                            value="<?= htmlspecialchars($editAsset['category'] ?? '') ?>"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label>Serial Number *</label>

                        <input
                            type="text"
                            name="serial_number"
                            placeholder="Enter serial number"
                            value="<?= htmlspecialchars($editAsset['serial_number'] ?? '') ?>"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label>Assigned To</label>

                        <input
                            type="text"
                            name="assigned_to"
                            placeholder="Enter assigned employee"
                            value="<?= htmlspecialchars($editAsset['assigned_to'] ?? '') ?>"
                        >
                    </div>

                    <div class="form-group">
                        <label>Asset Status</label>

                        <select name="status" required>
                            <?php
                            $statuses = [
                                'Available',
                                'In Use',
                                'Under Maintenance',
                                'Retired'
                            ];

                            $selectedStatus = $editAsset['status'] ?? 'Available';

                            foreach ($statuses as $status):
                            ?>
                                <option
                                    value="<?= htmlspecialchars($status) ?>"
                                    <?= $selectedStatus === $status ? 'selected' : '' ?>
                                >
                                    <?= htmlspecialchars($status) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                </div>

                <div class="form-actions">

                    <button type="submit" name="save_asset" class="btn btn-primary">
                        <?= $editAsset ? 'Update Asset' : '+ Register Asset' ?>
                    </button>

                    <?php if ($editAsset): ?>
                        <a href="assets.php" class="btn btn-secondary">
                            Cancel
                        </a>
                    <?php endif; ?>

                </div>

            </form>

        </section>

        <!-- ASSET RECORDS -->
        <section class="panel">

            <div class="panel-header">
                <div>
                    <h2 class="panel-title">Registered Equipment</h2>
                    <p class="panel-subtitle">
                        View and manage all recorded IT assets.
                    </p>
                </div>
            </div>

            <form method="GET" action="assets.php" class="search-bar">

                <input
                    type="text"
                    name="search"
                    placeholder="Search equipment..."
                    value="<?= htmlspecialchars($search) ?>"
                >

                <button type="submit" class="btn btn-primary">
                    Search
                </button>

                <?php if ($search !== ''): ?>
                    <a href="assets.php" class="btn btn-secondary">
                        Clear
                    </a>
                <?php endif; ?>

            </form>

            <div class="table-container">

                <table>

                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Asset Name</th>
                            <th>Category</th>
                            <th>Serial Number</th>
                            <th>Assigned To</th>
                            <th>Status</th>
                            <th>Date Registered</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if ($assets && $assets->num_rows > 0): ?>

                        <?php while ($asset = $assets->fetch_assoc()): ?>

                            <tr>

                                <td>#<?= (int)$asset['id'] ?></td>

                                <td>
                                    <strong>
                                        <?= htmlspecialchars($asset['asset_name'] ?? '') ?>
                                    </strong>
                                </td>

                                <td>
                                    <?= htmlspecialchars($asset['category'] ?? '') ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($asset['serial_number'] ?? '') ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($asset['assigned_to'] ?? '') ?: 'Unassigned' ?>
                                </td>

                                <td>
                                    <span class="badge <?= assetStatusBadge($asset['status'] ?? '') ?>">
                                        <?= htmlspecialchars($asset['status'] ?? '') ?>
                                    </span>
                                </td>

                                <td>
                                    <?= !empty($asset['created_at'])
                                        ? date('M d, Y', strtotime($asset['created_at']))
                                        : '—' ?>
                                </td>

                                <td>
                                    <div class="actions">

                                        <a
                                            href="assets.php?edit=<?= (int)$asset['id'] ?>"
                                            class="btn btn-edit"
                                        >
                                            Edit
                                        </a>

                                        <form
                                            method="POST"
                                            action="assets.php"
                                            onsubmit="return confirm('Are you sure you want to delete this asset?');"
                                        >

                                            <input
                                                type="hidden"
                                                name="asset_id"
                                                value="<?= (int)$asset['id'] ?>"
                                            >

                                            <button
                                                type="submit"
                                                name="delete_asset"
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
                                    <h3>No assets found</h3>
                                    <p>Register equipment or try another search.</p>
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
