
<?php
require_once 'auth.php';
require_roles(['Admin']);

$message = '';
$messageType = 'success';
$editUser = null;

// DELETE USER
if (isset($_GET['delete'])) {
    $id = (int) $_GET['delete'];

    $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        $message = "User deleted successfully.";
    } else {
        $message = "Unable to delete user.";
        $messageType = 'error';
    }

    $stmt->close();
}

// ADD OR UPDATE USER
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) ($_POST['id'] ?? 0);
    $fullName = trim($_POST['full_name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = trim($_POST['role'] ?? '');

    if ($fullName === '' || $username === '' || $role === '') {
        $message = "Please complete all required fields.";
        $messageType = 'error';
    } else {
        // CHECK DUPLICATE USERNAME
        $check = $conn->prepare(
            "SELECT id FROM users WHERE username = ? AND id != ? LIMIT 1"
        );
        $check->bind_param("si", $username, $id);
        $check->execute();
        $duplicate = $check->get_result()->num_rows > 0;
        $check->close();

        if ($duplicate) {
            $message = "This username or email is already registered.";
            $messageType = 'error';
        } else {
            if ($id > 0) {
                // UPDATE USER
                if ($password !== '') {
                    $message = "User details updated, but password changes are disabled here to protect your existing login setup.";
                    $messageType = 'success';

                    $stmt = $conn->prepare(
                        "UPDATE users SET full_name = ?, username = ?, role = ? WHERE id = ?"
                    );
                    $stmt->bind_param("sssi", $fullName, $username, $role, $id);
                } else {
                    $stmt = $conn->prepare(
                        "UPDATE users SET full_name = ?, username = ?, role = ? WHERE id = ?"
                    );
                    $stmt->bind_param("sssi", $fullName, $username, $role, $id);
                }

                if ($stmt->execute()) {
                    $message = "User information updated successfully.";
                } else {
                    $message = "Error updating user.";
                    $messageType = 'error';
                }
                $stmt->close();

            } else {
                // ADD USER
                if ($password === '') {
                    $message = "Please enter a password for the new user.";
                    $messageType = 'error';
                } else {
                    // Uses password_hash. Make sure your login code uses
                    // password_verify() to check passwords.
                    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

                    $stmt = $conn->prepare(
                        "INSERT INTO users (full_name, username, password, role)
                         VALUES (?, ?, ?, ?)"
                    );
                    $stmt->bind_param(
                        "ssss",
                        $fullName,
                        $username,
                        $hashedPassword,
                        $role
                    );

                    if ($stmt->execute()) {
                        $message = "New user added successfully.";
                    } else {
                        $message = "Error adding user.";
                        $messageType = 'error';
                    }
                    $stmt->close();
                }
            }
        }
    }
}

// LOAD USER FOR EDITING
if (isset($_GET['edit'])) {
    $id = (int) $_GET['edit'];

    $stmt = $conn->prepare(
        "SELECT id, full_name, username, role FROM users WHERE id = ?"
    );
    $stmt->bind_param("i", $id);
    $stmt->execute();

    $editUser = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

// SEARCH USERS
$search = trim($_GET['search'] ?? '');

if ($search !== '') {
    $stmt = $conn->prepare(
        "SELECT id, full_name, username, role, created_at
         FROM users
         WHERE full_name LIKE ? OR username LIKE ? OR role LIKE ?
         ORDER BY id DESC"
    );

    $term = "%{$search}%";
    $stmt->bind_param("sss", $term, $term, $term);
    $stmt->execute();
    $users = $stmt->get_result();
} else {
    $users = $conn->query(
        "SELECT id, full_name, username, role, created_at
         FROM users ORDER BY id DESC"
    );
}

$totalUsers = $conn->query("SELECT COUNT(*) AS total FROM users")
                   ->fetch_assoc()['total'];

$totalAdmins = $conn->query(
    "SELECT COUNT(*) AS total FROM users WHERE role = 'Admin'"
)->fetch_assoc()['total'];

$totalITStaff = $conn->query(
    "SELECT COUNT(*) AS total FROM users WHERE role = 'IT Staff'"
)->fetch_assoc()['total'];

function h($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management | IT Desk Manager</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

<div class="app">

    <?php include 'sidebar.php'; ?>

    <main class="main">

        <header class="topbar">
            <div>
                <strong>IT Desk Manager</strong>
                <span style="color:#94a3b8;margin-left:8px;">/ User Management</span>
            </div>

            <div class="admin-profile">
                <div style="background:#e9efff;color:#3156c8;padding:9px;border-radius:50%;">
                    ♙
                </div>
                <div>
                    <strong>Administrator</strong>
                    <small style="display:block;color:#94a3b8;">System Management</small>
                </div>
            </div>
        </header>

        <section style="margin-bottom:25px;">
            <h1 class="page-title">User Management</h1>
            <p class="page-subtitle">
                Manage system accounts, user information, and access roles.
            </p>
        </section>

        <?php if ($message): ?>
            <div class="alert <?= $messageType === 'error' ? 'alert-error' : 'alert-success' ?>">
                <?= h($message) ?>
            </div>
        <?php endif; ?>

        <!-- STATISTICS -->
        <div class="stats-grid">

            <div class="stat-card">
                <div class="stat-label">Total Users</div>
                <div class="stat-value"><?= number_format((int)$totalUsers) ?></div>
                <div class="stat-note">Registered accounts</div>
            </div>

            <div class="stat-card">
                <div class="stat-label">Administrators</div>
                <div class="stat-value"><?= number_format((int)$totalAdmins) ?></div>
                <div class="stat-note">Admin accounts</div>
            </div>

            <div class="stat-card">
                <div class="stat-label">IT Staff</div>
                <div class="stat-value"><?= number_format((int)$totalITStaff) ?></div>
                <div class="stat-note">Technical personnel</div>
            </div>

        </div>

        <!-- ADD / EDIT USER -->
        <section class="panel" style="margin-bottom:25px;">

            <div class="panel-header">
                <div>
                    <h2 class="panel-title">
                        <?= $editUser ? 'Edit User Account' : 'Add New User' ?>
                    </h2>
                    <p class="panel-subtitle">
                        <?= $editUser
                            ? 'Update the selected user information.'
                            : 'Create a new account for the system.' ?>
                    </p>
                </div>

                <?php if ($editUser): ?>
                    <a href="users.php" class="btn btn-secondary">Cancel Edit</a>
                <?php endif; ?>
            </div>

            <form method="POST" action="users.php">

                <input type="hidden" name="id"
                       value="<?= h($editUser['id'] ?? 0) ?>">

                <div class="form-grid">

                    <div class="form-group">
                        <label>Full Name *</label>
                        <input
                            type="text"
                            name="full_name"
                            placeholder="Enter full name"
                            value="<?= h($editUser['full_name'] ?? '') ?>"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label>Username / Email *</label>
                        <input
                            type="text"
                            name="username"
                            placeholder="Enter username or email"
                            value="<?= h($editUser['username'] ?? '') ?>"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label>
                            Password <?= $editUser ? '(unchanged)' : '*' ?>
                        </label>
                        <input
                            type="password"
                            name="password"
                            placeholder="<?= $editUser
                                ? 'Password cannot be changed here'
                                : 'Enter password for new account' ?>"
                            <?= $editUser ? 'disabled' : 'required' ?>
                        >
                    </div>

                    <div class="form-group">
                        <label>User Role *</label>
                        <select name="role" required>
                            <?php
                            $roles = ['Admin', 'IT Staff', 'Employee'];
                            $currentRole = $editUser['role'] ?? '';

                            if ($currentRole && !in_array($currentRole, $roles, true)) {
                                $roles[] = $currentRole;
                            }
                            ?>
                            <option value="">Select user role</option>
                            <?php foreach ($roles as $roleOption): ?>
                                <option value="<?= h($roleOption) ?>"
                                    <?= $currentRole === $roleOption ? 'selected' : '' ?>>
                                    <?= h($roleOption) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        <?= $editUser ? 'Save Changes' : '+ Add User' ?>
                    </button>
                </div>

            </form>
        </section>

        <!-- USER TABLE -->
        <section class="panel">

            <div class="panel-header">
                <div>
                    <h2 class="panel-title">Registered Users</h2>
                    <p class="panel-subtitle">
                        View and manage all registered system accounts.
                    </p>
                </div>
            </div>

            <form method="GET" action="users.php" class="search-bar"
                  style="margin-bottom:20px;">
                <input
                    type="text"
                    name="search"
                    placeholder="Search name, username, or role..."
                    value="<?= h($search) ?>"
                >
                <button type="submit" class="btn btn-primary">Search</button>
                <a href="users.php" class="btn btn-secondary">Reset</a>
            </form>

            <div class="table-container">

                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>USER INFORMATION</th>
                            <th>USERNAME</th>
                            <th>ROLE</th>
                            <th>DATE CREATED</th>
                            <th>ACTIONS</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if ($users && $users->num_rows > 0): ?>

                        <?php while ($user = $users->fetch_assoc()): ?>

                            <tr>
                                <td>#<?= h($user['id']) ?></td>

                                <td>
                                    <strong><?= h($user['full_name']) ?></strong>
                                </td>

                                <td><?= h($user['username']) ?></td>

                                <td>
                                    <span class="badge badge-success">
                                        <?= h($user['role']) ?>
                                    </span>
                                </td>

                                <td>
                                    <?= h($user['created_at']) ?>
                                </td>

                                <td>
                                    <div class="actions">
                                        <a
                                            href="users.php?edit=<?= (int)$user['id'] ?>"
                                            class="btn btn-edit"
                                        >
                                            Edit
                                        </a>

                                        <a
                                            href="users.php?delete=<?= (int)$user['id'] ?>"
                                            class="btn btn-delete"
                                            onclick="return confirm('Are you sure you want to delete this user?')"
                                        >
                                            Delete
                                        </a>
                                    </div>
                                </td>
                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="6">
                                <div class="empty-state">
                                    <h3>No users found</h3>
                                    <p>Try another search or add a new user.</p>
                                </div>
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>
                </table>

            </div>
        </section>

        <footer style="padding:25px 0;text-align:center;color:#94a3b8;font-size:12px;">
            IT Desk Manager © <?= date('Y') ?> | User Management
        </footer>

    </main>
</div>

</body>
</html>
