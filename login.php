
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'db_connect.php';

if (!empty($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$error = '';

$roles = ['Admin', 'Technician', 'IT Staff', 'Employee'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $selectedRole = $_POST['role'] ?? '';

    if ($username === '' || $password === '' || $selectedRole === '') {
        $error = 'Please complete all fields.';
    } elseif (!in_array($selectedRole, $roles, true)) {
        $error = 'Invalid role selected.';
    } else {

        $stmt = $conn->prepare(
            "SELECT id, full_name, username, password, role
             FROM users WHERE username = ? LIMIT 1"
        );

        $stmt->bind_param("s", $username);
        $stmt->execute();

        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$user) {
            $error = 'Account not found.';
        } else {

            $validPassword = password_verify($password, $user['password']);

            // Support old plain-text passwords
            if (!$validPassword &&
                hash_equals((string)$user['password'], $password)) {

                $validPassword = true;
                $newHash = password_hash($password, PASSWORD_DEFAULT);

                $update = $conn->prepare(
                    "UPDATE users SET password = ? WHERE id = ?"
                );
                $update->bind_param("si", $newHash, $user['id']);
                $update->execute();
                $update->close();
            }

            if (!$validPassword) {
                $error = 'Incorrect password.';
            } elseif ($user['role'] !== $selectedRole) {
                $error = 'Your selected role does not match your account.';
            } else {

                session_regenerate_id(true);

                $_SESSION['user_id'] = $user['id'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'];

                header('Location: index.php');
                exit;
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login | IT Desk Manager</title>

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Inter', sans-serif;
    min-height: 100vh;
    background: #f5f6f8;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 25px;
    color: #171b25;
}

.login-container {
    width: 100%;
    max-width: 1050px;
    min-height: 620px;
    background: white;
    border-radius: 22px;
    display: grid;
    grid-template-columns: 1fr 1fr;
    overflow: hidden;
    box-shadow: 0 20px 70px rgba(20, 30, 50, .08);
}

/* LEFT SIDE */

.left-panel {
    padding: 55px;
    background: #fafbfc;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    border-right: 1px solid #edf0f4;
}

.brand {
    display: flex;
    align-items: center;
    gap: 13px;
}

.brand-logo {
    width: 45px;
    height: 45px;
    border-radius: 13px;
    background: #2864eb;
    color: white;
    display: grid;
    place-items: center;
    font-size: 23px;
    font-weight: 800;
}

.brand h3 {
    font-size: 15px;
    font-weight: 800;
    letter-spacing: -.5px;
}

.brand p {
    font-size: 10px;
    color: #929aaa;
    margin-top: 4px;
    letter-spacing: 1.5px;
}

.left-content {
    max-width: 390px;
}

.left-content .tag {
    color: #2864eb;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 2px;
    margin-bottom: 20px;
}

.left-content h1 {
    font-size: 42px;
    line-height: 1.2;
    letter-spacing: -2px;
    margin-bottom: 20px;
}

.left-content h1 span {
    color: #2864eb;
}

.left-content > p {
    font-size: 14px;
    line-height: 1.9;
    color: #7d8797;
}

.system-card {
    margin-top: 35px;
    padding: 20px;
    background: white;
    border: 1px solid #edf0f4;
    border-radius: 15px;
    box-shadow: 0 8px 25px rgba(20, 30, 50, .03);
}

.system-card small {
    display: block;
    font-size: 10px;
    font-weight: 700;
    color: #929aaa;
    letter-spacing: 1px;
    margin-bottom: 12px;
}

.system-status {
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 12px;
    font-weight: 600;
}

.status-dot {
    width: 9px;
    height: 9px;
    background: #20b77a;
    border-radius: 50%;
}

.left-footer {
    font-size: 11px;
    color: #a0a8b5;
}

/* RIGHT SIDE */

.right-panel {
    padding: 65px;
    display: flex;
    flex-direction: column;
    justify-content: center;
}

.form-header {
    margin-bottom: 35px;
}

.form-header small {
    color: #2864eb;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 2px;
}

.form-header h2 {
    font-size: 32px;
    letter-spacing: -1.5px;
    margin: 13px 0 10px;
}

.form-header p {
    color: #929aaa;
    font-size: 13px;
    line-height: 1.7;
}

.form-group {
    margin-bottom: 21px;
}

.form-group label {
    display: block;
    font-size: 12px;
    font-weight: 700;
    margin-bottom: 10px;
}

.form-group input,
.form-group select {
    width: 100%;
    height: 52px;
    border: 1px solid #e5e8ee;
    border-radius: 10px;
    padding: 0 15px;
    background: #fafbfc;
    font-family: inherit;
    font-size: 13px;
    outline: none;
    transition: .2s;
    color: #222b3a;
}

.form-group input:focus,
.form-group select:focus {
    border-color: #2864eb;
    background: white;
    box-shadow: 0 0 0 4px rgba(40,100,235,.08);
}

.password-box {
    position: relative;
}

.password-box input {
    padding-right: 65px;
}

.toggle-password {
    position: absolute;
    right: 13px;
    top: 50%;
    transform: translateY(-50%);
    border: 0;
    background: transparent;
    color: #2864eb;
    font-size: 11px;
    font-weight: 700;
    cursor: pointer;
}

.login-button {
    width: 100%;
    height: 53px;
    border: none;
    border-radius: 10px;
    background: #2864eb;
    color: white;
    font-family: inherit;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
    transition: .2s;
    margin-top: 8px;
    box-shadow: 0 8px 18px rgba(40,100,235,.18);
}

.login-button:hover {
    background: #174fcf;
    transform: translateY(-1px);
}

.error {
    padding: 13px;
    background: #fff1f1;
    border: 1px solid #ffdada;
    color: #c83d48;
    border-radius: 9px;
    font-size: 12px;
    margin-bottom: 20px;
}

.secure-note {
    display: flex;
    justify-content: center;
    gap: 7px;
    color: #a0a8b5;
    font-size: 10px;
    margin-top: 25px;
}

@media(max-width: 800px) {
    .login-container {
        grid-template-columns: 1fr;
        max-width: 480px;
    }

    .left-panel {
        padding: 30px;
        min-height: 270px;
    }

    .left-content {
        margin-top: 35px;
    }

    .left-content h1 {
        font-size: 30px;
    }

    .system-card,
    .left-footer {
        display: none;
    }

    .right-panel {
        padding: 35px 30px 45px;
    }
}

@media(max-width: 380px) {
    .right-panel {
        padding: 28px 20px;
    }

    .form-header h2 {
        font-size: 27px;
    }
}
</style>
</head>

<body>

<div class="login-container">

    <section class="left-panel">

        <div class="brand">
            <div class="brand-logo">IT</div>
            <div>
                <h3>IT Desk Manager</h3>
                <p>MANAGEMENT SYSTEM</p>
            </div>
        </div>

        <div class="left-content">
            <div class="tag">SMARTER IT MANAGEMENT</div>

            <h1>Everything under <span>control.</span></h1>

            <p>
                A centralized workspace for managing support tickets,
                IT assets, maintenance activities, and user accounts.
                Stay organized and keep your operations moving.
            </p>

            <div class="system-card">
                <small>PLATFORM ACCESS</small>
                <div class="system-status">
                    <span class="status-dot"></span>
                    Secure account authentication
                </div>
            </div>
        </div>

        <div class="left-footer">
            © <?php echo date('Y'); ?> IT Desk Manager. All rights reserved.
        </div>

    </section>

    <section class="right-panel">

        <div class="form-header">
            <small>WELCOME BACK</small>
            <h2>Sign in</h2>
            <p>Enter your account details to access your workspace.</p>
        </div>

        <?php if ($error): ?>
            <div class="error">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <div class="form-group">
                <label>Username / Email</label>
                <input
                    type="text"
                    name="username"
                    placeholder="Enter your username"
                    value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label>Password</label>
                <div class="password-box">
                    <input
                        type="password"
                        name="password"
                        id="password"
                        placeholder="Enter your password"
                        required
                    >
                    <button
                        type="button"
                        class="toggle-password"
                        onclick="togglePassword()"
                    >SHOW</button>
                </div>
            </div>

            <div class="form-group">
                <label>Login as</label>
                <select name="role" required>
                    <option value="">Select your role</option>
                    <?php foreach ($roles as $role): ?>
                        <option
                            value="<?php echo htmlspecialchars($role); ?>"
                            <?php echo (($_POST['role'] ?? '') === $role) ? 'selected' : ''; ?>
                        >
                            <?php echo htmlspecialchars($role); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <button type="submit" class="login-button">
                Sign In to Dashboard →
            </button>

        </form>

        <div class="secure-note">
            <span>🔒</span>
            Your account is protected by secure authentication.
        </div>

    </section>

</div>

<script>
function togglePassword() {
    const password = document.getElementById('password');
    const button = document.querySelector('.toggle-password');

    if (password.type === 'password') {
        password.type = 'text';
        button.textContent = 'HIDE';
    } else {
        password.type = 'password';
        button.textContent = 'SHOW';
    }
}
</script>

</body>
</html>
