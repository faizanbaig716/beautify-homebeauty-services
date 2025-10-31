<?php
// ✅ Start session safely — avoid "session already active" notice
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ✅ Always use absolute paths for includes
include_once __DIR__ . '/../config/database.php';
include_once __DIR__ . '/auth.php';

// ✅ Initialize Database and Auth
$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BEAUTIFY - Home Beauty Services</title>

    <!-- ✅ Bootstrap & FontAwesome -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">

    <!-- ✅ Custom CSS -->
    <!-- ⚠️ Adjust this path if your folder name differs (case-sensitive on Linux) -->
    <link href="/BEAUTIFY-HOMEBEAUTY-SERVICES/assets/css/style.css" rel="stylesheet">
</head>
<body>

<!-- =====================
     NAVBAR START
===================== -->
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center" href="/BEAUTIFY-HOMEBEAUTY-SERVICES/index.php">
            <!-- ✅ Logo Image (ensure correct path and filename) -->
            <img src="/BEAUTIFY-HOMEBEAUTY-SERVICES/assets/images/logo.png" 
                 alt="Beautify Logo" width="40" height="40" class="me-2 rounded-circle">
            <span><i class="fas fa-spa me-1"></i>BEAUTIFY</span>
        </a>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item"><a class="nav-link" href="/BEAUTIFY-HOMEBEAUTY-SERVICES/index.php">Home</a></li>
                <li class="nav-item"><a class="nav-link" href="/BEAUTIFY-HOMEBEAUTY-SERVICES/services.php">Services</a></li>
                <li class="nav-item"><a class="nav-link" href="/BEAUTIFY-HOMEBEAUTY-SERVICES/pages/about.php">About</a></li>
                <li class="nav-item"><a class="nav-link" href="/BEAUTIFY-HOMEBEAUTY-SERVICES/pages/contact.php">Contact</a></li>
                <li class="nav-item"><a class="nav-link" href="/BEAUTIFY-HOMEBEAUTY-SERVICES/pages/faq.php">FAQ</a></li>
            </ul>

            <ul class="navbar-nav">
                <?php if ($auth->isLoggedIn()): ?>
                    <?php if ($auth->isAdmin()): ?>
                        <!-- ✅ Admin Menu -->
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" id="adminDropdown" role="button" data-bs-toggle="dropdown">
                                <i class="fas fa-cog me-1"></i>Admin Panel
                            </a>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="/BEAUTIFY-HOMEBEAUTY-SERVICES/admin/dashboard.php">Dashboard</a></li>
                                <li><a class="dropdown-item" href="/BEAUTIFY-HOMEBEAUTY-SERVICES/admin/manage_services.php">Manage Services</a></li>
                                <li><a class="dropdown-item" href="/BEAUTIFY-HOMEBEAUTY-SERVICES/admin/view_appointments.php">Appointments</a></li>
                                <li><a class="dropdown-item" href="/BEAUTIFY-HOMEBEAUTY-SERVICES/admin/view_clients.php">Clients</a></li>
                                <li><a class="dropdown-item" href="/BEAUTIFY-HOMEBEAUTY-SERVICES/admin/reports.php">Reports</a></li>
                            </ul>
                        </li>
                    <?php else: ?>
                        <!-- ✅ User Menu -->
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown">
                                <i class="fas fa-user me-1"></i>
                                <?php echo htmlspecialchars($_SESSION['full_name'] ?? 'User'); ?>
                            </a>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="/BEAUTIFY-HOMEBEAUTY-SERVICES/client/dashboard.php">Dashboard</a></li>
                                <li><a class="dropdown-item" href="/BEAUTIFY-HOMEBEAUTY-SERVICES/client/my_appointments.php">My Appointments</a></li>
                                <li><a class="dropdown-item" href="/BEAUTIFY-HOMEBEAUTY-SERVICES/client/profile.php">Profile</a></li>
                            </ul>
                        </li>
                    <?php endif; ?>

                    <!-- ✅ Logout -->
                    <li class="nav-item">
                        <a class="nav-link" href="/BEAUTIFY-HOMEBEAUTY-SERVICES/logout.php">
                            <i class="fas fa-sign-out-alt me-1"></i>Logout
                        </a>
                    </li>

                <?php else: ?>
                    <!-- ✅ Guest Menu -->
                    <li class="nav-item">
                        <a class="nav-link" href="/BEAUTIFY-HOMEBEAUTY-SERVICES/login.php">
                            <i class="fas fa-sign-in-alt me-1"></i>Login
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="/BEAUTIFY-HOMEBEAUTY-SERVICES/register.php">
                            <i class="fas fa-user-plus me-1"></i>Register
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>
<!-- =====================
     NAVBAR END
===================== -->
