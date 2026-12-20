
<?php
require_once 'auth.php';
require_roles(['Admin', 'IT Staff', 'Employee']);

// Get dashboard statistics
function getCount($conn, $table, $condition = '') {
    $sql = "SELECT COUNT(*) AS total FROM `$table`";

    if ($condition !== '') {
        $sql .= " WHERE $condition";
    }

    $result = $conn->query($sql);

    if ($result) {
        $row = $result->fetch_assoc();
        return (int)$row['total'];
    }

    return 0;
}

$totalTickets = getCount($conn, 'tickets');
$openTickets = getCount($conn, 'tickets', "status = 'Open'");
$inProgressTickets = getCount($conn, 'tickets', "status = 'In Progress'");
$resolvedTickets = getCount($conn, 'tickets', "status = 'Resolved'");

$totalAssets = getCount($conn, 'assets');
$totalUsers = getCount($conn, 'users');
$totalMaintenance = getCount($conn, 'maintenance_history');

// Get recent tickets
$recentTickets = $conn->query("
    SELECT id, ticket_title, priority, status, reported_by, created_at
    FROM tickets
    ORDER BY created_at DESC
    LIMIT 5
");

// Get asset status overview
$assetStatuses = $conn->query("
    SELECT status, COUNT(*) AS total
    FROM assets
    GROUP BY status
    ORDER BY total DESC
");

function ticketBadge($status) {
    $status = strtolower(trim($status));

    if ($status === 'resolved' || $status === 'closed') {
        return 'badge-success';
    }

    if ($status === 'in progress') {
        return 'badge-warning';
    }

    return 'badge-danger';
}

function priorityBadge($priority) {
    $priority = strtolower(trim($priority));

    if ($priority === 'high' || $priority === 'urgent') {
        return 'badge-danger';
    }

    if ($priority === 'medium') {
        return 'badge-warning';
    }

    return 'badge-success';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard | IT Desk Manager</title>

    <link rel="stylesheet" href="style.css">
</head>

<body>

<div class="app">

    <?php include 'sidebar.php'; ?>

    <main class="main">

        <!-- TOPBAR -->
        <header class="topbar">

            <div>
                <h1 class="page-title">Dashboard</h1>
                <p class="page-subtitle">
                    Welcome to your IT Desk Manager overview.
                </p>
            </div>

            <div class="admin-profile">
                IT ADMINISTRATOR
            </div>

        </header>

        <!-- STATISTICS -->
        <section class="stats-grid">

            <div class="stat-card">
                <div class="stat-label">Total Tickets</div>
                <div class="stat-value">
                    <?= number_format($totalTickets) ?>
                </div>
                <div class="stat-note">All recorded help desk tickets</div>
            </div>

            <div class="stat-card">
                <div class="stat-label">Open Tickets</div>
                <div class="stat-value" style="color:var(--red);">
                    <?= number_format($openTickets) ?>
                </div>
                <div class="stat-note">Tickets awaiting action</div>
            </div>

            <div class="stat-card">
                <div class="stat-label">Total Assets</div>
                <div class="stat-value" style="color:var(--primary);">
                    <?= number_format($totalAssets) ?>
                </div>
                <div class="stat-note">Registered IT equipment</div>
            </div>

            <div class="stat-card">
                <div class="stat-label">Registered Users</div>
                <div class="stat-value" style="color:var(--green);">
                    <?= number_format($totalUsers) ?>
                </div>
                <div class="stat-note">Users in the system</div>
            </div>

        </section>

        <!-- SECONDARY STATISTICS -->
        <section class="stats-grid">

            <div class="stat-card">
                <div class="stat-label">In Progress</div>
                <div class="stat-value" style="color:var(--orange);">
                    <?= number_format($inProgressTickets) ?>
                </div>
                <div class="stat-note">Tickets currently being handled</div>
            </div>

            <div class="stat-card">
                <div class="stat-label">Resolved Tickets</div>
                <div class="stat-value" style="color:var(--green);">
                    <?= number_format($resolvedTickets) ?>
                </div>
                <div class="stat-note">Successfully resolved tickets</div>
            </div>

            <div class="stat-card">
                <div class="stat-label">Maintenance Records</div>
                <div class="stat-value" style="color:var(--purple);">
                    <?= number_format($totalMaintenance) ?>
                </div>
                <div class="stat-note">Recorded maintenance activities</div>
            </div>

            <div class="stat-card">
                <div class="stat-label">Ticket Completion</div>
                <div class="stat-value">
                    <?= $totalTickets > 0
                        ? round(($resolvedTickets / $totalTickets) * 100) . '%'
                        : '0%' ?>
                </div>
                <div class="stat-note">Based on resolved tickets</div>
            </div>

        </section>

        <!-- RECENT TICKETS -->
        <section class="panel">

            <div class="panel-header">

                <div>
                    <h2 class="panel-title">Recent Help Desk Tickets</h2>
                    <p class="panel-subtitle">
                        Latest reported IT support concerns.
                    </p>
                </div>

                <a href="tickets.php" class="btn btn-primary">
                    View All Tickets
                </a>

            </div>

            <div class="table-container">

                <table>

                    <thead>
                        <tr>
                            <th>Ticket ID</th>
                            <th>Ticket Title</th>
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

                                <td>
                                    #<?= (int)$ticket['id'] ?>
                                </td>

                                <td>
                                    <strong>
                                        <?= htmlspecialchars($ticket['ticket_title'] ?? '') ?>
                                    </strong>
                                </td>

                                <td>
                                    <?= htmlspecialchars($ticket['reported_by'] ?? '') ?>
                                </td>

                                <td>
                                    <span class="badge <?= priorityBadge($ticket['priority'] ?? '') ?>">
                                        <?= htmlspecialchars($ticket['priority'] ?? '') ?>
                                    </span>
                                </td>

                                <td>
                                    <span class="badge <?= ticketBadge($ticket['status'] ?? '') ?>">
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
                            <td colspan="6">
                                <div class="empty-state">
                                    <h3>No tickets yet</h3>
                                    <p>New help desk tickets will appear here.</p>
                                </div>
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

        <!-- ASSET OVERVIEW -->
        <section class="panel">

            <div class="panel-header">

                <div>
                    <h2 class="panel-title">Asset Management Overview</h2>
                    <p class="panel-subtitle">
                        Summary of registered equipment by status.
                    </p>
                </div>

                <a href="assets.php" class="btn btn-secondary">
                    Manage Assets
                </a>

            </div>

            <div class="table-container">

                <table>

                    <thead>
                        <tr>
                            <th>Asset Status</th>
                            <th>Total Equipment</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if ($assetStatuses && $assetStatuses->num_rows > 0): ?>

                        <?php while ($asset = $assetStatuses->fetch_assoc()): ?>

                            <tr>
                                <td>
                                    <strong>
                                        <?= htmlspecialchars($asset['status'] ?? '') ?>
                                    </strong>
                                </td>

                                <td>
                                    <?= number_format((int)$asset['total']) ?>
                                </td>
                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="2">
                                <div class="empty-state">
                                    <h3>No assets recorded</h3>
                                    <p>Registered assets will appear here.</p>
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
