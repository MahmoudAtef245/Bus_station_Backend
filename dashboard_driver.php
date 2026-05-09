<?php
/**
 * Driver Dispatch Dashboard — Role-specific dashboard for Drivers
 * Shows assigned trips, routes, schedules, and booking overview
 */
$pageTitle = 'Dispatch Dashboard';
require_once 'config/database.php';
require_once 'includes/auth.php';
requireEmployee();
enforceOwnDashboard('dashboard_driver');

$conn = getConnection();
$empId = $_SESSION['emp_id'];

// Handle trip acceptance
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'accept_trip') {
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        setFlashMessage('error', 'Invalid form submission.'); header("Location: dashboard_driver.php"); exit;
    }
    $tripId = (int)$_POST['trip_id'];
    $tStmt = $conn->prepare("SELECT Date, Dep_Time, Arrival_Time, Emp_ID FROM Trip WHERE Trip_ID = ?");
    $tStmt->bind_param("i", $tripId); $tStmt->execute();
    $tripData = $tStmt->get_result()->fetch_assoc(); $tStmt->close();
    if ($tripData) {
        if ($tripData['Emp_ID']) {
            setFlashMessage('error', 'Trip is already assigned to a driver.');
        } else {
            $tDate = $tripData['Date'];
            $tDep = $tripData['Dep_Time'];
            $tArr = $tripData['Arrival_Time'];
            $oStmt = $conn->prepare("
                SELECT Trip_ID FROM Trip 
                WHERE Emp_ID = ? AND Date = ?
                AND (Dep_Time < ? AND Arrival_Time > ?)
            ");
            $oStmt->bind_param("isss", $empId, $tDate, $tArr, $tDep);
            $oStmt->execute();
            $overlap = $oStmt->get_result(); $oStmt->close();
            if ($overlap->num_rows > 0) {
                setFlashMessage('error', 'Overlap error: You have an assigned trip during this time.');
            } else {
                $uStmt = $conn->prepare("UPDATE Trip SET Emp_ID = ? WHERE Trip_ID = ?");
                $uStmt->bind_param("ii", $empId, $tripId); $uStmt->execute(); $uStmt->close();
                setFlashMessage('success', 'Trip accepted!');
            }
        }
    }
    header("Location: dashboard_driver.php"); exit;
}

// ── Stats (parameterized) ──
$s1 = $conn->prepare("SELECT COUNT(*) as c FROM Trip WHERE Date >= CURDATE() AND Emp_ID = ?");
$s1->bind_param("i", $empId); $s1->execute(); $upcomingTrips = $s1->get_result()->fetch_assoc()['c']; $s1->close();

$s2 = $conn->prepare("SELECT COUNT(*) as c FROM Ticket tk JOIN Trip t ON tk.Trip_ID = t.Trip_ID WHERE t.Emp_ID = ?");
$s2->bind_param("i", $empId); $s2->execute(); $totalTickets = $s2->get_result()->fetch_assoc()['c']; $s2->close();

$s3 = $conn->prepare("SELECT COUNT(DISTINCT Route_ID) as c FROM Trip WHERE Emp_ID = ?");
$s3->bind_param("i", $empId); $s3->execute(); $totalRoutes = $s3->get_result()->fetch_assoc()['c']; $s3->close();

$s4 = $conn->prepare("SELECT COUNT(*) as c FROM Trip WHERE Date = CURDATE() AND Emp_ID = ?");
$s4->bind_param("i", $empId); $s4->execute(); $todayTrips = $s4->get_result()->fetch_assoc()['c']; $s4->close();

// Driver license info
$s5 = $conn->prepare("SELECT License FROM Driver WHERE Emp_ID = ?");
$s5->bind_param("i", $empId); $s5->execute(); $driverInfo = $s5->get_result()->fetch_assoc(); $s5->close();

// Buses this driver operates
$s6 = $conn->prepare("
    SELECT b.*, d.Emp_ID
    FROM Bus b
    JOIN Drives d ON b.Plate_Num = d.Plate_Num
    WHERE d.Emp_ID = ?
");
$s6->bind_param("i", $empId); $s6->execute(); $assignedBuses = $s6->get_result(); $s6->close();

// Unassigned upcoming trips
$availableTrips = $conn->query("
    SELECT t.*, r.Distance, s.Name as StationName
    FROM Trip t
    LEFT JOIN Route r ON t.Route_ID = r.Route_ID
    LEFT JOIN Station s ON r.Start_Station_ID = s.Station_ID
    WHERE t.Date >= CURDATE() AND t.Emp_ID IS NULL
    ORDER BY t.Date ASC, t.Dep_Time ASC
    LIMIT 10
");

// My Assigned Trips
$s7 = $conn->prepare("
    SELECT t.*, r.Distance, s.Name as StationName
    FROM Trip t
    LEFT JOIN Route r ON t.Route_ID = r.Route_ID
    LEFT JOIN Station s ON r.Start_Station_ID = s.Station_ID
    WHERE t.Date >= CURDATE() AND t.Emp_ID = ?
    ORDER BY t.Date ASC, t.Dep_Time ASC
    LIMIT 10
");
$s7->bind_param("i", $empId); $s7->execute(); $myTrips = $s7->get_result(); $s7->close();



require_once 'includes/header.php';
?>

<section class="page-header">
    <div class="container">
        <div class="breadcrumb"><a href="dashboard_driver.php">Dashboard</a> <i class="fas fa-chevron-right"></i> Dispatch</div>
        <h1><i class="fas fa-truck-moving"></i> Dispatch Dashboard</h1>
        <p>Welcome, <?php echo htmlspecialchars(getSessionName()); ?>
        <?php if ($driverInfo): ?>
            — License: <?php echo htmlspecialchars($driverInfo['License']); ?>
        <?php endif; ?>
        </p>
    </div>
</section>

<section class="section-padding"><div class="container">

<!-- Stats Cards -->
<div class="dash-stats-grid">
    <div class="dash-stat-card" style="--accent-clr:#3b82f6">
        <div class="dash-stat-icon"><i class="fas fa-calendar-check"></i></div>
        <div class="dash-stat-info">
            <div class="dash-stat-num"><?php echo $upcomingTrips; ?></div>
            <div class="dash-stat-label">Upcoming Trips</div>
        </div>
    </div>
    <div class="dash-stat-card" style="--accent-clr:#f59e0b">
        <div class="dash-stat-icon"><i class="fas fa-calendar-day"></i></div>
        <div class="dash-stat-info">
            <div class="dash-stat-num"><?php echo $todayTrips; ?></div>
            <div class="dash-stat-label">Today's Trips</div>
        </div>
    </div>
    <div class="dash-stat-card" style="--accent-clr:#10b981">
        <div class="dash-stat-icon"><i class="fas fa-ticket"></i></div>
        <div class="dash-stat-info">
            <div class="dash-stat-num"><?php echo $totalTickets; ?></div>
            <div class="dash-stat-label">Tickets Sold</div>
        </div>
    </div>
    <div class="dash-stat-card" style="--accent-clr:#8b5cf6">
        <div class="dash-stat-icon"><i class="fas fa-route"></i></div>
        <div class="dash-stat-info">
            <div class="dash-stat-num"><?php echo $totalRoutes; ?></div>
            <div class="dash-stat-label">Active Routes</div>
        </div>
    </div>
</div>

<!-- Quick Actions -->
<div class="dash-actions">
    <a href="schedules.php" class="dash-action-btn"><i class="fas fa-calendar-alt"></i> View All Schedules</a>
    <a href="routes.php" class="dash-action-btn dash-action-secondary"><i class="fas fa-route"></i> View Routes</a>
</div>

<!-- Two-Column Layout -->
<div class="dash-grid-2col">

    <!-- Available Trips -->
    <div class="table-wrapper">
        <div class="table-header">
            <h3><i class="fas fa-list"></i> Available Trips</h3>
        </div>
        <?php if ($availableTrips->num_rows > 0): ?>
        <table class="data-table">
            <thead><tr><th>Trip</th><th>Date</th><th>Dep/Arr</th><th>Station</th><th>Action</th></tr></thead>
            <tbody>
            <?php while ($t = $availableTrips->fetch_assoc()): ?>
                <tr>
                    <td><strong>#<?php echo $t['Trip_ID']; ?></strong></td>
                    <td><?php echo date('M d', strtotime($t['Date'])); ?></td>
                    <td>
                        <span class="badge badge-amber"><?php echo date('h:i A', strtotime($t['Dep_Time'])); ?></span><br>
                        <span style="font-size:0.8em;color:var(--text-light)"><?php echo date('h:i A', strtotime($t['Arrival_Time'] ?? '00:00:00')); ?></span>
                    </td>
                    <td><?php echo htmlspecialchars($t['StationName'] ?? 'N/A'); ?></td>
                    <td>
                        <form method="POST" style="display:inline">
                            <?php csrfField(); ?>
                            <input type="hidden" name="action" value="accept_trip">
                            <input type="hidden" name="trip_id" value="<?php echo $t['Trip_ID']; ?>">
                            <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-check"></i> Accept</button>
                        </form>
                    </td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
        <?php else: ?>
        <div class="empty-state"><i class="fas fa-check-circle"></i><p>No available trips right now.</p></div>
        <?php endif; ?>
    </div>

    <!-- My Assigned Trips & Buses -->
    <div>
        <div class="table-wrapper" style="margin-bottom:24px">
            <div class="table-header">
                <h3><i class="fas fa-calendar-alt"></i> My Assigned Trips</h3>
            </div>
            <?php if ($myTrips->num_rows > 0): ?>
            <table class="data-table">
                <thead><tr><th>Trip</th><th>Date</th><th>Time</th><th>Station</th></tr></thead>
                <tbody>
                <?php while ($t = $myTrips->fetch_assoc()): ?>
                    <tr>
                        <td><strong>#<?php echo $t['Trip_ID']; ?></strong></td>
                        <td><?php echo date('M d', strtotime($t['Date'])); ?></td>
                        <td><span class="badge badge-green"><?php echo date('h:i A', strtotime($t['Dep_Time'])); ?></span></td>
                        <td><?php echo htmlspecialchars($t['StationName'] ?? 'N/A'); ?></td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
            <?php else: ?>
            <div class="empty-state"><i class="fas fa-calendar"></i><p>You have no assigned trips.</p></div>
            <?php endif; ?>
        </div>

        <!-- Assigned Buses -->
        <div class="table-wrapper">
            <div class="table-header">
                <h3><i class="fas fa-bus"></i> My Assigned Buses</h3>
            </div>
            <?php if ($assignedBuses->num_rows > 0): ?>
            <table class="data-table">
                <thead><tr><th>Plate</th><th>Model</th><th>Capacity</th></tr></thead>
                <tbody>
                <?php while ($ab = $assignedBuses->fetch_assoc()): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($ab['Plate_Num']); ?></strong></td>
                        <td><?php echo htmlspecialchars($ab['Model']); ?></td>
                        <td><?php echo $ab['Capacity']; ?> seats</td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
            <?php else: ?>
            <div class="empty-state"><i class="fas fa-bus"></i><p>No buses assigned yet.</p></div>
            <?php endif; ?>
        </div>
    </div>
</div>

</div></section>

<?php closeConnection($conn); require_once 'includes/footer.php'; ?>
