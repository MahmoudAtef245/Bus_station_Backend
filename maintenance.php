<?php
/**
 * Maintenance Page — CRUD for Maintenance table
 */
$pageTitle = 'Maintenance';
require_once 'config/database.php';
require_once 'includes/auth.php';
requireViewAccess('maintenance');

$conn = getConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        setFlashMessage('error', 'Invalid form submission.'); header("Location: maintenance.php"); exit;
    }
    $action = $_POST['action'] ?? '';
    if ($action === 'create') {
        $id   = (int)$_POST['record_id'];
        $cost = (float)$_POST['cost'];
        $svc  = sanitize($conn, $_POST['service_type']);
        $date = sanitize($conn, $_POST['date']);
        $rid  = (int)$_POST['route_id'];
        $stmt = $conn->prepare("INSERT INTO Maintenance (Record_ID, Cost, Service_Type, Date, Route_ID) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("idssi", $id, $cost, $svc, $date, $rid);
        try {
            if ($stmt->execute()) { 
                setFlashMessage('success', 'Record added!'); 
            } else {
                setFlashMessage('error', 'Error: ' . $stmt->error);
            }
        } catch (mysqli_sql_exception $e) {
            if ($e->getCode() == 1062) {
                setFlashMessage('error', "Record ID '$id' is already in use. Please use a different ID.");
            } else {
                setFlashMessage('error', 'Database error: ' . $e->getMessage());
            }
        }
        $stmt->close();
    } elseif ($action === 'update') {
        $id   = (int)$_POST['record_id'];
        $cost = (float)$_POST['cost'];
        $svc  = sanitize($conn, $_POST['service_type']);
        $date = sanitize($conn, $_POST['date']);
        $rid  = (int)$_POST['route_id'];
        $stmt = $conn->prepare("UPDATE Maintenance SET Cost=?, Service_Type=?, Date=?, Route_ID=? WHERE Record_ID=?");
        $stmt->bind_param("dssii", $cost, $svc, $date, $rid, $id);
        try {
            if ($stmt->execute()) { 
                setFlashMessage('success', 'Record updated!'); 
            } else {
                setFlashMessage('error', 'Error: ' . $stmt->error);
            }
        } catch (mysqli_sql_exception $e) {
            setFlashMessage('error', 'Database error: ' . $e->getMessage());
        }
        $stmt->close();
    }
    header("Location: maintenance.php"); exit;
}

if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    try {
        $d = $conn->prepare("DELETE FROM Maintenance WHERE Record_ID = ?");
        $d->bind_param("i", $id); 
        $d->execute(); 
        $d->close();
        setFlashMessage('success', 'Record deleted.');
    } catch (mysqli_sql_exception $e) {
        setFlashMessage('error', 'Could not delete record: ' . $e->getMessage());
    }
    header("Location: maintenance.php"); exit;
}

$editRec = null;
if (isset($_GET['edit'])) {
    $eid = (int)$_GET['edit'];
    $eStmt = $conn->prepare("SELECT * FROM Maintenance WHERE Record_ID = ?");
    $eStmt->bind_param("i", $eid); $eStmt->execute();
    $editRec = $eStmt->get_result()->fetch_assoc(); $eStmt->close();
}

$routes = $conn->query("SELECT Route_ID FROM Route ORDER BY Route_ID");
$records = $conn->query("SELECT m.*, s.Name as StationName FROM Maintenance m LEFT JOIN Route r ON m.Route_ID=r.Route_ID LEFT JOIN Station s ON r.Start_Station_ID=s.Station_ID ORDER BY m.Date DESC");

require_once 'includes/header.php';
?>

<section class="page-header">
    <div class="container">
        <div class="breadcrumb"><a href="index.php">Home</a> <i class="fas fa-chevron-right"></i> Maintenance</div>
        <h1><i class="fas fa-wrench"></i> Maintenance Records</h1>
        <p>Track service history and maintenance costs</p>
    </div>
</section>

<section class="section-padding"><div class="container">

<div class="form-card" style="margin-bottom:40px">
    <h3><i class="fas fa-<?php echo $editRec ? 'edit' : 'plus-circle'; ?>"></i> <?php echo $editRec ? 'Edit Record' : 'Add Maintenance Record'; ?></h3>
    <form method="POST" data-validate>
        <?php csrfField(); ?>
        <input type="hidden" name="action" value="<?php echo $editRec ? 'update' : 'create'; ?>">
        <div class="form-grid">
            <div class="form-group">
                <label for="record_id">Record ID</label>
                <input type="number" id="record_id" name="record_id" min="1" required value="<?php echo $editRec['Record_ID'] ?? ''; ?>" <?php echo $editRec ? 'readonly' : ''; ?>>
            </div>
            <div class="form-group">
                <label for="service_type">Service Type</label>
                <input type="text" id="service_type" name="service_type" required value="<?php echo htmlspecialchars($editRec['Service_Type'] ?? ''); ?>" placeholder="e.g. Oil Change, Brake Repair">
            </div>
            <div class="form-group">
                <label for="cost">Cost (EGP)</label>
                <input type="number" id="cost" name="cost" step="0.01" min="0" required value="<?php echo $editRec['Cost'] ?? ''; ?>">
            </div>
            <div class="form-group">
                <label for="date">Date</label>
                <input type="date" id="date" name="date" required value="<?php echo $editRec['Date'] ?? ''; ?>">
            </div>
            <div class="form-group">
                <label for="route_id">Route</label>
                <select id="route_id" name="route_id" required>
                    <option value="">Select route</option>
                    <?php $routes->data_seek(0); while ($r = $routes->fetch_assoc()): ?>
                    <option value="<?php echo $r['Route_ID']; ?>" <?php echo ($editRec && $editRec['Route_ID']==$r['Route_ID']) ? 'selected' : ''; ?>>Route #<?php echo $r['Route_ID']; ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
        </div>
        <div class="form-actions">
            <?php if ($editRec): ?><a href="maintenance.php" class="btn btn-outline" style="color:var(--text);border-color:var(--border)">Cancel</a><?php endif; ?>
            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> <?php echo $editRec ? 'Update' : 'Add'; ?></button>
        </div>
    </form>
</div>

<div class="table-wrapper">
    <div class="table-header">
        <h3><i class="fas fa-list"></i> All Records (<?php echo $records->num_rows; ?>)</h3>
        <div class="search-box"><input type="text" id="tableSearch" placeholder="Search..."></div>
    </div>
    <?php if ($records->num_rows > 0): ?>
    <table class="data-table">
        <thead><tr><th>ID</th><th>Service</th><th>Cost</th><th>Date</th><th>Route</th><th>Actions</th></tr></thead>
        <tbody>
        <?php while ($m = $records->fetch_assoc()): ?>
            <tr>
                <td><strong>#<?php echo $m['Record_ID']; ?></strong></td>
                <td><?php echo htmlspecialchars($m['Service_Type']); ?></td>
                <td><span class="badge badge-red"><?php echo number_format($m['Cost'], 2); ?> EGP</span></td>
                <td><?php echo date('M d, Y', strtotime($m['Date'])); ?></td>
                <td>Route #<?php echo $m['Route_ID']; ?></td>
                <td class="actions">
                    <a href="maintenance.php?edit=<?php echo $m['Record_ID']; ?>" class="btn btn-sm btn-primary"><i class="fas fa-edit"></i></a>
                    <button onclick="confirmDelete('maintenance.php?delete=<?php echo $m['Record_ID']; ?>','Record #<?php echo $m['Record_ID']; ?>')" class="btn btn-sm btn-danger"><i class="fas fa-trash"></i></button>
                </td>
            </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
    <?php else: ?><div class="empty-state"><i class="fas fa-wrench"></i><p>No maintenance records found.</p></div><?php endif; ?>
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
