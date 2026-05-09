<?php
/**
 * Buses Page — CRUD for Bus + subclass tables (Minibus, Standard, Articulated)
 */
$pageTitle = 'Buses';
require_once 'config/database.php';
require_once 'includes/auth.php';
requireLogin();

$conn = getConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireManageAccess('buses');
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        setFlashMessage('error', 'Invalid form submission.'); header("Location: buses.php"); exit;
    }
    $action = $_POST['action'] ?? '';
    if ($action === 'create') {
        $plate = sanitize($conn, $_POST['plate_num']);
        $model = sanitize($conn, $_POST['model']);
        $cap   = (int)$_POST['capacity'];
        $type  = $_POST['bus_type'] ?? '';
        $stmt = $conn->prepare("INSERT INTO Bus (Plate_Num, Model, Capacity) VALUES (?, ?, ?)");
        $stmt->bind_param("ssi", $plate, $model, $cap);
        if ($stmt->execute()) {
            // Insert into subclass table
            if ($type === 'minibus') {
                $mp = (int)$_POST['max_pass'];
                $sub = $conn->prepare("INSERT INTO Minibus (Plate_Num, Max_Pass) VALUES (?, ?)");
                $sub->bind_param("si", $plate, $mp); $sub->execute(); $sub->close();
            } elseif ($type === 'standard') {
                $rt = sanitize($conn, $_POST['route_type']);
                $sub = $conn->prepare("INSERT INTO Standard (Plate_Num, Route_Type) VALUES (?, ?)");
                $sub->bind_param("ss", $plate, $rt); $sub->execute(); $sub->close();
            } elseif ($type === 'articulated') {
                $hc = (int)$_POST['hinge_count'];
                $sub = $conn->prepare("INSERT INTO Articulated (Plate_Num, Hinge_Count) VALUES (?, ?)");
                $sub->bind_param("si", $plate, $hc); $sub->execute(); $sub->close();
            }
            setFlashMessage('success', 'Bus added!');
        } else { setFlashMessage('error', 'Error: ' . $stmt->error); }
        $stmt->close();
    } elseif ($action === 'update') {
        $plate = sanitize($conn, $_POST['plate_num']);
        $model = sanitize($conn, $_POST['model']);
        $cap   = (int)$_POST['capacity'];
        $stmt = $conn->prepare("UPDATE Bus SET Model=?, Capacity=? WHERE Plate_Num=?");
        $stmt->bind_param("sis", $model, $cap, $plate);
        if ($stmt->execute()) { setFlashMessage('success', 'Bus updated!'); }
        else { setFlashMessage('error', 'Error: ' . $stmt->error); }
        $stmt->close();
    }
    header("Location: buses.php"); exit;
}

if (isset($_GET['delete'])) {
    requireManageAccess('buses');
    $p = sanitize($conn, $_GET['delete']);
    foreach (['Minibus','Standard','Articulated','Works_At','Drives','Bus'] as $tbl) {
        $d = $conn->prepare("DELETE FROM $tbl WHERE Plate_Num = ?");
        $d->bind_param("s", $p); $d->execute(); $d->close();
    }
    setFlashMessage('success', 'Bus deleted.');
    header("Location: buses.php"); exit;
}

$editBus = null;
if (isset($_GET['edit'])) {
    $ep = sanitize($conn, $_GET['edit']);
    $eStmt = $conn->prepare("SELECT * FROM Bus WHERE Plate_Num = ?");
    $eStmt->bind_param("s", $ep); $eStmt->execute();
    $editBus = $eStmt->get_result()->fetch_assoc(); $eStmt->close();
}

$buses = $conn->query("
    SELECT b.*,
        CASE WHEN m.Plate_Num IS NOT NULL THEN 'Minibus'
             WHEN s.Plate_Num IS NOT NULL THEN 'Standard'
             WHEN a.Plate_Num IS NOT NULL THEN 'Articulated'
             ELSE 'General' END as BusType,
        m.Max_Pass, s.Route_Type, a.Hinge_Count
    FROM Bus b
    LEFT JOIN Minibus m ON b.Plate_Num = m.Plate_Num
    LEFT JOIN Standard s ON b.Plate_Num = s.Plate_Num
    LEFT JOIN Articulated a ON b.Plate_Num = a.Plate_Num
    ORDER BY b.Plate_Num
");

require_once 'includes/header.php';
?>

<section class="page-header">
    <div class="container">
        <div class="breadcrumb"><a href="index.php">Home</a> <i class="fas fa-chevron-right"></i> Buses</div>
        <h1><i class="fas fa-bus-simple"></i> Bus Fleet</h1>
        <p>Manage buses — minibuses, standard, and articulated</p>
    </div>
</section>

<section class="section-padding"><div class="container">

<?php if (isEmployee() && canManage('buses')): ?>
<div class="form-card" style="margin-bottom:40px">
    <h3><i class="fas fa-<?php echo $editBus ? 'edit' : 'plus-circle'; ?>"></i> <?php echo $editBus ? 'Edit Bus' : 'Add New Bus'; ?></h3>
    <form method="POST" data-validate>
        <?php csrfField(); ?>
        <input type="hidden" name="action" value="<?php echo $editBus ? 'update' : 'create'; ?>">
        <div class="form-grid">
            <div class="form-group">
                <label for="plate_num">Plate Number</label>
                <input type="text" id="plate_num" name="plate_num" required value="<?php echo htmlspecialchars($editBus['Plate_Num'] ?? ''); ?>" <?php echo $editBus ? 'readonly' : ''; ?>>
            </div>
            <div class="form-group">
                <label for="model">Model</label>
                <input type="text" id="model" name="model" required value="<?php echo htmlspecialchars($editBus['Model'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label for="capacity">Capacity</label>
                <input type="number" id="capacity" name="capacity" min="1" required value="<?php echo $editBus['Capacity'] ?? ''; ?>">
            </div>
            <?php if (!$editBus): ?>
            <div class="form-group">
                <label for="bus_type">Bus Type</label>
                <select id="bus_type" name="bus_type" onchange="toggleTypeFields(this.value)">
                    <option value="">General (no subtype)</option>
                    <option value="minibus">Minibus</option>
                    <option value="standard">Standard</option>
                    <option value="articulated">Articulated</option>
                </select>
            </div>
            <div class="form-group" id="field_minibus" style="display:none">
                <label for="max_pass">Max Passengers</label>
                <input type="number" id="max_pass" name="max_pass" min="1">
            </div>
            <div class="form-group" id="field_standard" style="display:none">
                <label for="route_type">Route Type</label>
                <input type="text" id="route_type" name="route_type" placeholder="e.g. Intercity, Urban">
            </div>
            <div class="form-group" id="field_articulated" style="display:none">
                <label for="hinge_count">Hinge Count</label>
                <input type="number" id="hinge_count" name="hinge_count" min="1">
            </div>
            <?php endif; ?>
        </div>
        <div class="form-actions">
            <?php if ($editBus): ?><a href="buses.php" class="btn btn-outline" style="color:var(--text);border-color:var(--border)">Cancel</a><?php endif; ?>
            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> <?php echo $editBus ? 'Update' : 'Add'; ?> Bus</button>
        </div>
    </form>
</div>
<?php endif; ?>

<div class="table-wrapper">
    <div class="table-header">
        <h3><i class="fas fa-list"></i> All Buses (<?php echo $buses->num_rows; ?>)</h3>
        <div class="search-box"><input type="text" id="tableSearch" placeholder="Search buses..."></div>
    </div>
    <?php if ($buses->num_rows > 0): ?>
    <table class="data-table">
        <thead><tr><th>Plate</th><th>Model</th><th>Capacity</th><th>Type</th><th>Details</th>
        <?php if (isEmployee() && canManage('buses')): ?><th>Actions</th><?php endif; ?>
        </tr></thead>
        <tbody>
        <?php while ($b = $buses->fetch_assoc()):
            $detail = '';
            if ($b['BusType'] === 'Minibus') $detail = "Max: {$b['Max_Pass']} passengers";
            elseif ($b['BusType'] === 'Standard') $detail = "Route: {$b['Route_Type']}";
            elseif ($b['BusType'] === 'Articulated') $detail = "Hinges: {$b['Hinge_Count']}";
            $badgeClass = ['Minibus'=>'badge-amber','Standard'=>'badge-blue','Articulated'=>'badge-purple','General'=>'badge-green'][$b['BusType']];
        ?>
            <tr>
                <td><strong><?php echo htmlspecialchars($b['Plate_Num']); ?></strong></td>
                <td><?php echo htmlspecialchars($b['Model']); ?></td>
                <td><?php echo $b['Capacity']; ?> seats</td>
                <td><span class="badge <?php echo $badgeClass; ?>"><?php echo $b['BusType']; ?></span></td>
                <td><?php echo $detail ?: '—'; ?></td>
                <?php if (isEmployee() && canManage('buses')): ?>
                <td class="actions">
                    <a href="buses.php?edit=<?php echo urlencode($b['Plate_Num']); ?>" class="btn btn-sm btn-primary"><i class="fas fa-edit"></i></a>
                    <button onclick="confirmDelete('buses.php?delete=<?php echo urlencode($b['Plate_Num']); ?>','<?php echo htmlspecialchars($b['Plate_Num']); ?>')" class="btn btn-sm btn-danger"><i class="fas fa-trash"></i></button>
                </td>
                <?php endif; ?>
            </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
    <?php else: ?><div class="empty-state"><i class="fas fa-bus"></i><p>No buses found.</p></div><?php endif; ?>
</div>

</div></section>

<div class="modal-overlay" id="deleteModal"><div class="modal">
    <h3><i class="fas fa-exclamation-triangle" style="color:var(--error)"></i> Confirm Delete</h3>
    <p>Delete bus <strong id="deleteName"></strong>?</p>
    <div style="display:flex;gap:12px;justify-content:flex-end">
        <button id="closeModal" class="btn btn-outline" style="color:var(--text);border-color:var(--border)">Cancel</button>
        <a id="deleteLink" href="#" class="btn btn-danger"><i class="fas fa-trash"></i> Delete</a>
    </div>
</div></div>

<script>
function toggleTypeFields(type) {
    document.getElementById('field_minibus').style.display = type === 'minibus' ? '' : 'none';
    document.getElementById('field_standard').style.display = type === 'standard' ? '' : 'none';
    document.getElementById('field_articulated').style.display = type === 'articulated' ? '' : 'none';
}
</script>

<?php closeConnection($conn); require_once 'includes/footer.php'; ?>
