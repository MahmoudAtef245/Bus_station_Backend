<?php
/**
 * Mechanic Fix Dashboard — Role-specific dashboard for Mechanics
 * Shows repair tasks, assigned buses, maintenance status
 */
$pageTitle = 'Fix Dashboard';
require_once 'config/database.php';
require_once 'includes/auth.php';
requireEmployee();
enforceOwnDashboard('dashboard_mechanic');

$conn = getConnection();
$empId = $_SESSION['emp_id'];

// ── Stats ──
$totalRecords   = $conn->query("SELECT COUNT(*) as c FROM Maintenance")->fetch_assoc()['c'];
$totalCost      = $conn->query("SELECT COALESCE(SUM(Cost),0) as c FROM Maintenance")->fetch_assoc()['c'];
$totalBuses     = $conn->query("SELECT COUNT(*) as c FROM Bus")->fetch_assoc()['c'];
$recentCount    = $conn->query("SELECT COUNT(*) as c FROM Maintenance WHERE Date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)")->fetch_assoc()['c'];

// Mechanic specialty info
$mStmt = $conn->prepare("SELECT Exp_Years, Specialty FROM Mechanic WHERE Emp_ID = ?");
$mStmt->bind_param("i", $empId); $mStmt->execute();
$mechInfo = $mStmt->get_result()->fetch_assoc(); $mStmt->close();

// Recent maintenance records
$recentRecords = $conn->query("
    SELECT m.*, r.Distance, s.Name as StationName
    FROM Maintenance m
    LEFT JOIN Route r ON m.Route_ID = r.Route_ID
    LEFT JOIN Station s ON r.Start_Station_ID = s.Station_ID
    ORDER BY m.Date DESC LIMIT 10
");



// Service type breakdown
$serviceBreakdown = $conn->query("
    SELECT Service_Type, COUNT(*) as cnt, SUM(Cost) as total_cost
    FROM Maintenance
    GROUP BY Service_Type
    ORDER BY cnt DESC
    LIMIT 6
");

require_once 'includes/header.php';
?>

<section class="page-header">
    <div class="container">
        <div class="breadcrumb"><a href="dashboard_mechanic.php">Dashboard</a> <i class="fas fa-chevron-right"></i> Fix Dashboard</div>
        <h1><i class="fas fa-tools"></i> Fix Dashboard</h1>
        <p>Welcome, <?php echo htmlspecialchars(getSessionName()); ?>
        <?php if ($mechInfo): ?>
            — <?php echo htmlspecialchars($mechInfo['Specialty']); ?> Specialist (<?php echo $mechInfo['Exp_Years']; ?> yrs experience)
        <?php endif; ?>
        </p>
    </div>
</section>

<section class="section-padding"><div class="container">

<!-- Stats Cards -->
<div class="dash-stats-grid">
    <div class="dash-stat-card" style="--accent-clr:#ef4444">
        <div class="dash-stat-icon"><i class="fas fa-wrench"></i></div>
        <div class="dash-stat-info">
            <div class="dash-stat-num"><?php echo $totalRecords; ?></div>
            <div class="dash-stat-label">Total Repairs</div>
        </div>
    </div>
    <div class="dash-stat-card" style="--accent-clr:#f59e0b">
        <div class="dash-stat-icon"><i class="fas fa-coins"></i></div>
        <div class="dash-stat-info">
            <div class="dash-stat-num"><?php echo number_format($totalCost, 0); ?></div>
            <div class="dash-stat-label">Total Cost (EGP)</div>
        </div>
    </div>

    <div class="dash-stat-card" style="--accent-clr:#10b981">
        <div class="dash-stat-icon"><i class="fas fa-clock"></i></div>
        <div class="dash-stat-info">
            <div class="dash-stat-num"><?php echo $recentCount; ?></div>
            <div class="dash-stat-label">This Month</div>
        </div>
    </div>
</div>

<!-- Quick Actions -->
<div class="dash-actions">
    <a href="maintenance.php" class="dash-action-btn"><i class="fas fa-plus-circle"></i> New Repair Record</a>
</div>

<!-- Two-Column Layout -->
<div class="dash-grid-2col">

    <!-- Recent Repairs -->
    <div class="table-wrapper">
        <div class="table-header">
            <h3><i class="fas fa-clipboard-list"></i> Recent Repairs</h3>
            <a href="maintenance.php" class="btn btn-sm btn-primary">View All <i class="fas fa-arrow-right"></i></a>
        </div>
        <?php if ($recentRecords->num_rows > 0): ?>
        <table class="data-table">
            <thead><tr><th>ID</th><th>Service</th><th>Cost</th><th>Date</th><th>Route</th></tr></thead>
            <tbody>
            <?php while ($m = $recentRecords->fetch_assoc()): ?>
                <tr>
                    <td><strong>#<?php echo $m['Record_ID']; ?></strong></td>
                    <td><?php echo htmlspecialchars($m['Service_Type']); ?></td>
                    <td><span class="badge badge-red"><?php echo number_format($m['Cost'], 2); ?> EGP</span></td>
                    <td><?php echo date('M d', strtotime($m['Date'])); ?></td>
                    <td>Route #<?php echo $m['Route_ID']; ?></td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
        <?php else: ?>
        <div class="empty-state"><i class="fas fa-wrench"></i><p>No maintenance records yet.</p></div>
        <?php endif; ?>
    </div>


</div>

<!-- Service Breakdown -->
<?php if ($serviceBreakdown->num_rows > 0): ?>
<div class="table-wrapper" style="margin-top:30px">
    <div class="table-header">
        <h3><i class="fas fa-chart-pie"></i> Service Type Breakdown</h3>
    </div>
    <table class="data-table">
        <thead><tr><th>Service Type</th><th>Count</th><th>Total Cost</th></tr></thead>
        <tbody>
        <?php while ($sb = $serviceBreakdown->fetch_assoc()): ?>
            <tr>
                <td><strong><?php echo htmlspecialchars($sb['Service_Type']); ?></strong></td>
                <td><span class="badge badge-blue"><?php echo $sb['cnt']; ?> repairs</span></td>
                <td><span class="badge badge-red"><?php echo number_format($sb['total_cost'], 2); ?> EGP</span></td>
            </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

</div></section>

<?php closeConnection($conn); require_once 'includes/footer.php'; ?>
