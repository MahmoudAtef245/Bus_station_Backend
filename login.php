<?php
$pageTitle = 'Sign In';
require_once 'config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Already logged in → go to redirect target or home
if (isset($_SESSION['passenger_id']) || isset($_SESSION['emp_id'])) {
    $redirect = safeRedirect($_GET['redirect'] ?? $_POST['redirect'] ?? '');
    header("Location: " . $redirect);
    exit;
}

$conn = getConnection();
$errors = [];

// Capture redirect parameter (e.g. from tickets.php)
$redirect = safeRedirect($_GET['redirect'] ?? $_POST['redirect'] ?? '', '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid form submission. Please try again.';
    }
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $redirect = safeRedirect($_POST['redirect'] ?? '', '');

    // Validate inputs
    if (empty($email))    $errors[] = 'Email is required.';
    if (empty($password))  $errors[] = 'Password is required.';
    if ($email && !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email format.';

    if (empty($errors)) {
        $stmt = $conn->prepare("SELECT Passenger_ID, Password, First_Name FROM Passenger WHERE Email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            if (password_verify($password, $user['Password'])) {
                $_SESSION['passenger_id'] = $user['Passenger_ID'];
                $_SESSION['name'] = $user['First_Name'];
                setFlashMessage('success', 'Welcome back, ' . $user['First_Name'] . '!');
                // Redirect to original page or home
                $dest = !empty($redirect) ? $redirect : 'index.php';
                header("Location: " . $dest);
                exit;
            }
        }
        $errors[] = 'Invalid email or password.';
        $stmt->close();
    }
}

require_once 'includes/header.php';
?>

<section class="auth-section">
    <div class="auth-card">
        <!-- Header -->
        <div class="auth-header">
            <div class="auth-icon"><i class="fas fa-user-circle"></i></div>
            <h2>Welcome Back</h2>
            <p>Sign in to your passenger account</p>
        </div>

        <!-- Redirect notice -->
        <?php if (!empty($redirect) && empty($errors)): ?>
        <div class="auth-info-banner">
            <i class="fas fa-info-circle"></i> Please login first to continue booking.
        </div>
        <?php endif; ?>

        <!-- Errors -->
        <?php if (!empty($errors)): ?>
        <div class="auth-errors">
            <?php foreach ($errors as $err): ?>
                <div class="auth-error-item"><i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($err); ?></div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <!-- Login form -->
        <form method="POST" action="login.php" id="loginForm">
            <?php csrfField(); ?>
            <!-- Preserve redirect target through the form -->
            <input type="hidden" name="redirect" value="<?php echo htmlspecialchars($redirect); ?>">
            <div class="auth-field">
                <label for="email"><i class="fas fa-envelope"></i> Email Address</label>
                <input type="email" id="email" name="email" required placeholder="you@example.com"
                       value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
            </div>
            <div class="auth-field">
                <label for="password"><i class="fas fa-lock"></i> Password</label>
                <input type="password" id="password" name="password" required placeholder="••••••••">
            </div>
            <button type="submit" class="btn btn-primary auth-submit" id="loginBtn">
                <i class="fas fa-sign-in-alt"></i> Sign In
            </button>
        </form>

        <!-- Register link -->
        <div class="auth-footer">
            <div class="auth-divider"><span>Are you new here?</span></div>
            <a href="register.php<?php echo !empty($redirect) ? '?redirect=' . urlencode($redirect) : ''; ?>" class="btn btn-outline auth-register-btn">
                <i class="fas fa-user-plus"></i> Create an Account
            </a>
        </div>
    </div>
</section>

<?php
closeConnection($conn);
require_once 'includes/footer.php';
?>
