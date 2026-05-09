<?php
/**
 * Homepage — TransitHub Bus Station Management
 */
$pageTitle = 'Home';
require_once 'config/database.php';
require_once 'includes/auth.php';

// Non-Manager employees → redirect to their role-specific dashboard
if (isEmployee() && !canAccessMainDashboard()) {
    header("Location: " . getDashboardUrl());
    exit;
}

require_once 'includes/header.php';

// Fetch stats from database
$conn = getConnection();
$stationCount = $conn->query("SELECT COUNT(*) as c FROM Station")->fetch_assoc()['c'] ?? 0;
$routeCount   = $conn->query("SELECT COUNT(*) as c FROM Route")->fetch_assoc()['c'] ?? 0;
$busCount     = $conn->query("SELECT COUNT(*) as c FROM Bus")->fetch_assoc()['c'] ?? 0;
$tripCount    = $conn->query("SELECT COUNT(*) as c FROM Trip")->fetch_assoc()['c'] ?? 0;
closeConnection($conn);
?>

<!-- ============ HERO ============ -->
<section class="hero">
    <div class="hero-shapes">
        <div class="shape shape-1"></div>
        <div class="shape shape-2"></div>
        <div class="shape shape-3"></div>
    </div>
    <div class="container hero-content">
        <div class="hero-badge"><i class="fas fa-star"></i> Trusted by thousands of travelers</div>
        <h1>Your Journey Starts at <span>TransitHub</span></h1>
        <p>Explore bus stations, browse routes, check schedules, and book tickets — all in one place. Modern transit management made simple.</p>
        <div class="hero-buttons">
            <a href="schedules.php" class="btn btn-primary"><i class="fas fa-calendar-alt"></i> View Schedules</a>
            <a href="tickets.php" class="btn btn-outline"><i class="fas fa-ticket"></i> Book a Ticket</a>
        </div>
    </div>
    <div class="hero-stats">
        <div class="stats-grid">
            <div class="stat-item"><div class="stat-num"><?php echo $stationCount; ?></div><div class="stat-label">Stations</div></div>
            <div class="stat-item"><div class="stat-num"><?php echo $routeCount; ?></div><div class="stat-label">Active Routes</div></div>
            <div class="stat-item"><div class="stat-num"><?php echo $busCount; ?></div><div class="stat-label">Buses in Fleet</div></div>
            <div class="stat-item"><div class="stat-num"><?php echo $tripCount; ?></div><div class="stat-label">Upcoming Trips</div></div>
        </div>
    </div>
</section>

<!-- ============ FEATURES ============ -->
<section class="section-padding">
    <div class="container">
        <div class="section-header">
            <h2>Everything You Need</h2>
            <p>Manage your entire bus station operations from a single, intuitive dashboard</p>
            <div class="accent-line"></div>
        </div>
        <div class="features-grid">
            <div class="card"><div class="card-body">
                <div class="card-icon blue"><i class="fas fa-building"></i></div>
                <h3>Station Directory</h3>
                <p style="color:var(--text-light);margin:10px 0 16px">Browse all stations with addresses, contact info, and available services.</p>
                <a href="stations.php" class="btn btn-sm btn-primary">View Stations <i class="fas fa-arrow-right"></i></a>
            </div></div>
            <div class="card"><div class="card-body">
                <div class="card-icon amber"><i class="fas fa-route"></i></div>
                <h3>Route Network</h3>
                <p style="color:var(--text-light);margin:10px 0 16px">Explore routes connecting cities with distance and station information.</p>
                <a href="routes.php" class="btn btn-sm btn-primary">View Routes <i class="fas fa-arrow-right"></i></a>
            </div></div>
            <?php if (isEmployee()): ?>
            <div class="card"><div class="card-body">
                <div class="card-icon green"><i class="fas fa-bus"></i></div>
                <h3>Fleet Management</h3>
                <p style="color:var(--text-light);margin:10px 0 16px">View buses by type — standard, minibus, or articulated — with full details.</p>
                <a href="buses.php" class="btn btn-sm btn-primary">View Fleet <i class="fas fa-arrow-right"></i></a>
            </div></div>
            <?php endif; ?>
            <div class="card"><div class="card-body">
                <div class="card-icon purple"><i class="fas fa-calendar-check"></i></div>
                <h3>Trip Schedules</h3>
                <p style="color:var(--text-light);margin:10px 0 16px">Check departure times, dates, and routes for all upcoming trips.</p>
                <a href="schedules.php" class="btn btn-sm btn-primary">View Schedules <i class="fas fa-arrow-right"></i></a>
            </div></div>
            <div class="card"><div class="card-body">
                <div class="card-icon red"><i class="fas fa-ticket"></i></div>
                <h3>Ticket Booking</h3>
                <p style="color:var(--text-light);margin:10px 0 16px">Book tickets, choose seats, and manage payments seamlessly.</p>
                <a href="tickets.php" class="btn btn-sm btn-primary">Book Now <i class="fas fa-arrow-right"></i></a>
            </div></div>
            <?php if (isEmployee() && (canView('maintenance') || canView('passengers'))): ?>
            <div class="card"><div class="card-body">
                <div class="card-icon teal"><i class="fas fa-users-cog"></i></div>
                <h3>Staff & Maintenance</h3>
                <p style="color:var(--text-light);margin:10px 0 16px">Manage employees, track maintenance records, and monitor costs.</p>
                <a href="employees.php" class="btn btn-sm btn-primary">Manage <i class="fas fa-arrow-right"></i></a>
            </div></div>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>
