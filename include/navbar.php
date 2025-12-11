<?php
// Make sure session exists (in case a page forgot to start it)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$current    = basename($_SERVER['PHP_SELF']);
$isLoggedIn = isset($_SESSION['uid']);
$username   = $_SESSION['username'] ?? '';
?>

<nav class="navbar navbar-expand-sm navbar-dark bg-dark fixed-top">
    <div class="container">
        <a href="index.php" class="navbar-brand mb-0 h1">MGMT</a>

        <button class="navbar-toggler" type="button"
                data-bs-toggle="collapse"
                data-bs-target="#navbarNav"
                aria-controls="navbarNav"
                aria-expanded="false"
                aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto">
                <!-- Home is always visible -->
                <li class="nav-item">
                    <a href="index.php"
                       class="nav-link <?= $current === 'index.php' ? 'active' : '' ?>">
                        Home
                    </a>
                </li>

                <?php if (!$isLoggedIn): ?>
                    <!-- GUEST LINKS -->
                    <li class="nav-item">
                        <a href="login.php"
                           class="nav-link <?= $current === 'login.php' ? 'active' : '' ?>">
                            Login
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="register.php"
                           class="nav-link <?= $current === 'register.php' ? 'active' : '' ?>">
                            Register
                        </a>
                    </li>
                <?php else: ?>
                    <!-- LOGGED-IN LINKS -->
                    <li class="nav-item">
                        <a href="dashboard.php"
                           class="nav-link <?= $current === 'dashboard.php' ? 'active' : '' ?>">
                            Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="logout.php"
                           class="nav-link">
                            Logout <?= $username ? '(' . htmlspecialchars($username) . ')' : '' ?>
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>
