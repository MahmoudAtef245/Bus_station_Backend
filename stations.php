<?php
/**
 * Stations Page — CRUD for Station table
 */
$pageTitle = 'Stations';
require_once 'config/database.php';
require_once 'includes/auth.php';
requireLogin();

$conn = getConnection();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireManageAccess('stations');
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        setFlashMessage('error', 'Invalid form submission.'); header("Location: stations.php"); exit;
    }
    $action = $_POST['action'] ?? '';
    if ($action === 'create') {
        $id    = (int)$_POST['station_id'];
        $name  = sanitize($conn, $_POST['name']);
        $phone = sanitize($conn, $_POST['phone_num']);
        $city  = sanitize($conn, $_POST['city']);
        $street= sanitize($conn, $_POST['street']);
        $stmt = $conn->prepare("INSERT INTO Station (Station_ID, Name, Phone_Num, City, Street) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("issss", $id, $name, $phone, $city, $street);
        if ($stmt->execute()) { setFlashMessage('success', 'Station added successfully!'); }
        else { setFlashMessage('error', 'Error: ' . $stmt->error); }
        $stmt->close();
    } elseif ($action === 'update') {
        $id    = (int)$_POST['station_id'];
        $name  = sanitize($conn, $_POST['name']);
        $phone = sanitize($conn, $_POST['phone_num']);
        $city  = sanitize($conn, $_POST['city']);
        $street= sanitize($conn, $_POST['street']);
        $stmt = $conn->prepare("UPDATE Station SET Name=?, Phone_Num=?, City=?, Street=? WHERE Station_ID=?");
        $stmt->bind_param("ssssi", $name, $phone, $city, $street, $id);
        if ($stmt->execute()) { setFlashMessage('success', 'Station updated!'); }
        else { setFlashMessage('error', 'Error: ' . $stmt->error); }
        $stmt->close();
    }
    header("Location: stations.php"); exit;
}

// Handle delete
if (isset($_GET['delete'])) {
    requireManageAccess('stations');
    $id = (int)$_GET['delete'];
    $d = $conn->prepare("DELETE FROM Station WHERE Station_ID = ?");
    $d->bind_param("i", $id); $d->execute(); $d->close();
    setFlashMessage('success', 'Station deleted.');
    header("Location: stations.php"); exit;
}

// Fetch edit record if editing
$editStation = null;
if (isset($_GET['edit'])) {
    $eid = (int)$_GET['edit'];
    $eStmt = $conn->prepare("SELECT * FROM Station WHERE Station_ID = ?");
    $eStmt->bind_param("i", $eid); $eStmt->execute();
    $editStation = $eStmt->get_result()->fetch_assoc(); $eStmt->close();
}

// Fetch all stations
$stations = $conn->query("SELECT * FROM Station ORDER BY Station_ID");

require_once 'includes/header.php';
?>

<!-- Page Header -->
<section class="page-header">
    <div class="container">
        <div class="breadcrumb"><a href="index.php">Home</a> <i class="fas fa-chevron-right"></i> Stations</div>
        <h1><i class="fas fa-building"></i> Bus Stations</h1>
        <p>View and manage all bus stations in the network</p>
    </div>
</section>

<section class="section-padding">
<div class="container">

<?php if (isEmployee() && canManage('stations')): ?>
<!-- Add / Edit Form -->
<div class="form-card" style="margin-bottom:40px">
    <h3><i class="fas fa-<?php echo $editStation ? 'edit' : 'plus-circle'; ?>"></i> <?php echo $editStation ? 'Edit Station' : 'Add New Station'; ?></h3>
    <form method="POST" data-validate>
        <?php csrfField(); ?>
        <input type="hidden" name="action" value="<?php echo $editStation ? 'update' : 'create'; ?>">
        <div class="form-grid">
            <div class="form-group">
                <label for="station_id">Station ID</label>
                <input type="number" id="station_id" name="station_id" min="1" required
                    value="<?php echo $editStation['Station_ID'] ?? ''; ?>"
                    <?php echo $editStation ? 'readonly' : ''; ?>>
            </div>
            <div class="form-group">
                <label for="name">Station Name</label>
                <input type="text" id="name" name="name" required
                    value="<?php echo htmlspecialchars($editStation['Name'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label for="phone_num">Phone Number</label>
                <input type="text" id="phone_num" name="phone_num" data-type="phone"
                    value="<?php echo htmlspecialchars($editStation['Phone_Num'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label for="city">City</label>
                <input type="text" id="city" name="city" required
                    value="<?php echo htmlspecialchars($editStation['City'] ?? ''); ?>">
            </div>
            <div class="form-group full">
                <label for="street">Street Address</label>
                <input type="text" id="street" name="street"
                    value="<?php echo htmlspecialchars($editStation['Street'] ?? ''); ?>">
            </div>
        </div>
        <div class="form-actions">
            <?php if ($editStation): ?>
                <a href="stations.php" class="btn btn-outline" style="color:var(--text);border-color:var(--border)">Cancel</a>
            <?php endif; ?>
            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> <?php echo $editStation ? 'Update' : 'Add'; ?> Station</button>
        </div>
    </form>
</div>
<?php endif; ?>

<!-- Stations Table -->
<div class="table-wrapper">
    <div class="table-header">
        <h3><i class="fas fa-list"></i> All Stations (<?php echo $stations->num_rows; ?>)</h3>
        <div class="search-box">
            <input type="text" id="tableSearch" placeholder="Search stations...">
        </div>
    </div>
    <?php if ($stations->num_rows > 0): ?>
    <table class="data-table">
        <thead>
            <tr><th>ID</th><th>Name</th><th>Phone</th><th>City</th><th>Street</th>
            <?php if (isEmployee() && canManage('stations')): ?><th>Actions</th><?php endif; ?>
            </tr>
        </thead>
        <tbody>
        <?php while ($s = $stations->fetch_assoc()): ?>
            <tr>
                <td><strong>#<?php echo $s['Station_ID']; ?></strong></td>
                <td><?php echo htmlspecialchars($s['Name']); ?></td>
                <td><?php echo htmlspecialchars($s['Phone_Num']); ?></td>
                <td><span class="badge badge-blue"><?php echo htmlspecialchars($s['City']); ?></span></td>
                <td><?php echo htmlspecialchars($s['Street']); ?></td>
                <?php if (isEmployee() && canManage('stations')): ?>
                <td class="actions">
                    <a href="stations.php?edit=<?php echo $s['Station_ID']; ?>" class="btn btn-sm btn-primary"><i class="fas fa-edit"></i></a>
                    <button onclick="confirmDelete('stations.php?delete=<?php echo $s['Station_ID']; ?>', '<?php echo htmlspecialchars($s['Name']); ?>')" class="btn btn-sm btn-danger"><i class="fas fa-trash"></i></button>
                </td>
                <?php endif; ?>
            </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
    <?php else: ?>
    <div class="empty-state"><i class="fas fa-building"></i><p>No stations found. Add one above!</p></div>
    <?php endif; ?>
</div>

</div>
</section>

<!-- Delete Confirmation Modal -->
<div class="modal-overlay" id="deleteModal">
    <div class="modal">
        <h3><i class="fas fa-exclamation-triangle" style="color:var(--error)"></i> Confirm Delete</h3>
        <p>Are you sure you want to delete <strong id="deleteName"></strong>? This action cannot be undone.</p>
        <div style="display:flex;gap:12px;justify-content:flex-end">
            <button id="closeModal" class="btn btn-outline" style="color:var(--text);border-color:var(--border)">Cancel</button>
            <a id="deleteLink" href="#" class="btn btn-danger"><i class="fas fa-trash"></i> Delete</a>
        </div>
    </div>
</div>

<?php closeConnection($conn); require_once 'includes/footer.php'; ?>
