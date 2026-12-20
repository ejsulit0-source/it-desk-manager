
<?php
// Get current page
$currentPage = basename($_SERVER['PHP_SELF']);

// Get logged-in user information
$userRole = $_SESSION['role'] ?? 'Employee';
$fullName = $_SESSION['full_name'] ?? 'User';

// Navigation with role permissions
$navigation = [

    [
        'heading' => 'OVERVIEW',
        'items' => [
            [
                'file' => 'index.php',
                'label' => 'Dashboard',
                'icon' => '▦',
                'roles' => ['Admin', 'IT Staff', 'Employee']
            ]
        ]
    ],

    [
        'heading' => 'MANAGEMENT',
        'items' => [
            [
                'file' => 'tickets.php',
                'label' => 'Help Desk Tickets',
                'icon' => '▤',
                'roles' => ['Admin', 'IT Staff', 'Employee']
            ],

            [
                'file' => 'assets.php',
                'label' => 'Asset Management',
                'icon' => '▣',
                'roles' => ['Admin', 'IT Staff']
            ],

            [
                'file' => 'maintenance.php',
                'label' => 'Maintenance History',
                'icon' => '⚙',
                'roles' => ['Admin', 'IT Staff']
            ],

            [
                'file' => 'reports.php',
                'label' => 'Reports & Analytics',
                'icon' => '▥',
                'roles' => ['Admin', 'IT Staff']
            ]
        ]
    ],

    [
        'heading' => 'ADMINISTRATION',
        'items' => [
            [
                'file' => 'users.php',
                'label' => 'User Management',
                'icon' => '♙',
                'roles' => ['Admin']
            ]
        ]
    ]

];

?>

<style>

/* SIDEBAR MAIN */
.sidebar {
    width: 255px;
    min-width: 255px;
    height: 100vh;
    min-height: 100vh;
    position: sticky;
    top: 0;
    box-sizing: border-box;
    display: flex;
    flex-direction: column;
    padding: 25px 17px;
    background: #ffffff;
    border-right: 1px solid #e9edf5;
    overflow-y: auto;
    z-index: 100;
}

/* BRAND */
.brand {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 4px 8px 29px;
    color: #172033;
    font-size: 16px;
    font-weight: 800;
    letter-spacing: -0.5px;
}

.brand-logo {
    width: 40px;
    height: 40px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    border-radius: 12px;
    background: #3867f5;
    color: #ffffff;
    font-size: 16px;
    font-weight: 800;
}

.brand-text small {
    display: block;
    margin-top: 4px;
    color: #9aa5b6;
    font-size: 9px;
    font-weight: 600;
    letter-spacing: 1.3px;
}

/* SECTION HEADINGS */
.nav-heading {
    margin: 17px 10px 9px;
    color: #a0aabd;
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 1.2px;
}

/* NAVIGATION */
.sidebar nav {
    display: flex;
    flex-direction: column;
    gap: 5px;
}

.nav-link {
    display: flex;
    align-items: center;
    gap: 13px;
    padding: 12px 13px;
    border-radius: 9px;
    color: #64748b;
    font-size: 13px;
    font-weight: 600;
    text-decoration: none;
    transition: all .2s ease;
}

.nav-icon {
    width: 21px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 17px;
}

.nav-link:hover {
    background: #f3f6ff;
    color: #3867f5;
}

.nav-link.active {
    background: #edf2ff;
    color: #3867f5;
    font-weight: 700;
}

/* USER PROFILE */
.sidebar-user {
    display: flex;
    align-items: center;
    gap: 11px;
    margin-top: auto;
    padding: 17px 8px 4px;
    border-top: 1px solid #edf0f5;
}

.sidebar-avatar {
    width: 38px;
    height: 38px;
    flex-shrink: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #edf2ff;
    color: #3867f5;
    border-radius: 50%;
    font-size: 15px;
    font-weight: 800;
}

.sidebar-user-info {
    min-width: 0;
    flex: 1;
}

.sidebar-user-info strong {
    display: block;
    overflow: hidden;
    color: #273449;
    font-size: 12px;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.sidebar-user-info small {
    display: block;
    margin-top: 4px;
    color: #94a3b8;
    font-size: 11px;
}

/* LOGOUT */
.logout-link {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 12px;
    margin-top: 13px;
    border-radius: 9px;
    background: #fff1f1;
    color: #dc4545;
    font-size: 13px;
    font-weight: 700;
    text-decoration: none;
    transition: .2s ease;
}

.logout-link:hover {
    background: #ffe1e1;
}

/* RESPONSIVE */
@media (max-width: 900px) {
    .sidebar {
        width: 215px;
        min-width: 215px;
        padding: 20px 12px;
    }
}

@media (max-width: 650px) {
    .sidebar {
        width: 100%;
        min-width: 0;
        height: auto;
        min-height: auto;
        position: relative;
        padding: 15px;
    }

    .sidebar nav {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 5px;
    }

    .sidebar-user {
        margin-top: 15px;
    }
}

</style>

<aside class="sidebar">

    <!-- BRAND -->
    <div class="brand">

        <div class="brand-logo">
            IT
        </div>

        <div class="brand-text">
            IT DESK MANAGER
            <small>MANAGEMENT SYSTEM</small>
        </div>

    </div>

    <!-- ROLE-BASED NAVIGATION -->
    <?php foreach ($navigation as $section): ?>

        <?php
        $visibleItems = array_filter(
            $section['items'],
            function ($item) use ($userRole) {
                return in_array($userRole, $item['roles'], true);
            }
        );
        ?>

        <?php if (!empty($visibleItems)): ?>

            <div class="nav-heading">
                <?= htmlspecialchars($section['heading']) ?>
            </div>

            <nav>

                <?php foreach ($visibleItems as $item): ?>

                    <a
                        href="<?= htmlspecialchars($item['file']) ?>"
                        class="nav-link <?= $currentPage === $item['file'] ? 'active' : '' ?>"
                    >

                        <span class="nav-icon">
                            <?= htmlspecialchars($item['icon']) ?>
                        </span>

                        <span>
                            <?= htmlspecialchars($item['label']) ?>
                        </span>

                    </a>

                <?php endforeach; ?>

            </nav>

        <?php endif; ?>

    <?php endforeach; ?>

    <!-- LOGGED-IN USER -->
    <div class="sidebar-user">

        <div class="sidebar-avatar">
            <?= htmlspecialchars(strtoupper(substr($fullName, 0, 1))) ?>
        </div>

        <div class="sidebar-user-info">

            <strong>
                <?= htmlspecialchars($fullName) ?>
            </strong>

            <small>
                <?= htmlspecialchars($userRole) ?>
            </small>

        </div>

    </div>

    <!-- LOGOUT -->
    <a
        href="logout.php"
        class="logout-link"
        onclick="return confirm('Are you sure you want to log out?')"
    >

        <span class="nav-icon">⇥</span>

        <span>Logout</span>

    </a>

</aside>
