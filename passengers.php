<?php
/**
 * Passengers Page — CRUD with Regular/VIP subclasses
 */
$pageTitle = 'Passengers';
require_once 'config/database.php';
require_once 'includes/auth.php';
requireViewAccess('passengers');

$conn = getConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        setFlashMessage('error', 'Invalid form submission.'); header("Location: passengers.php"); exit;
    }
    $action = $_POST['action'] ?? '';
    if ($action === 'create') {
        $id    = (int)$_POST['passenger_id'];
        $fn    = sanitize($conn, $_POST['first_name']);
        $ln    = sanitize($conn, $_POST['last_name']);
        $ph    = sanitize($conn, $_POST['phone']);
        $gen   = sanitize($conn, $_POST['gender']);
        $nid   = sanitize($conn, $_POST['national_id']);
        $type  = $_POST['passenger_type'] ?? 'regular';
        $stmt  = $conn->prepare("INSERT INTO Passenger (Passenger_ID, First_Name, Last_Name, Phone, Gender, National_ID) VALUES (?,?,?,?,?,?)");
        $stmt->bind_param("isssss", $id, $fn, $ln, $ph, $gen, $nid);
        if ($stmt->execute()) {
            if ($type === 'vip') {
                $lvl = sanitize($conn, $_POST['vip_level']);
                $sub = $conn->prepare("INSERT INTO VIP (Passenger_ID, VIP_Level) VALUES (?, ?)");
                $sub->bind_param("is", $id, $lvl); $sub->execute(); $sub->close();
            } else {
                $pts = (int)$_POST['loyalty_pts'];
                $sub = $conn->prepare("INSERT INTO Regular (Passenger_ID, Loyalty_Pts) VALUES (?, ?)");
                $sub->bind_param("ii", $id, $pts); $sub->execute(); $sub->close();
            }
            setFlashMessage('success', 'Passenger added!');
        } else { setFlashMessage('error', 'Error: ' . $stmt->error); }
        $stmt->close();
    } elseif ($action === 'update') {
        $id  = (int)$_POST['passenger_id'];
        $fn  = sanitize($conn, $_POST['first_name']);
        $ln  = sanitize($conn, $_POST['last_name']);
        $ph  = sanitize($conn, $_POST['phone']);
        $gen = sanitize($conn, $_POST['gender']);
        $nid = sanitize($conn, $_POST['national_id']);
        $stmt = $conn->prepare("UPDATE Passenger SET First_Name=?, Last_Name=?, Phone=?, Gender=?, National_ID=? WHERE Passenger_ID=?");
        $stmt->bind_param("sssssi", $fn, $ln, $ph, $gen, $nid, $id);
        if ($stmt->execute()) { setFlashMessage('success', 'Passenger updated!'); }
        else { setFlashMessage('error', 'Error: ' . $stmt->error); }
        $stmt->close();
    }
    header("Location: passengers.php"); exit;
}

if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    foreach (['Regular','VIP','Purchases','Passenger'] as $tbl) {
        $d = $conn->prepare("DELETE FROM $tbl WHERE Passenger_ID = ?");
        $d->bind_param("i", $id); $d->execute(); $d->close();
    }
    setFlashMessage('success', 'Passenger deleted.');
    header("Location: passengers.php"); exit;
}

$editPass = null;
if (isset($_GET['edit'])) {
    $eid = (int)$_GET['edit'];
    $eStmt = $conn->prepare("SELECT * FROM Passenger WHERE Passenger_ID = ?");
    $eStmt->bind_param("i", $eid); $eStmt->execute();
    $editPass = $eStmt->get_result()->fetch_assoc(); $eStmt->close();
}

$passengers = $conn->query("
    SELECT p.*,
        CASE WHEN v.Passenger_ID IS NOT NULL THEN 'VIP' ELSE 'Regular' END as PType,
        r.Loyalty_Pts, v.VIP_Level
    FROM Passenger p LEFT JOIN Regular r ON p.Passenger_ID=r.Passenger_ID LEFT JOIN VIP v ON p.Passenger_ID=v.Passenger_ID
    ORDER BY p.Passenger_ID
");

require_once 'includes/header.php';
?>

<section class="page-header">
    <div class="container">
        <div class="breadcrumb"><a href="index.php">Home</a> <i class="fas fa-chevron-right"></i> Passengers</div>
        <h1><i class="fas fa-users"></i> Passengers</h1>
        <p>Manage passenger records — Regular and VIP</p>
    </div>
</section>

<section class="section-padding"><div class="container">

<div class="form-card" style="margin-bottom:40px">
    <h3><i class="fas fa-<?php echo $editPass ? 'edit' : 'plus-circle'; ?>"></i> <?php echo $editPass ? 'Edit Passenger' : 'Add New Passenger'; ?></h3>
    <form method="POST" data-validate>
        <?php csrfField(); ?>
        <input type="hidden" name="action" value="<?php echo $editPass ? 'update' : 'create'; ?>">
        <div class="form-grid">
            <div class="form-group">
                <label for="passenger_id">Passenger ID</label>
                <input type="number" id="passenger_id" name="passenger_id" min="1" required value="<?php echo $editPass['Passenger_ID'] ?? ''; ?>" <?php echo $editPass ? 'readonly' : ''; ?>>
            </div>
            <div class="form-group">
                <label for="first_name">First Name</label>
                <input type="text" id="first_name" name="first_name" required value="<?php echo htmlspecialchars($editPass['First_Name'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label for="last_name">Last Name</label>
                <input type="text" id="last_name" name="last_name" required value="<?php echo htmlspecialchars($editPass['Last_Name'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label for="phone">Phone</label>
                <input type="text" id="phone" name="phone" data-type="phone" value="<?php echo htmlspecialchars($editPass['Phone'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label for="gender">Gender</label>
                <select id="gender" name="gender">
                    <option value="Male" <?php echo (isset($editPass) && $editPass['Gender']==='Male') ? 'selected' : ''; ?>>Male</option>
                    <option value="Female" <?php echo (isset($editPass) && $editPass['Gender']==='Female') ? 'selected' : ''; ?>>Female</option>
                </select>
            </div>
            <div class="form-group">
                <label for="national_id">National ID</label>
                <input type="text" id="national_id" name="national_id" required value="<?php echo htmlspecialchars($editPass['National_ID'] ?? ''); ?>">
            </div>
            <?php if (!$editPass): ?>
            <div class="form-group">
                <label for="passenger_type">Type</label>
                <select id="passenger_type" name="passenger_type" onchange="document.getElementById('vip_fields').style.display=this.value==='vip'?'':'none';document.getElementById('reg_fields').style.display=this.value==='regular'?'':'none'">
                    <option value="regular">Regular</option>
                    <option value="vip">VIP</option>
                </select>
            </div>
            <div class="form-group" id="reg_fields">
                <label for="loyalty_pts">Loyalty Points</label>
                <input type="number" id="loyalty_pts" name="loyalty_pts" min="0" value="0">
            </div>
            <div class="form-group" id="vip_fields" style="display:none">
                <label for="vip_level">VIP Level</label>
                <select id="vip_level" name="vip_level">
                    <option value="Silver">Silver</option>
                    <option value="Gold">Gold</option>
                    <option value="Platinum">Platinum</option>
                </select>
            </div>
            <?php endif; ?>
        </div>
        <div class="form-actions">
            <?php if ($editPass): ?><a href="passengers.php" class="btn btn-outline" style="color:var(--text);border-color:var(--border)">Cancel</a><?php endif; ?>
            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> <?php echo $editPass ? 'Update' : 'Add'; ?></button>
        </div>
    </form>
</div>

<div class="table-wrapper">
    <div class="table-header">
        <h3><i class="fas fa-list"></i> All Passengers (<?php echo $passengers->num_rows; ?>)</h3>
        <div class="search-box"><input type="text" id="tableSearch" placeholder="Search..."></div>
    </div>
    <?php if ($passengers->num_rows > 0): ?>
    <table class="data-table">
        <thead><tr><th>ID</th><th>Name</th><th>Phone</th><th>Gender</th><th>National ID</th><th>Type</th><th>Details</th><th>Actions</th></tr></thead>
        <tbody>
        <?php while ($p = $passengers->fetch_assoc()):
            $badge = $p['PType']==='VIP' ? 'badge-purple' : 'badge-green';
            $detail = $p['PType']==='VIP' ? $p['VIP_Level'] : ($p['Loyalty_Pts'] . ' pts');
        ?>
            <tr>
                <td><strong>#<?php echo $p['Passenger_ID']; ?></strong></td>
                <td><?php echo htmlspecialchars($p['First_Name'] . ' ' . $p['Last_Name']); ?></td>
                <td><?php echo htmlspecialchars($p['Phone']); ?></td>
                <td><?php echo $p['Gender']; ?></td>
                <td><?php echo htmlspecialchars($p['National_ID']); ?></td>
                <td><span class="badge <?php echo $badge; ?>"><?php echo $p['PType']; ?></span></td>
                <td><?php echo $detail; ?></td>
                <td class="actions">
                    <a href="passengers.php?edit=<?php echo $p['Passenger_ID']; ?>" class="btn btn-sm btn-primary"><i class="fas fa-edit"></i></a>
                    <button onclick="confirmDelete('passengers.php?delete=<?php echo $p['Passenger_ID']; ?>','<?php echo htmlspecialchars($p['First_Name']); ?>')" class="btn btn-sm btn-danger"><i class="fas fa-trash"></i></button>
                </td>
            </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
    <?php else: ?><div class="empty-state"><i class="fas fa-users"></i><p>No passengers found.</p></div><?php endif; ?>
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
