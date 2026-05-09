<?php
$pageTitle = 'Employee Portal';
require_once 'config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (isset($_SESSION['passenger_id']) || isset($_SESSION['emp_id'])) {
    header("Location: index.php");
    exit;
}

$conn = getConnection();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid form submission. Please try again.';
    }
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email))    $errors[] = 'Employee email is required.';
    if (empty($password))  $errors[] = 'Password is required.';
    if ($email && !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email format.';

    if (empty($errors)) {
        $stmt = $conn->prepare("SELECT Emp_ID, Password, Role, Phone FROM Employee WHERE Email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $emp = $result->fetch_assoc();
            if (password_verify($password, $emp['Password'])) {
                $_SESSION['emp_id'] = $emp['Emp_ID'];
                $_SESSION['name']   = $emp['Role'] . ' #' . $emp['Emp_ID'];
                $_SESSION['role']   = $emp['Role'];
                setFlashMessage('success', 'Welcome, ' . $emp['Role'] . ' #' . $emp['Emp_ID'] . '!');
                // Redirect to role-specific dashboard
                $dashboards = ['Manager' => 'index.php', 'Driver' => 'dashboard_driver.php', 'Mechanic' => 'dashboard_mechanic.php'];
                $dest = $dashboards[$emp['Role']] ?? 'index.php';
                header("Location: $dest");
                exit;
            }
        }
        $errors[] = 'Invalid credentials. Access denied.';
        $stmt->close();
    }
}

require_once 'includes/header.php';
?>

<section class="auth-section">
    <div class="auth-card auth-card-employee">
        <div class="auth-header">
            <div class="auth-icon employee-icon"><i class="fas fa-shield-alt"></i></div>
            <h2>Employee Portal</h2>
            <p>Authorized personnel only</p>
        </div>

        <?php if (!empty($errors)): ?>
        <div class="auth-errors">
            <?php foreach ($errors as $err): ?>
                <div class="auth-error-item"><i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($err); ?></div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <form method="POST" action="employee_login.php" id="empLoginForm">
            <?php csrfField(); ?>
            <div class="auth-field">
                <label for="email"><i class="fas fa-id-badge"></i> Employee Email</label>
                <input type="email" id="email" name="email" required
                       placeholder="emp1@transithub.com"
                       value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
            </div>
            <div class="auth-field">
                <label for="password"><i class="fas fa-lock"></i> Password</label>
                <input type="password" id="password" name="password" required
                       placeholder="••••••••">
            </div>
            <button type="submit" class="btn btn-primary auth-submit" id="empLoginBtn">
                <i class="fas fa-sign-in-alt"></i> Access Dashboard
            </button>
        </form>

        <div class="auth-footer">
            <p class="auth-notice"><i class="fas fa-info-circle"></i> This portal is for TransitHub employees only. If you are a passenger, please use the <a href="login.php">passenger login</a>.</p>
        </div>
    </div>
</section>

<?php
closeConnection($conn);
require_once 'includes/footer.php';
?>
