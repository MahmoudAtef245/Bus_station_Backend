<?php
/**
 * Employees Page — CRUD with Driver/Mechanic/Manager subclasses
 */
$pageTitle = 'Employees';
require_once 'config/database.php';
require_once 'includes/auth.php';
requireEmployee();
// Only Managers can manage employees
if (getEmployeeRole() !== 'Manager') {
    $_SESSION['flash'] = ['type' => 'error', 'message' => 'Only managers can access employee management.'];
    header("Location: index.php");
    exit;
}

$conn = getConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        setFlashMessage('error', 'Invalid form submission.'); header("Location: employees.php"); exit;
    }
    $action = $_POST['action'] ?? '';
    if ($action === 'create') {
        $id   = (int)$_POST['emp_id'];
        $ph   = sanitize($conn, $_POST['phone']);
        $role = sanitize($conn, $_POST['role']);
        $name = sanitize($conn, $_POST['name']);
        $nid  = sanitize($conn, $_POST['national_id']);
        $age  = (int)$_POST['age'];
        $gender = sanitize($conn, $_POST['gender']);
        $email = sanitize($conn, $_POST['email']);
        $pass = password_hash($_POST['password'], PASSWORD_DEFAULT);

        $stmt = $conn->prepare("INSERT INTO Employee (Emp_ID, Phone, Role, Name, National_ID, Age, Gender, Email, Password) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("issssisss", $id, $ph, $role, $name, $nid, $age, $gender, $email, $pass);
        try {
            if ($stmt->execute()) {
                if ($role === 'Driver') {
                    $lic = sanitize($conn, $_POST['license']);
                    $sub = $conn->prepare("INSERT INTO Driver (Emp_ID, License) VALUES (?, ?)");
                    $sub->bind_param("is", $id, $lic); $sub->execute(); $sub->close();
                } elseif ($role === 'Mechanic') {
                    $exp = (int)$_POST['exp_years'];
                    $spec = sanitize($conn, $_POST['specialty']);
                    $sub = $conn->prepare("INSERT INTO Mechanic (Emp_ID, Exp_Years, Specialty) VALUES (?, ?, ?)");
                    $sub->bind_param("iis", $id, $exp, $spec); $sub->execute(); $sub->close();
                } elseif ($role === 'Manager') {
                    $dept = sanitize($conn, $_POST['dept']);
                    $sub = $conn->prepare("INSERT INTO Manager (Emp_ID, Dept) VALUES (?, ?)");
                    $sub->bind_param("is", $id, $dept); $sub->execute(); $sub->close();
                }
                setFlashMessage('success', 'Employee added!');
            } else { setFlashMessage('error', 'Error: ' . $stmt->error); }
            $stmt->close();
        } catch (mysqli_sql_exception $e) {
            if ($e->getCode() == 1062) {
                setFlashMessage('error', 'Employee ID or Email already exists.');
            } else {
                setFlashMessage('error', 'Database error: ' . $e->getMessage());
            }
        }
    } elseif ($action === 'update') {
        $id = (int)$_POST['emp_id'];
        $ph = sanitize($conn, $_POST['phone']);
        $role = sanitize($conn, $_POST['role']);
        $name = sanitize($conn, $_POST['name']);
        $nid  = sanitize($conn, $_POST['national_id']);
        $age  = (int)$_POST['age'];
        $gender = sanitize($conn, $_POST['gender']);
        $email = sanitize($conn, $_POST['email']);
        
        $sql = "UPDATE Employee SET Phone=?, Role=?, Name=?, National_ID=?, Age=?, Gender=?, Email=?";
        $params = [$ph, $role, $name, $nid, $age, $gender, $email];
        $types = "ssssiss";
        
        if (!empty($_POST['password'])) {
            $sql .= ", Password=?";
            $params[] = password_hash($_POST['password'], PASSWORD_DEFAULT);
            $types .= "s";
        }
        
        $sql .= " WHERE Emp_ID=?";
        $params[] = $id;
        $types .= "i";
        
        try {
            $stmt = $conn->prepare($sql);
            $stmt->bind_param($types, ...$params);
            
            if ($stmt->execute()) {
                // Clear subclass and relationship tables for this Emp_ID
                foreach (['Driver', 'Mechanic', 'Manager', 'Drives'] as $tbl) {
                    $d = $conn->prepare("DELETE FROM $tbl WHERE Emp_ID = ?");
                    $d->bind_param("i", $id); $d->execute(); $d->close();
                }
                
                // Insert into the new subclass table
                if ($role === 'Driver') {
                    $lic = sanitize($conn, $_POST['license']);
                    $sub = $conn->prepare("INSERT INTO Driver (Emp_ID, License) VALUES (?, ?)");
                    $sub->bind_param("is", $id, $lic); $sub->execute(); $sub->close();
                } elseif ($role === 'Mechanic') {
                    $exp = (int)$_POST['exp_years'];
                    $spec = sanitize($conn, $_POST['specialty']);
                    $sub = $conn->prepare("INSERT INTO Mechanic (Emp_ID, Exp_Years, Specialty) VALUES (?, ?, ?)");
                    $sub->bind_param("iis", $id, $exp, $spec); $sub->execute(); $sub->close();
                } elseif ($role === 'Manager') {
                    $dept = sanitize($conn, $_POST['dept']);
                    $sub = $conn->prepare("INSERT INTO Manager (Emp_ID, Dept) VALUES (?, ?)");
                    $sub->bind_param("is", $id, $dept); $sub->execute(); $sub->close();
                }
                setFlashMessage('success', 'Employee updated!');
            } else {
                setFlashMessage('error', 'Error: ' . $stmt->error);
            }
            $stmt->close();
        } catch (mysqli_sql_exception $e) {
            if ($e->getCode() == 1062) {
                setFlashMessage('error', 'The email address is already in use by another employee.');
            } else {
                setFlashMessage('error', 'Database error: ' . $e->getMessage());
            }
        }
    }
    header("Location: employees.php"); exit;
}

if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    foreach (['Driver','Mechanic','Manager','Drives','Employee'] as $tbl) {
        $d = $conn->prepare("DELETE FROM $tbl WHERE Emp_ID = ?");
        $d->bind_param("i", $id); $d->execute(); $d->close();
    }
    setFlashMessage('success', 'Employee deleted.');
    header("Location: employees.php"); exit;
}

$editEmp = null;
if (isset($_GET['edit'])) {
    $eid = (int)$_GET['edit'];
    $eStmt = $conn->prepare("
        SELECT e.*, d.License, m.Exp_Years, m.Specialty, mg.Dept
        FROM Employee e
        LEFT JOIN Driver d ON e.Emp_ID = d.Emp_ID
        LEFT JOIN Mechanic m ON e.Emp_ID = m.Emp_ID
        LEFT JOIN Manager mg ON e.Emp_ID = mg.Emp_ID
        WHERE e.Emp_ID = ?
    ");
    $eStmt->bind_param("i", $eid); $eStmt->execute();
    $editEmp = $eStmt->get_result()->fetch_assoc(); $eStmt->close();
}

$employees = $conn->query("
    SELECT e.*, d.License, m.Exp_Years, m.Specialty, mg.Dept
    FROM Employee e
    LEFT JOIN Driver d ON e.Emp_ID = d.Emp_ID
    LEFT JOIN Mechanic m ON e.Emp_ID = m.Emp_ID
    LEFT JOIN Manager mg ON e.Emp_ID = mg.Emp_ID
    ORDER BY e.Emp_ID
");

require_once 'includes/header.php';
?>

<section class="page-header">
    <div class="container">
        <div class="breadcrumb"><a href="index.php">Home</a> <i class="fas fa-chevron-right"></i> Employees</div>
        <h1><i class="fas fa-id-badge"></i> Employees</h1>
        <p>Manage drivers, mechanics, and managers</p>
    </div>
</section>

<section class="section-padding"><div class="container">

<div class="form-card" style="margin-bottom:40px">
    <h3><i class="fas fa-<?php echo $editEmp ? 'edit' : 'plus-circle'; ?>"></i> <?php echo $editEmp ? 'Edit Employee' : 'Add Employee'; ?></h3>
    <form method="POST" data-validate>
        <?php csrfField(); ?>
        <input type="hidden" name="action" value="<?php echo $editEmp ? 'update' : 'create'; ?>">
        <div class="form-grid">
            <div class="form-group">
                <label for="emp_id">Employee ID</label>
                <input type="number" id="emp_id" name="emp_id" min="1" required value="<?php echo $editEmp['Emp_ID'] ?? ''; ?>" <?php echo $editEmp ? 'readonly' : ''; ?>>
            </div>
            <div class="form-group">
                <label for="phone">Phone</label>
                <input type="text" id="phone" name="phone" data-type="phone" value="<?php echo htmlspecialchars($editEmp['Phone'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label for="name">Name</label>
                <input type="text" id="name" name="name" required value="<?php echo htmlspecialchars($editEmp['Name'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label for="national_id">National ID</label>
                <input type="text" id="national_id" name="national_id" required value="<?php echo htmlspecialchars($editEmp['National_ID'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label for="age">Age</label>
                <input type="number" id="age" name="age" min="18" required value="<?php echo $editEmp['Age'] ?? ''; ?>">
            </div>
            <div class="form-group">
                <label for="gender">Gender</label>
                <select id="gender" name="gender" required>
                    <option value="">Select</option>
                    <option value="Male" <?php echo ($editEmp && $editEmp['Gender']=='Male') ? 'selected' : ''; ?>>Male</option>
                    <option value="Female" <?php echo ($editEmp && $editEmp['Gender']=='Female') ? 'selected' : ''; ?>>Female</option>
                </select>
            </div>
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" required value="<?php echo htmlspecialchars($editEmp['Email'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label for="password">Password <?php echo $editEmp ? '(leave blank to keep current)' : ''; ?></label>
                <input type="password" id="password" name="password" <?php echo $editEmp ? '' : 'required'; ?>>
            </div>
            <div class="form-group">
                <label for="role">Role</label>
                <select id="role" name="role" required onchange="toggleRoleFields(this.value)">
                    <option value="">Select</option>
                    <option value="Driver" <?php echo ($editEmp && $editEmp['Role']=='Driver') ? 'selected' : ''; ?>>Driver</option>
                    <option value="Mechanic" <?php echo ($editEmp && $editEmp['Role']=='Mechanic') ? 'selected' : ''; ?>>Mechanic</option>
                    <option value="Manager" <?php echo ($editEmp && $editEmp['Role']=='Manager') ? 'selected' : ''; ?>>Manager</option>
                </select>
            </div>
            <div class="form-group" id="f_license" style="display:<?php echo ($editEmp && $editEmp['Role']=='Driver') ? '' : 'none'; ?>">
                <label for="license">License Number</label>
                <input type="text" id="license" name="license" value="<?php echo htmlspecialchars($editEmp['License'] ?? ''); ?>">
            </div>
            <div class="form-group" id="f_exp" style="display:<?php echo ($editEmp && $editEmp['Role']=='Mechanic') ? '' : 'none'; ?>">
                <label for="exp_years">Years of Experience</label>
                <input type="number" id="exp_years" name="exp_years" min="0" value="<?php echo $editEmp['Exp_Years'] ?? ''; ?>">
            </div>
            <div class="form-group" id="f_spec" style="display:<?php echo ($editEmp && $editEmp['Role']=='Mechanic') ? '' : 'none'; ?>">
                <label for="specialty">Specialty</label>
                <input type="text" id="specialty" name="specialty" value="<?php echo htmlspecialchars($editEmp['Specialty'] ?? ''); ?>">
            </div>
            <div class="form-group" id="f_dept" style="display:<?php echo ($editEmp && $editEmp['Role']=='Manager') ? '' : 'none'; ?>">
                <label for="dept">Department</label>
                <input type="text" id="dept" name="dept" value="<?php echo htmlspecialchars($editEmp['Dept'] ?? ''); ?>">
            </div>
        </div>
        <div class="form-actions">
            <?php if ($editEmp): ?><a href="employees.php" class="btn btn-outline" style="color:var(--text);border-color:var(--border)">Cancel</a><?php endif; ?>
            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> <?php echo $editEmp ? 'Update' : 'Add'; ?></button>
        </div>
    </form>
</div>

<div class="table-wrapper">
    <div class="table-header">
        <h3><i class="fas fa-list"></i> All Employees (<?php echo $employees->num_rows; ?>)</h3>
        <div class="search-box"><input type="text" id="tableSearch" placeholder="Search..."></div>
    </div>
    <?php if ($employees->num_rows > 0): ?>
    <table class="data-table">
        <thead><tr><th>ID</th><th>Name</th><th>Phone</th><th>Role</th><th>Details</th><th>Actions</th></tr></thead>
        <tbody>
        <?php while ($e = $employees->fetch_assoc()):
            $detail = '';
            if ($e['Role'] === 'Driver') $detail = 'License: ' . $e['License'];
            elseif ($e['Role'] === 'Mechanic') $detail = $e['Exp_Years'] . ' yrs — ' . $e['Specialty'];
            elseif ($e['Role'] === 'Manager') $detail = 'Dept: ' . $e['Dept'];
            $bc = ['Driver'=>'badge-blue','Mechanic'=>'badge-amber','Manager'=>'badge-purple'][$e['Role']] ?? 'badge-green';
        ?>
            <tr>
                <td><strong>#<?php echo $e['Emp_ID']; ?></strong></td>
                <td><?php echo htmlspecialchars($e['Name'] ?? '—'); ?></td>
                <td><?php echo htmlspecialchars($e['Phone']); ?></td>
                <td><span class="badge <?php echo $bc; ?>"><?php echo $e['Role']; ?></span></td>
                <td><?php echo htmlspecialchars($detail) ?: '—'; ?></td>
                <td class="actions">
                    <a href="employees.php?edit=<?php echo $e['Emp_ID']; ?>" class="btn btn-sm btn-primary"><i class="fas fa-edit"></i></a>
                    <button onclick="confirmDelete('employees.php?delete=<?php echo $e['Emp_ID']; ?>','Employee #<?php echo $e['Emp_ID']; ?>')" class="btn btn-sm btn-danger"><i class="fas fa-trash"></i></button>
                </td>
            </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
    <?php else: ?><div class="empty-state"><i class="fas fa-id-badge"></i><p>No employees found.</p></div><?php endif; ?>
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

<script>
function toggleRoleFields(role) {
    document.getElementById('f_license').style.display = role==='Driver' ? '' : 'none';
    document.getElementById('f_exp').style.display = role==='Mechanic' ? '' : 'none';
    document.getElementById('f_spec').style.display = role==='Mechanic' ? '' : 'none';
    document.getElementById('f_dept').style.display = role==='Manager' ? '' : 'none';
}
</script>

<?php closeConnection($conn); require_once 'includes/footer.php'; ?>
