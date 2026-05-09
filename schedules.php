<?php
/**
 * Schedules Page — CRUD for Trip table
 */
$pageTitle = 'Schedules';
require_once 'config/database.php';
require_once 'includes/auth.php';
requireLogin();

$conn = getConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireManageAccess('schedules');
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        setFlashMessage('error', 'Invalid form submission.'); header("Location: schedules.php"); exit;
    }
    $action = $_POST['action'] ?? '';
    if ($action === 'create') {
        // Auto-generate Trip_ID
        $idResult = $conn->query("SELECT COALESCE(MAX(Trip_ID),0)+1 as nid FROM Trip");
        $id = $idResult->fetch_assoc()['nid'];

        $date = sanitize($conn, $_POST['date']);
        $time = sanitize($conn, $_POST['dep_time']);
        $arrTime = sanitize($conn, $_POST['arr_time']);
        $rid  = (int)$_POST['route_id'];
        
        // Price is only editable by Admin
        $price = 0.00;
        if (getEmployeeRole() === 'Manager') { // Assuming Manager is Admin for this context or use Admin if exists
            $price = (float)($_POST['price'] ?? 0);
        }

        $stmt = $conn->prepare("INSERT INTO Trip (Trip_ID, Date, Dep_Time, Arrival_Time, Route_ID, Price) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("isssid", $id, $date, $time, $arrTime, $rid, $price);
        if ($stmt->execute()) { setFlashMessage('success', 'Trip added!'); }
        else { setFlashMessage('error', 'Error: ' . $stmt->error); }
        $stmt->close();
    } elseif ($action === 'update') {
        $id   = (int)$_POST['trip_id'];
        $date = sanitize($conn, $_POST['date']);
        $time = sanitize($conn, $_POST['dep_time']);
        $arrTime = sanitize($conn, $_POST['arr_time']);
        $rid  = (int)$_POST['route_id'];

        if (getEmployeeRole() === 'Manager') {
            $price = (float)($_POST['price'] ?? 0);
            $stmt = $conn->prepare("UPDATE Trip SET Date=?, Dep_Time=?, Arrival_Time=?, Route_ID=?, Price=? WHERE Trip_ID=?");
            $stmt->bind_param("sssdii", $date, $time, $arrTime, $rid, $price, $id);
        } else {
            $stmt = $conn->prepare("UPDATE Trip SET Date=?, Dep_Time=?, Arrival_Time=?, Route_ID=? WHERE Trip_ID=?");
            $stmt->bind_param("sssii", $date, $time, $arrTime, $rid, $id);
        }

        if ($stmt->execute()) { setFlashMessage('success', 'Trip updated!'); }
        else { setFlashMessage('error', 'Error: ' . $stmt->error); }
        $stmt->close();
    }
    header("Location: schedules.php"); exit;
}

if (isset($_GET['delete'])) {
    requireManageAccess('schedules');
    $id = (int)$_GET['delete'];
    $d = $conn->prepare("DELETE FROM Trip WHERE Trip_ID = ?");
    $d->bind_param("i", $id); $d->execute(); $d->close();
    setFlashMessage('success', 'Trip deleted.');
    header("Location: schedules.php"); exit;
}

$editTrip = null;
if (isset($_GET['edit'])) {
    $eid = (int)$_GET['edit'];
    $eStmt = $conn->prepare("SELECT * FROM Trip WHERE Trip_ID = ?");
    $eStmt->bind_param("i", $eid); $eStmt->execute();
    $editTrip = $eStmt->get_result()->fetch_assoc(); $eStmt->close();
}

$routes = $conn->query("SELECT r.Route_ID, r.Distance, s.Name as StartName FROM Route r LEFT JOIN Station s ON r.Start_Station_ID = s.Station_ID ORDER BY r.Route_ID");
$trips = $conn->query("
    SELECT t.*, r.Distance, s.Name as StartStation
    FROM Trip t
    LEFT JOIN Route r ON t.Route_ID = r.Route_ID
    LEFT JOIN Station s ON r.Start_Station_ID = s.Station_ID
    ORDER BY t.Date DESC, t.Dep_Time
");

require_once 'includes/header.php';
?>

<section class="page-header">
    <div class="container">
        <div class="breadcrumb"><a href="index.php">Home</a> <i class="fas fa-chevron-right"></i> Schedules</div>
        <h1><i class="fas fa-calendar-alt"></i> Trip Schedules</h1>
        <p>View and manage all scheduled trips</p>
    </div>
</section>

<section class="section-padding"><div class="container">

<?php if (isEmployee() && canManage('schedules')): ?>
<div class="form-card" style="margin-bottom:40px">
    <h3><i class="fas fa-<?php echo $editTrip ? 'edit' : 'plus-circle'; ?>"></i> <?php echo $editTrip ? 'Edit Trip' : 'Schedule New Trip'; ?></h3>
    <form method="POST" data-validate>
        <?php csrfField(); ?>
        <input type="hidden" name="action" value="<?php echo $editTrip ? 'update' : 'create'; ?>">
        <div class="form-grid">
            <?php if ($editTrip): ?>
            <div class="form-group">
                <label for="trip_id">Trip ID</label>
                <input type="number" id="trip_id" name="trip_id" value="<?php echo $editTrip['Trip_ID']; ?>" readonly>
            </div>
            <?php endif; ?>
            <div class="form-group">
                <label for="route_id">Route</label>
                <select id="route_id" name="route_id" required>
                    <option value="">Select route</option>
                    <?php $routes->data_seek(0); while ($r = $routes->fetch_assoc()): ?>
                    <option value="<?php echo $r['Route_ID']; ?>" <?php echo ($editTrip && $editTrip['Route_ID'] == $r['Route_ID']) ? 'selected' : ''; ?>>
                        Route #<?php echo $r['Route_ID']; ?> — <?php echo htmlspecialchars($r['StartName'] ?? 'N/A'); ?> (<?php echo $r['Distance']; ?> km)
                    </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="date">Date</label>
                <input type="date" id="date" name="date" required value="<?php echo $editTrip['Date'] ?? ''; ?>">
            </div>
            <div class="form-group">
                <label for="dep_time">Departure Time</label>
                <input type="time" id="dep_time" name="dep_time" required value="<?php echo $editTrip['Dep_Time'] ?? ''; ?>">
            </div>
            <div class="form-group">
                <label for="arr_time">Arrival Time</label>
                <input type="time" id="arr_time" name="arr_time" required value="<?php echo $editTrip['Arrival_Time'] ?? ''; ?>">
            </div>
            <?php if (getEmployeeRole() === 'Manager'): ?>
            <div class="form-group">
                <label for="price">Price (EGP)</label>
                <input type="number" step="0.01" min="0" id="price" name="price" value="<?php echo $editTrip['Price'] ?? '0.00'; ?>">
            </div>
            <?php endif; ?>
        </div>
        <div class="form-actions">
            <?php if ($editTrip): ?><a href="schedules.php" class="btn btn-outline" style="color:var(--text);border-color:var(--border)">Cancel</a><?php endif; ?>
            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> <?php echo $editTrip ? 'Update' : 'Add'; ?> Trip</button>
        </div>
    </form>
</div>
<?php endif; ?>

<div class="table-wrapper">
    <div class="table-header">
        <h3><i class="fas fa-list"></i> All Trips (<?php echo $trips->num_rows; ?>)</h3>
        <div class="search-box"><input type="text" id="tableSearch" placeholder="Search trips..."></div>
    </div>
    <?php if ($trips->num_rows > 0): ?>
    <table class="data-table">
        <thead><tr><th>Trip ID</th><th>Date</th><th>Dep/Arr</th><th>Route</th><th>Start Station</th><th>Distance</th><th>Price</th>
        <?php if (isEmployee() && canManage('schedules')): ?><th>Actions</th><?php endif; ?>
        </tr></thead>
        <tbody>
        <?php while ($t = $trips->fetch_assoc()): ?>
            <tr>
                <td data-search="ignore"><strong>#<?php echo $t['Trip_ID']; ?></strong></td>
                <td data-search="ignore"><?php echo date('M d, Y', strtotime($t['Date'])); ?></td>
                <td data-search="ignore"><span class="badge badge-amber"><?php echo date('h:i A', strtotime($t['Dep_Time'])); ?></span><br><span style="font-size:0.8em;color:var(--text-light)"><?php echo date('h:i A', strtotime($t['Arrival_Time'] ?? '00:00:00')); ?></span></td>
                <td data-search="ignore">Route #<?php echo $t['Route_ID']; ?></td>
                <td class="search-target"><?php echo htmlspecialchars($t['StartStation'] ?? 'N/A'); ?></td>
                <td data-search="ignore"><?php echo $t['Distance'] ?? '—'; ?> km</td>
                <td data-search="ignore"><?php echo number_format($t['Price'] ?? 0, 2); ?> EGP</td>
                <?php if (isEmployee() && canManage('schedules')): ?>
                <td class="actions">
                    <a href="schedules.php?edit=<?php echo $t['Trip_ID']; ?>" class="btn btn-sm btn-primary"><i class="fas fa-edit"></i></a>
                    <button onclick="confirmDelete('schedules.php?delete=<?php echo $t['Trip_ID']; ?>','Trip #<?php echo $t['Trip_ID']; ?>')" class="btn btn-sm btn-danger"><i class="fas fa-trash"></i></button>
                </td>
                <?php endif; ?>
            </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
    <?php else: ?><div class="empty-state"><i class="fas fa-calendar"></i><p>No trips scheduled.</p></div><?php endif; ?>
</div>

</div></section>

<div class="modal-overlay" id="deleteModal"><div class="modal">
    <h3><i class="fas fa-exclamation-triangle" style="color:var(--error)"></i> Confirm Delete</h3>
    <p>Delete <strong id="deleteName"></strong>?</p>
    <div style="display:flex;gap:12px;justify-content:flex-end">
        <button id="closeModal" class="btn btn-outline" style="color:var(--text);border-color:var(--border)">Cancel</button>
        <a id="deleteLink" href="#" class="btn btn-danger"><i class="fas fa-trash"></i> Delete</a>
    </div>
</div></div>

<?php closeConnection($conn); require_once 'includes/footer.php'; ?>
