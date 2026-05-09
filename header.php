<?php
/**
 * Global Header - Navigation & Head Section
 * Included at the top of every page
 */
require_once __DIR__ . '/auth.php';

// Determine the current page for active nav highlighting
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Bus Station Management System — View stations, routes, schedules, book tickets, and manage your journey with ease.">
    <title><?php echo isset($pageTitle) ? $pageTitle . ' — TransitHub' : 'TransitHub — Bus Station Management'; ?></title>
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    
    <!-- Main Stylesheet -->
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <!-- ============ NAVIGATION ============ -->
    <nav class="navbar" id="mainNav">
        <div class="nav-container">
            <!-- Logo -->
            <?php $logoUrl = (isEmployee() && !canAccessMainDashboard()) ? getDashboardUrl() : 'index.php'; ?>
            <a href="<?php echo $logoUrl; ?>" class="nav-logo">
                <i class="fas fa-bus"></i>
                <span>Transit<strong>Hub</strong></span>
            </a>
            
            <!-- Mobile toggle -->
            <button class="nav-toggle" id="navToggle" aria-label="Toggle navigation">
                <span class="hamburger"></span>
            </button>
            
            <!-- Navigation links -->
            <ul class="nav-menu" id="navMenu">
                <?php
                    $homeUrl = 'index.php';
                    $dashPage = 'index';
                    if (isEmployee() && !canAccessMainDashboard()) {
                        $homeUrl = getDashboardUrl();
                        $dashPage = basename($homeUrl, '.php');
                    }
                ?>
                <li><a href="<?php echo $homeUrl; ?>" class="nav-link <?php echo $currentPage === $dashPage ? 'active' : ''; ?>">
                    <i class="fas fa-<?php echo (isEmployee() && !canAccessMainDashboard()) ? 'tachometer-alt' : 'home'; ?>"></i>
                    <?php echo (isEmployee() && !canAccessMainDashboard()) ? 'Dashboard' : 'Home'; ?>
                </a></li>
                <li class="nav-dropdown">
                    <a href="#" class="nav-link <?php echo in_array($currentPage, ['stations', 'routes', 'buses']) ? 'active' : ''; ?>">
                        <i class="fas fa-map-marked-alt"></i> Network <i class="fas fa-chevron-down dropdown-icon"></i>
                    </a>
                    <ul class="dropdown-menu">
                        <li><a href="stations.php"><i class="fas fa-building"></i> Stations</a></li>
                        <li><a href="routes.php"><i class="fas fa-route"></i> Routes</a></li>
                        <li><a href="buses.php"><i class="fas fa-bus-simple"></i> Buses</a></li>
                    </ul>
                </li>
                <li><a href="schedules.php" class="nav-link <?php echo $currentPage === 'schedules' ? 'active' : ''; ?>">
                    <i class="fas fa-calendar-alt"></i> Schedules
                </a></li>
                <li><a href="tickets.php" class="nav-link <?php echo $currentPage === 'tickets' ? 'active' : ''; ?>">
                    <i class="fas fa-ticket"></i> Tickets
                </a></li>
                
                <?php if (isEmployee()): ?>
                <?php
                    // Build the Manage dropdown based on role permissions
                    $manageItems = [];
                    if (canView('passengers'))   $manageItems[] = ['passengers.php',  'fa-users',       'Passengers'];
                    if (canView('maintenance'))  $manageItems[] = ['maintenance.php', 'fa-wrench',      'Maintenance'];
                    if (canView('payments'))     $manageItems[] = ['payments.php',    'fa-credit-card', 'Payments'];
                    // Manager always sees Employees
                    if (getEmployeeRole() === 'Manager') $manageItems[] = ['employees.php', 'fa-id-badge', 'Employees'];
                ?>
                <?php if (!empty($manageItems)): ?>
                <li class="nav-dropdown">
                    <a href="#" class="nav-link <?php echo in_array($currentPage, ['passengers', 'employees', 'maintenance', 'payments']) ? 'active' : ''; ?>">
                        <i class="fas fa-cogs"></i> Manage <i class="fas fa-chevron-down dropdown-icon"></i>
                    </a>
                    <ul class="dropdown-menu">
                        <?php foreach ($manageItems as $item): ?>
                        <li><a href="<?php echo $item[0]; ?>"><i class="fas <?php echo $item[1]; ?>"></i> <?php echo $item[2]; ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                </li>
                <?php endif; ?>
                <?php endif; ?>
                
                <li><a href="about.php" class="nav-link <?php echo $currentPage === 'about' ? 'active' : ''; ?>">
                    <i class="fas fa-info-circle"></i> About
                </a></li>
                <li><a href="contact.php" class="nav-link <?php echo $currentPage === 'contact' ? 'active' : ''; ?>">
                    <i class="fas fa-envelope"></i> Contact
                </a></li>

                <?php if (isLoggedIn()): ?>
                    <!-- Logged-in user menu -->
                    <li class="nav-dropdown nav-user-dropdown">
                        <a href="#" class="nav-link nav-user-trigger">
                            <span class="nav-avatar"><i class="fas fa-user"></i></span>
                            <span class="nav-user-label"><?php echo htmlspecialchars(getSessionName()); ?></span>
                            <i class="fas fa-chevron-down dropdown-icon"></i>
                        </a>
                        <ul class="dropdown-menu">
                            <?php if (isPassenger()): ?>
                            <li><a href="tickets.php"><i class="fas fa-ticket"></i> My Tickets</a></li>
                            <li class="dropdown-divider"></li>
                            <?php endif; ?>
                            <li><a href="logout.php" class="dropdown-logout"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
                        </ul>
                    </li>
                <?php else: ?>
                    <!-- Guest auth buttons -->
                    <li class="nav-auth-buttons">
                        <a href="login.php" class="btn nav-btn-login" id="navLoginBtn">
                            <i class="fas fa-sign-in-alt"></i> Login
                        </a>
                        <a href="register.php" class="btn nav-btn-register" id="navRegisterBtn">
                            <i class="fas fa-user-plus"></i> Register
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </nav>
    
    <!-- Flash message display -->
    <?php
    $flash = getFlashMessage();
    if ($flash): ?>
    <div class="flash-message flash-<?php echo $flash['type']; ?>" id="flashMessage">
        <i class="fas fa-<?php echo $flash['type'] === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
        <span><?php echo htmlspecialchars($flash['message']); ?></span>
        <button class="flash-close" onclick="this.parentElement.remove()"><i class="fas fa-times"></i></button>
    </div>
    <?php endif; ?>
    
    <!-- Main content wrapper -->
    <main class="main-content">
