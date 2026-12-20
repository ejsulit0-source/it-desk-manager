
<?php
require_once 'auth.php';
require_roles(['Admin', 'IT Staff']);

// TICKET STATISTICS
$totalTickets = (int)$conn->query(
    "SELECT COUNT(*) AS total FROM tickets"
)->fetch_assoc()['total'];

$openTickets = (int)$conn->query(
    "SELECT COUNT(*) AS total FROM tickets WHERE status = 'Open'"
)->fetch_assoc()['total'];

$progressTickets = (int)$conn->query(
    "SELECT COUNT(*) AS total FROM tickets WHERE status = 'In Progress'"
)->fetch_assoc()['total'];

$resolvedTickets = (int)$conn->query(
    "SELECT COUNT(*) AS total FROM tickets WHERE status = 'Resolved'"
)->fetch_assoc()['total'];

$closedTickets = (int)$conn->query(
    "SELECT COUNT(*) AS total FROM tickets WHERE status = 'Closed'"
)->fetch_assoc()['total'];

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

// MAINTENANCE STATISTICS
$totalMaintenance = (int)$conn->query(
    "SELECT COUNT(*) AS total FROM maintenance_history"
)->fetch_assoc()['total'];

// TICKET STATUS REPORT
$ticketStatusReport = $conn->query("
    SELECT status, COUNT(*) AS total
    FROM tickets
    GROUP BY status
    ORDER BY total DESC
");

// TICKET PRIORITY REPORT
$ticketPriorityReport = $conn->query("
    SELECT priority, COUNT(*) AS total
    FROM tickets
    GROUP BY priority
    ORDER BY total DESC
");

// ASSET STATUS REPORT
$assetStatusReport = $conn->query("
    SELECT status, COUNT(*) AS total
    FROM assets
    GROUP BY status
    ORDER BY total DESC
");

// RECENT MAINTENANCE REPORT
$recentMaintenance = $conn->query("
    SELECT
        m.maintenance_type,
        m.maintenance_date,
        m.technician,
        a.asset_name,
        a.serial_number
    FROM maintenance_history m
    LEFT JOIN assets a ON m.asset_id = a.id
    ORDER BY m.maintenance_date DESC
    LIMIT 10
");

// RECENT TICKETS REPORT
$recentTickets = $conn->query("
    SELECT id, ticket_title, reported_by, priority, status, created_at
    FROM tickets
    ORDER BY created_at DESC
    LIMIT 10
");

function reportBadge($status) {
    $status = strtolower(trim($status));

    if (
        $status === 'resolved' ||
        $status === 'closed' ||
        $status === 'available'
    ) {
        return 'badge-success';
    }

    if (
        $status === 'in progress' ||
        $status === 'medium' ||
        $status === 'in use'
    ) {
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

    <title>Reports | IT Desk Manager</title>

    <link rel="stylesheet" href="style.css">

    <style>
        .report-section {
            margin-bottom: 25px;
        }

        .report-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            padding: 15px 0;
            border-bottom: 1px solid var(--border);
        }

        .report-row:last-child {
            border-bottom: none;
        }

        .report-name {
            font-weight: 600;
            font-size: 13px;
        }

        .report-number {
            font-weight: 800;
            font-size: 14px;
        }

        .report-progress {
            height: 8px;
            width: 100%;
            background: #eef2f7;
            border-radius: 20px;
            overflow: hidden;
            margin-top: 8px;
        }

        .report-progress span {
            display: block;
            height: 100%;
            background: var(--primary);
            border-radius: 20px;
        }

        .report-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 20px;
        }

        @media (max-width: 850px) {
            .report-grid {
                grid-template-columns: 1fr;
            }
        }

        @media print {
            .sidebar,
            .topbar .admin-profile,
            .no-print {
                display: none !important;
            }

            .app {
                display: block;
            }

            .main {
                padding: 0;
            }

            body {
                background: white;
            }

            .panel,
            .stat-card {
                box-shadow: none;
                break-inside: avoid;
            }
        }
    </style>
</head>

<body>

<div class="app">

    <?php include 'sidebar.php'; ?>

    <main class="main">

        <!-- HEADER -->
        <header class="topbar">

            <div>
                <h1 class="page-title">Reports Dashboard</h1>

                <p class="page-subtitle">
                    Monitor IT support performance and equipment records.
                </p>
            </div>

            <div class="admin-profile">
                IT ADMINISTRATOR
            </div>

        </header>

        <!-- REPORT ACTIONS -->
        <div class="form-actions no-print" style="margin-bottom:22px;margin-top:0;">

            <button
                type="button"
                class="btn btn-primary"
                onclick="window.print()"
            >
                Print Report
            </button>

            <button
                type="button"
                class="btn btn-secondary"
                onclick="window.location.reload()"
            >
                Refresh Data
            </button>

        </div>

        <!-- OVERALL STATISTICS -->
        <section class="stats-grid">

            <div class="stat-card">
                <div class="stat-label">Total Tickets</div>
                <div class="stat-value">
                    <?= number_format($totalTickets) ?>
                </div>
                <div class="stat-note">All help desk requests</div>
            </div>

            <div class="stat-card">
                <div class="stat-label">Total Assets</div>
                <div class="stat-value" style="color:var(--primary);">
                    <?= number_format($totalAssets) ?>
                </div>
                <div class="stat-note">Registered IT equipment</div>
            </div>

            <div class="stat-card">
                <div class="stat-label">Maintenance Records</div>
                <div class="stat-value" style="color:var(--orange);">
                    <?= number_format($totalMaintenance) ?>
                </div>
                <div class="stat-note">Recorded service activities</div>
            </div>

            <div class="stat-card">
                <div class="stat-label">Resolved Tickets</div>
                <div class="stat-value" style="color:var(--green);">
                    <?= number_format($resolvedTickets) ?>
                </div>
                <div class="stat-note">Successfully resolved</div>
            </div>

        </section>

        <!-- TICKET SUMMARY -->
        <div class="report-grid">

            <section class="panel report-section">

                <div class="panel-header">
                    <div>
                        <h2 class="panel-title">Ticket Status Summary</h2>
                        <p class="panel-subtitle">
                            Distribution of help desk requests.
                        </p>
                    </div>
                </div>

                <?php
                $ticketStatuses = [
                    'Open' => $openTickets,
                    'In Progress' => $progressTickets,
                    'Resolved' => $resolvedTickets,
                    'Closed' => $closedTickets
                ];

                foreach ($ticketStatuses as $status => $count):
                    $percentage = $totalTickets > 0
                        ? ($count / $totalTickets) * 100
                        : 0;
                ?>

                    <div class="report-row">

                        <div style="flex:1;">

                            <div class="report-name">
                                <?= htmlspecialchars($status) ?>
                            </div>

                            <div class="report-progress">
                                <span style="width:<?= $percentage ?>%;"></span>
                            </div>

                        </div>

                        <div class="report-number">
                            <?= number_format($count) ?>
                        </div>

                    </div>

                <?php endforeach; ?>

            </section>

            <!-- ASSET SUMMARY -->
            <section class="panel report-section">

                <div class="panel-header">
                    <div>
                        <h2 class="panel-title">Asset Status Summary</h2>
                        <p class="panel-subtitle">
                            Distribution of registered equipment.
                        </p>
                    </div>
                </div>

                <?php
                $assetStatuses = [
                    'Available' => $availableAssets,
                    'In Use' => $inUseAssets,
                    'Under Maintenance' => $maintenanceAssets
                ];

                foreach ($assetStatuses as $status => $count):
                    $percentage = $totalAssets > 0
                        ? ($count / $totalAssets) * 100
                        : 0;
                ?>

                    <div class="report-row">

                        <div style="flex:1;">

                            <div class="report-name">
                                <?= htmlspecialchars($status) ?>
                            </div>

                            <div class="report-progress">
                                <span style="width:<?= $percentage ?>%;"></span>
                            </div>

                        </div>

                        <div class="report-number">
                            <?= number_format($count) ?>
                        </div>

                    </div>

                <?php endforeach; ?>

            </section>

        </div>

        <!-- PRIORITY SUMMARY -->
        <section class="panel report-section">

            <div class="panel-header">
                <div>
                    <h2 class="panel-title">Ticket Priority Report</h2>
                    <p class="panel-subtitle">
                        Number of requests grouped by priority.
                    </p>
                </div>
            </div>

            <div class="table-container">

                <table>

                    <thead>
                        <tr>
                            <th>Priority Level</th>
                            <th>Total Tickets</th>
                            <th>Percentage</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if ($ticketPriorityReport && $ticketPriorityReport->num_rows > 0): ?>

                        <?php while ($priority = $ticketPriorityReport->fetch_assoc()): ?>

                            <?php
                            $percentage = $totalTickets > 0
                                ? round(($priority['total'] / $totalTickets) * 100, 1)
                                : 0;
                            ?>

                            <tr>

                                <td>
                                    <span class="badge <?= reportBadge($priority['priority']) ?>">
                                        <?= htmlspecialchars($priority['priority']) ?>
                                    </span>
                                </td>

                                <td>
                                    <?= number_format((int)$priority['total']) ?>
                                </td>

                                <td>
                                    <?= $percentage ?>%
                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="3">No priority records available.</td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

        <!-- RECENT TICKETS -->
        <section class="panel report-section">

            <div class="panel-header">
                <div>
                    <h2 class="panel-title">Recent Ticket Report</h2>
                    <p class="panel-subtitle">
                        Latest ten recorded support requests.
                    </p>
                </div>
            </div>

            <div class="table-container">

                <table>

                    <thead>
                        <tr>
                            <th>Ticket ID</th>
                            <th>Title</th>
                            <th>Reported By</th>
                            <th>Priority</th>
                            <th>Status</th>
                            <th>Date Created</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if ($recentTickets && $recentTickets->num_rows > 0): ?>

                        <?php while ($ticket = $recentTickets->fetch_assoc()): ?>

                            <tr>

                                <td>#<?= (int)$ticket['id'] ?></td>

                                <td>
                                    <?= htmlspecialchars($ticket['ticket_title'] ?? '') ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($ticket['reported_by'] ?? '') ?>
                                </td>

                                <td>
                                    <span class="badge <?= reportBadge($ticket['priority'] ?? '') ?>">
                                        <?= htmlspecialchars($ticket['priority'] ?? '') ?>
                                    </span>
                                </td>

                                <td>
                                    <span class="badge <?= reportBadge($ticket['status'] ?? '') ?>">
                                        <?= htmlspecialchars($ticket['status'] ?? '') ?>
                                    </span>
                                </td>

                                <td>
                                    <?= !empty($ticket['created_at'])
                                        ? date('M d, Y', strtotime($ticket['created_at']))
                                        : '—' ?>
                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="6">No ticket records available.</td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

        <!-- MAINTENANCE REPORT -->
        <section class="panel report-section">

            <div class="panel-header">
                <div>
                    <h2 class="panel-title">Maintenance Activity Report</h2>
                    <p class="panel-subtitle">
                        Latest ten equipment maintenance records.
                    </p>
                </div>
            </div>

            <div class="table-container">

                <table>

                    <thead>
                        <tr>
                            <th>Asset Name</th>
                            <th>Serial Number</th>
                            <th>Maintenance Type</th>
                            <th>Technician</th>
                            <th>Date</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if ($recentMaintenance && $recentMaintenance->num_rows > 0): ?>

                        <?php while ($record = $recentMaintenance->fetch_assoc()): ?>

                            <tr>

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
                                    <?= htmlspecialchars($record['technician'] ?? '') ?>
                                </td>

                                <td>
                                    <?= !empty($record['maintenance_date'])
                                        ? date('M d, Y', strtotime($record['maintenance_date']))
                                        : '—' ?>
                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="5">No maintenance records available.</td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

        <p style="color:var(--muted);font-size:11px;text-align:center;margin:25px 0;">
            IT Desk Manager | Generated on <?= date('F d, Y h:i A') ?>
        </p>

    </main>

</div>

</body>
</html>
