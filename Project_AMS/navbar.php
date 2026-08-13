<nav class="navbar" role="navigation" aria-label="main navigation" style="position: fixed; top: 0; width: 100%; z-index: 40; background: rgb(191, 122, 225); box-shadow: 0 2px 10px rgba(0, 0, 0, 0.15);">
    <div class="navbar-brand">
        <a class="navbar-item" href="dashboard.php">
            <span class="has-text-weight-bold is-size-5 has-text-dark">Hostel Attendance</span>
        </a>
        <a role="button" class="navbar-burger" aria-label="menu" aria-expanded="false" data-target="navbarMenu">
            <span aria-hidden="true"></span>
            <span aria-hidden="true"></span>
            <span aria-hidden="true"></span>
        </a>
    </div>

    <div id="navbarMenu" class="navbar-menu">
        <div class="navbar-end">
            <a class="navbar-item has-text-dark" href="attendance.php">
                <span class="icon"><i class="fas fa-check-circle"></i></span> Mark Attendance
            </a>
            <div class="navbar-item has-dropdown is-hoverable">
                <a class="navbar-link has-text-dark">
                    <span class="icon"><i class="fas fa-user-circle"></i></span>
                    <?php echo isset($_SESSION['username']) ? $_SESSION['username'] : 'Admin'; ?>
                </a>
                <div class="navbar-dropdown is-right">
                    <a class="navbar-item" href="profile.php">Profile</a>
                    <a class="navbar-item" href="logout.php">Logout</a>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const $navbarBurgers = Array.prototype.slice.call(document.querySelectorAll('.navbar-burger'), 0);
            $navbarBurgers.forEach(el => {
                el.addEventListener('click', () => {
                    const target = el.dataset.target;
                    const $target = document.getElementById(target);
                    el.classList.toggle('is-active');
                    $target.classList.toggle('is-active');
                });
            });
        });
    </script>
</nav>