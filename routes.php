<?php
/**
 * Routes Page — CRUD for Route table with station relationships
 */
$pageTitle = 'Routes';
require_once 'config/database.php';
require_once 'includes/auth.php';
requireLogin();

$conn = getConnection();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireManageAccess('routes');
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        setFlashMessage('error', 'Invalid form submission.'); header("Location: routes.php"); exit;
    }
    $action = $_POST['action'] ?? '';
    if ($action === 'create') {
        $id   = (int)$_POST['route_id'];
        $dist = (float)$_POST['distance'];
        $start= (int)$_POST['start_station_id'];
        $stmt = $conn->prepare("INSERT INTO Route (Route_ID, Distance, Start_Station_ID) VALUES (?, ?, ?)");
        $stmt->bind_param("idi", $id, $dist, $start);
        if ($stmt->execute()) {
            // Add follows relationships
            if (!empty($_POST['station_ids'])) {
                $fStmt = $conn->prepare("INSERT IGNORE INTO Follows (Route_ID, Station_ID) VALUES (?, ?)");
                foreach ($_POST['station_ids'] as $sid) {
                    $sid = (int)$sid;
                    $fStmt->bind_param("ii", $id, $sid); $fStmt->execute();
                }
                $fStmt->close();
            }
            setFlashMessage('success', 'Route added!');
        } else { setFlashMessage('error', 'Error: ' . $stmt->error); }
        $stmt->close();
    } elseif ($action === 'update') {
        $id   = (int)$_POST['route_id'];
        $dist = (float)$_POST['distance'];
        $start= (int)$_POST['start_station_id'];
        $stmt = $conn->prepare("UPDATE Route SET Distance=?, Start_Station_ID=? WHERE Route_ID=?");
        $stmt->bind_param("dii", $dist, $start, $id);
        if ($stmt->execute()) {
            $delF = $conn->prepare("DELETE FROM Follows WHERE Route_ID = ?");
            $delF->bind_param("i", $id); $delF->execute(); $delF->close();
            if (!empty($_POST['station_ids'])) {
                $fStmt = $conn->prepare("INSERT IGNORE INTO Follows (Route_ID, Station_ID) VALUES (?, ?)");
                foreach ($_POST['station_ids'] as $sid) {
                    $sid = (int)$sid;
                    $fStmt->bind_param("ii", $id, $sid); $fStmt->execute();
                }
                $fStmt->close();
            }
            setFlashMessage('success', 'Route updated!');
        } else { setFlashMessage('error', 'Error: ' . $stmt->error); }
        $stmt->close();
    }
    header("Location: routes.php"); exit;
}

if (isset($_GET['delete'])) {
    requireManageAccess('routes');
    $id = (int)$_GET['delete'];
    foreach (['Follows','Route'] as $tbl) {
        $d = $conn->prepare("DELETE FROM $tbl WHERE Route_ID = ?");
        $d->bind_param("i", $id); $d->execute(); $d->close();
    }
    setFlashMessage('success', 'Route deleted.');
    header("Location: routes.php"); exit;
}

$editRoute = null;
$editFollows = [];
if (isset($_GET['edit'])) {
    $eid = (int)$_GET['edit'];
    $eStmt = $conn->prepare("SELECT * FROM Route WHERE Route_ID = ?");
    $eStmt->bind_param("i", $eid); $eStmt->execute();
    $editRoute = $eStmt->get_result()->fetch_assoc(); $eStmt->close();
    $fStmt2 = $conn->prepare("SELECT Station_ID FROM Follows WHERE Route_ID = ?");
    $fStmt2->bind_param("i", $eid); $fStmt2->execute();
    $fRes = $fStmt2->get_result();
    while ($f = $fRes->fetch_assoc()) $editFollows[] = $f['Station_ID'];
}

$allStations = $conn->query("SELECT * FROM Station ORDER BY Name");
$routes = $conn->query("SELECT r.*, s.Name as StartName FROM Route r LEFT JOIN Station s ON r.Start_Station_ID = s.Station_ID ORDER BY r.Route_ID");

require_once 'includes/header.php';
?>

<section class="page-header">
    <div class="container">
        <div class="breadcrumb"><a href="index.php">Home</a> <i class="fas fa-chevron-right"></i> Routes</div>
        <h1><i class="fas fa-route"></i> Routes</h1>
        <p>Manage bus routes and their station stops</p>
    </div>
</section>

<section class="section-padding"><div class="container">

<?php if (isEmployee() && canManage('routes')): ?>
<div class="form-card" style="margin-bottom:40px">
    <h3><i class="fas fa-<?php echo $editRoute ? 'edit' : 'plus-circle'; ?>"></i> <?php echo $editRoute ? 'Edit Route' : 'Add New Route'; ?></h3>
    <form method="POST" data-validate>
        <?php csrfField(); ?>
        <input type="hidden" name="action" value="<?php echo $editRoute ? 'update' : 'create'; ?>">
        <div class="form-grid">
            <div class="form-group">
                <label for="route_id">Route ID</label>
                <input type="number" id="route_id" name="route_id" min="1" required value="<?php echo $editRoute['Route_ID'] ?? ''; ?>" <?php echo $editRoute ? 'readonly' : ''; ?>>
            </div>
            <div class="form-group">
                <label for="distance">Distance (km)</label>
                <input type="number" id="distance" name="distance" step="0.1" min="0" required value="<?php echo $editRoute['Distance'] ?? ''; ?>">
            </div>
            <div class="form-group">
                <label for="start_station_id">Start Station</label>
                <select id="start_station_id" name="start_station_id" required>
                    <option value="">Select station</option>
                    <?php $allStations->data_seek(0); while ($st = $allStations->fetch_assoc()): ?>
                    <option value="<?php echo $st['Station_ID']; ?>" <?php echo ($editRoute && $editRoute['Start_Station_ID'] == $st['Station_ID']) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($st['Name']) . ' (' . $st['City'] . ')'; ?>
                    </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Stops Along Route</label>
                <select name="station_ids[]" multiple style="min-height:100px">
                    <?php $allStations->data_seek(0); while ($st = $allStations->fetch_assoc()): ?>
                    <option value="<?php echo $st['Station_ID']; ?>" <?php echo in_array($st['Station_ID'], $editFollows) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($st['Name']); ?>
                    </option>
                    <?php endwhile; ?>
                </select>
            </div>
        </div>
        <div class="form-actions">
            <?php if ($editRoute): ?><a href="routes.php" class="btn btn-outline" style="color:var(--text);border-color:var(--border)">Cancel</a><?php endif; ?>
            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> <?php echo $editRoute ? 'Update' : 'Add'; ?> Route</button>
        </div>
    </form>
</div>
<?php endif; ?>

<div class="table-wrapper">
    <div class="table-header">
        <h3><i class="fas fa-list"></i> All Routes (<?php echo $routes->num_rows; ?>)</h3>
        <div class="search-box"><input type="text" id="tableSearch" placeholder="Search routes..."></div>
    </div>
    <?php if ($routes->num_rows > 0): ?>
    <table class="data-table">
        <thead><tr><th>ID</th><th>Distance</th><th>Start Station</th><th>Stops</th>
        <?php if (isEmployee() && canManage('routes')): ?><th>Actions</th><?php endif; ?>
        </tr></thead>
        <tbody>
        <?php
        $stopsStmt = $conn->prepare("SELECT s.Name FROM Follows f JOIN Station s ON f.Station_ID = s.Station_ID WHERE f.Route_ID = ?");
        while ($r = $routes->fetch_assoc()):
            $stopsStmt->bind_param("i", $r['Route_ID']); $stopsStmt->execute();
            $stops = $stopsStmt->get_result();
            $stopNames = [];
            while ($sp = $stops->fetch_assoc()) $stopNames[] = $sp['Name'];
        ?>
            <tr>
                <td><strong>#<?php echo $r['Route_ID']; ?></strong></td>
                <td><?php echo $r['Distance']; ?> km</td>
                <td><span class="badge badge-green"><?php echo htmlspecialchars($r['StartName'] ?? 'N/A'); ?></span></td>
                <td><?php echo implode(' → ', array_map('htmlspecialchars', $stopNames)) ?: '—'; ?></td>
                <?php if (isEmployee() && canManage('routes')): ?>
                <td class="actions">
                    <a href="routes.php?edit=<?php echo $r['Route_ID']; ?>" class="btn btn-sm btn-primary"><i class="fas fa-edit"></i></a>
                    <button onclick="confirmDelete('routes.php?delete=<?php echo $r['Route_ID']; ?>','Route #<?php echo $r['Route_ID']; ?>')" class="btn btn-sm btn-danger"><i class="fas fa-trash"></i></button>
                </td>
                <?php endif; ?>
            </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
    <?php else: ?><div class="empty-state"><i class="fas fa-route"></i><p>No routes found.</p></div><?php endif; ?>
</div>

</div></section>

<div class="modal-overlay" id="deleteModal"><div class="modal">
    <h3><i class="fas fa-exclamation-triangle" style="color:var(--error)"></i> Confirm Delete</h3>
    <p>Are you sure you want to delete <strong id="deleteName"></strong>?</p>
    <div style="display:flex;gap:12px;justify-content:flex-end">
        <button id="closeModal" class="btn btn-outline" style="color:var(--text);border-color:var(--border)">Cancel</button>
        <a id="deleteLink" href="#" class="btn btn-danger"><i class="fas fa-trash"></i> Delete</a>
    </div>
</div></div>

<?php closeConnection($conn); require_once 'includes/footer.php'; ?>
