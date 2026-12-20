
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/db_connect.php';

// Check whether the user is logged in.
if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Check whether the current user's role is allowed.
function require_roles(array $allowedRoles) {

    $userRole = $_SESSION['role'] ?? '';

    if (!in_array($userRole, $allowedRoles, true)) {
        http_response_code(403);

        echo '<!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Access Denied</title>
            <link rel="stylesheet" href="style.css">
        </head>
        <body style="display:flex;align-items:center;justify-content:center;min-height:100vh;background:#f6f8fc;padding:20px;">
            <div class="panel" style="max-width:450px;text-align:center;padding:40px;">
                <h1 style="color:#dc4545;">403 - Access Denied</h1>
                <p>You do not have permission to access this page.</p>
                <a href="index.php" class="btn btn-primary">Return to Dashboard</a>
            </div>
        </body>
        </html>';

        exit;
    }
}
