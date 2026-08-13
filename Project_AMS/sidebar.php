<!-- sidebar.php -->
<aside class="menu is-hidden-mobile" style="width: 260px; height: 100vh; position: fixed; top: 0; left: 0; background: linear-gradient(180deg, #ffffff, #f1f5f9); border-right: 1px solid #e5e7eb; padding-top: 70px; overflow-y: auto; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);">
    <div class="menu-label has-text-centered mb-5">
        <figure class="image is-64x64 mx-auto">
            <img src="img/g.jpg" alt="Hostel Logo" class="is-rounded" style="border: 2px solid #dbeafe;">
        </figure>
        <p class="has-text-grey-dark is-size-5 has-text-weight-semibold">Hostel Admin</p>
    </div>
    <ul class="menu-list">
        <li>
            <a href="dashboard.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'is-active' : ''; ?>">
                <span class="icon"><i class="fas fa-tachometer-alt"></i></span> Dashboard
            </a>
        </li>
        <li>
            <a href="students.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'students.php' ? 'is-active' : ''; ?>">
                <span class="icon"><i class="fas fa-user-graduate"></i></span> Students
            </a>
        </li>
        <li>
            <a href="attendance.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'attendance.php' ? 'is-active' : ''; ?>">
                <span class="icon"><i class="fas fa-clipboard-check"></i></span> Attendance
            </a>
        </li>
        <li>
            <a href="add_admin.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'add_admin.php' ? 'is-active' : ''; ?>">
                <span class="icon"><i class="fas fa-chart-bar"></i></span> Add Assistant Directors
            </a>
        </li>
        <li>
            <a href="show_query.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'show_query.php' ? 'is-active' : ''; ?>">
                <span class="icon"><i class="fas fa-question-circle"></i></span> Queries
            </a>
        </li>
        <li>
            <a href="settings.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'settings.php' ? 'is-active' : ''; ?>">
                <span class="icon"><i class="fas fa-cog"></i></span> Settings
            </a>
        </li>
        <li>
            <a href="logout.php" class="has-text-danger">
                <span class="icon"><i class="fas fa-sign-out-alt"></i></span> Logout
            </a>
        </li>
    </ul>
    <style>
        .menu-list a {
            padding: 0.85rem 1.25rem;
            color: #4b5563;
            border-radius: 6px;
            margin: 0 10px;
            transition: all 0.3s ease;
        }
        .menu-list a:hover, .menu-list a.is-active {
            background-color: #dbeafe;
            color: #1e40af;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }
        .menu-label {
            padding: 1rem 0;
        }
    </style>
</aside>