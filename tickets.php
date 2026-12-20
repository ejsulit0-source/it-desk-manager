
<?php
require_once 'auth.php';
require_roles(['Admin', 'IT Staff', 'Employee']);

$message = '';
$messageType = 'success';

// DELETE TICKET
if (isset($_POST['delete_ticket'])) {
    $id = (int)$_POST['ticket_id'];

    $stmt = $conn->prepare("DELETE FROM tickets WHERE id = ?");
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        $message = "Ticket deleted successfully.";
    } else {
        $message = "Unable to delete ticket.";
        $messageType = 'error';
    }

    $stmt->close();
}

// ADD OR UPDATE TICKET
if (isset($_POST['save_ticket'])) {
    $id = (int)($_POST['ticket_id'] ?? 0);
    $title = trim($_POST['ticket_title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $priority = $_POST['priority'] ?? 'Medium';
    $status = $_POST['status'] ?? 'Open';
    $reportedBy = trim($_POST['reported_by'] ?? '');

    if ($title === '' || $description === '' || $reportedBy === '') {
        $message = "Please complete all required fields.";
        $messageType = 'error';
    } else {
        if ($id > 0) {
            $stmt = $conn->prepare("
                UPDATE tickets
                SET ticket_title = ?, description = ?, priority = ?,
                    status = ?, reported_by = ?
                WHERE id = ?
            ");

            $stmt->bind_param(
                "sssssi",
                $title,
                $description,
                $priority,
                $status,
                $reportedBy,
                $id
            );

            $successMessage = "Ticket updated successfully.";
        } else {
            $stmt = $conn->prepare("
                INSERT INTO tickets
                (ticket_title, description, priority, status, reported_by, created_at)
                VALUES (?, ?, ?, ?, ?, NOW())
            ");

            $stmt->bind_param(
                "sssss",
                $title,
                $description,
                $priority,
                $status,
                $reportedBy
            );

            $successMessage = "New ticket added successfully.";
        }

        if ($stmt->execute()) {
            $message = $successMessage;
        } else {
            $message = "Unable to save ticket: " . $stmt->error;
            $messageType = 'error';
        }

        $stmt->close();
    }
}

// GET TICKET FOR EDITING
$editTicket = null;

if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];

    $stmt = $conn->prepare("SELECT * FROM tickets WHERE id = ?");
    $stmt->bind_param("i", $editId);
    $stmt->execute();

    $result = $stmt->get_result();
    $editTicket = $result->fetch_assoc();

    $stmt->close();
}

// SEARCH TICKETS
$search = trim($_GET['search'] ?? '');

if ($search !== '') {
    $searchTerm = "%{$search}%";

    $stmt = $conn->prepare("
        SELECT * FROM tickets
        WHERE ticket_title LIKE ?
        OR reported_by LIKE ?
        OR status LIKE ?
        OR priority LIKE ?
        ORDER BY created_at DESC
    ");

    $stmt->bind_param(
        "ssss",
        $searchTerm,
        $searchTerm,
        $searchTerm,
        $searchTerm
    );

    $stmt->execute();
    $tickets = $stmt->get_result();
} else {
    $tickets = $conn->query("
        SELECT * FROM tickets
        ORDER BY created_at DESC
    ");
}

// TICKET COUNTS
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

function getTicketBadge($status) {
    $status = strtolower(trim($status));

    if ($status === 'resolved' || $status === 'closed') {
        return 'badge-success';
    }

    if ($status === 'in progress') {
        return 'badge-warning';
    }

    return 'badge-danger';
}

function getPriorityBadge($priority) {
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

    <title>Help Desk Tickets | IT Desk Manager</title>

    <link rel="stylesheet" href="style.css">
</head>

<body>

<div class="app">

    <?php include 'sidebar.php'; ?>

    <main class="main">

        <header class="topbar">
            <div>
                <h1 class="page-title">Help Desk Tickets</h1>
                <p class="page-subtitle">
                    Manage, monitor, and resolve IT support requests.
                </p>
            </div>

            <div class="admin-profile">IT ADMINISTRATOR</div>
        </header>

        <?php if ($message !== ''): ?>
            <div class="alert <?= $messageType === 'success' ? 'alert-success' : 'alert-error' ?>">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <!-- TICKET STATISTICS -->
        <section class="stats-grid">

            <div class="stat-card">
                <div class="stat-label">Total Tickets</div>
                <div class="stat-value"><?= number_format($totalTickets) ?></div>
                <div class="stat-note">All recorded requests</div>
            </div>

            <div class="stat-card">
                <div class="stat-label">Open Tickets</div>
                <div class="stat-value" style="color:var(--red);">
                    <?= number_format($openTickets) ?>
                </div>
                <div class="stat-note">Waiting for action</div>
            </div>

            <div class="stat-card">
                <div class="stat-label">In Progress</div>
                <div class="stat-value" style="color:var(--orange);">
                    <?= number_format($progressTickets) ?>
                </div>
                <div class="stat-note">Currently being handled</div>
            </div>

            <div class="stat-card">
                <div class="stat-label">Resolved</div>
                <div class="stat-value" style="color:var(--green);">
                    <?= number_format($resolvedTickets) ?>
                </div>
                <div class="stat-note">Resolved requests</div>
            </div>

        </section>

        <!-- ADD / EDIT FORM -->
        <section class="panel">

            <div class="panel-header">
                <div>
                    <h2 class="panel-title">
                        <?= $editTicket ? 'Edit Ticket' : 'Create New Ticket' ?>
                    </h2>

                    <p class="panel-subtitle">
                        Enter the details of the IT support request.
                    </p>
                </div>
            </div>

            <form method="POST" action="tickets.php">

                <input
                    type="hidden"
                    name="ticket_id"
                    value="<?= htmlspecialchars($editTicket['id'] ?? '') ?>"
                >

                <div class="form-grid">

                    <div class="form-group">
                        <label>Ticket Title *</label>

                        <input
                            type="text"
                            name="ticket_title"
                            placeholder="Enter ticket title"
                            value="<?= htmlspecialchars($editTicket['ticket_title'] ?? '') ?>"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label>Reported By *</label>

                        <input
                            type="text"
                            name="reported_by"
                            placeholder="Enter reporter's name"
                            value="<?= htmlspecialchars($editTicket['reported_by'] ?? '') ?>"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label>Priority</label>

                        <select name="priority" required>
                            <?php
                            $priorities = ['Low', 'Medium', 'High', 'Urgent'];
                            $selectedPriority = $editTicket['priority'] ?? 'Medium';

                            foreach ($priorities as $priority):
                            ?>
                                <option
                                    value="<?= htmlspecialchars($priority) ?>"
                                    <?= $selectedPriority === $priority ? 'selected' : '' ?>
                                >
                                    <?= htmlspecialchars($priority) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Status</label>

                        <select name="status" required>
                            <?php
                            $statuses = ['Open', 'In Progress', 'Resolved', 'Closed'];
                            $selectedStatus = $editTicket['status'] ?? 'Open';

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

                    <div class="form-group" style="grid-column:1/-1;">
                        <label>Description *</label>

                        <textarea
                            name="description"
                            placeholder="Describe the IT problem or request..."
                            required
                        ><?= htmlspecialchars($editTicket['description'] ?? '') ?></textarea>
                    </div>

                </div>

                <div class="form-actions">

                    <button type="submit" name="save_ticket" class="btn btn-primary">
                        <?= $editTicket ? 'Update Ticket' : '+ Create Ticket' ?>
                    </button>

                    <?php if ($editTicket): ?>
                        <a href="tickets.php" class="btn btn-secondary">
                            Cancel
                        </a>
                    <?php endif; ?>

                </div>

            </form>

        </section>

        <!-- TICKET RECORDS -->
        <section class="panel">

            <div class="panel-header">
                <div>
                    <h2 class="panel-title">Ticket Records</h2>
                    <p class="panel-subtitle">
                        View and manage all help desk tickets.
                    </p>
                </div>
            </div>

            <form method="GET" action="tickets.php" class="search-bar">
                <input
                    type="text"
                    name="search"
                    placeholder="Search tickets..."
                    value="<?= htmlspecialchars($search) ?>"
                >

                <button type="submit" class="btn btn-primary">
                    Search
                </button>

                <?php if ($search !== ''): ?>
                    <a href="tickets.php" class="btn btn-secondary">
                        Clear
                    </a>
                <?php endif; ?>
            </form>

            <div class="table-container">

                <table>

                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Ticket Title</th>
                            <th>Reported By</th>
                            <th>Priority</th>
                            <th>Status</th>
                            <th>Date Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if ($tickets && $tickets->num_rows > 0): ?>

                        <?php while ($ticket = $tickets->fetch_assoc()): ?>

                            <tr>

                                <td>#<?= (int)$ticket['id'] ?></td>

                                <td>
                                    <strong>
                                        <?= htmlspecialchars($ticket['ticket_title'] ?? '') ?>
                                    </strong>
                                </td>

                                <td>
                                    <?= htmlspecialchars($ticket['reported_by'] ?? '') ?>
                                </td>

                                <td>
                                    <span class="badge <?= getPriorityBadge($ticket['priority'] ?? '') ?>">
                                        <?= htmlspecialchars($ticket['priority'] ?? '') ?>
                                    </span>
                                </td>

                                <td>
                                    <span class="badge <?= getTicketBadge($ticket['status'] ?? '') ?>">
                                        <?= htmlspecialchars($ticket['status'] ?? '') ?>
                                    </span>
                                </td>

                                <td>
                                    <?= !empty($ticket['created_at'])
                                        ? date('M d, Y', strtotime($ticket['created_at']))
                                        : '—' ?>
                                </td>

                                <td>
                                    <div class="actions">

                                        <a
                                            href="tickets.php?edit=<?= (int)$ticket['id'] ?>"
                                            class="btn btn-edit"
                                        >
                                            Edit
                                        </a>

                                        <form
                                            method="POST"
                                            action="tickets.php"
                                            onsubmit="return confirm('Are you sure you want to delete this ticket?');"
                                        >
                                            <input
                                                type="hidden"
                                                name="ticket_id"
                                                value="<?= (int)$ticket['id'] ?>"
                                            >

                                            <button
                                                type="submit"
                                                name="delete_ticket"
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
                            <td colspan="7">
                                <div class="empty-state">
                                    <h3>No tickets found</h3>
                                    <p>Add a ticket or try a different search.</p>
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
