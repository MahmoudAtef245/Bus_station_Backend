<?php
$pageTitle = 'Register';
require_once 'config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (isset($_SESSION['passenger_id']) || isset($_SESSION['emp_id'])) {
    header("Location: index.php");
    exit;
}

$conn = getConnection();
$fieldErrors = []; // keyed by field name
$old = [];
$redirect = safeRedirect($_GET['redirect'] ?? $_POST['redirect'] ?? '', '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $fieldErrors['_global'] = 'Invalid form submission. Please try again.';
    }
    $redirect  = safeRedirect($_POST['redirect'] ?? '', '');
    $first     = trim($_POST['first_name'] ?? '');
    $last      = trim($_POST['last_name']  ?? '');
    $username  = trim($_POST['username']   ?? '');
    $email     = trim($_POST['email']      ?? '');
    $phone     = trim($_POST['phone']      ?? '');
    $gender    = $_POST['gender']          ?? '';
    $nid       = trim($_POST['national_id']?? '');
    $pass      = $_POST['password']        ?? '';
    $pass2     = $_POST['password_confirm']?? '';

    $old = $_POST;

    // ── First Name ──
    if (empty($first)) {
        $fieldErrors['first_name'] = 'First name is required.';
    } elseif (!preg_match('/^[\p{L}\s\-\']+$/u', $first)) {
        $fieldErrors['first_name'] = 'First name must contain only letters.';
    }

    // ── Last Name ──
    if (empty($last)) {
        $fieldErrors['last_name'] = 'Last name is required.';
    } elseif (!preg_match('/^[\p{L}\s\-\']+$/u', $last)) {
        $fieldErrors['last_name'] = 'Last name must contain only letters.';
    }

    // ── Username ──
    if (empty($username)) {
        $fieldErrors['username'] = 'Username is required.';
    } elseif (strlen($username) < 3) {
        $fieldErrors['username'] = 'Username must be at least 3 characters.';
    } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
        $fieldErrors['username'] = 'Username can only contain letters, numbers, and underscores.';
    }

    // ── Email ──
    if (empty($email)) {
        $fieldErrors['email'] = 'Email is required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $fieldErrors['email'] = 'Please enter a valid email address.';
    }

    // ── Phone ──
    if (empty($phone)) {
        $fieldErrors['phone'] = 'Phone number is required.';
    } elseif (!preg_match('/^\d+$/', $phone)) {
        $fieldErrors['phone'] = 'Phone number must contain only numbers.';
    } elseif (strlen($phone) !== 11) {
        $fieldErrors['phone'] = 'Phone number must be exactly 11 digits.';
    }

    // ── Gender ──
    if (empty($gender)) {
        $fieldErrors['gender'] = 'Please select a gender.';
    }

    // ── National ID ──
    if (empty($nid)) {
        $fieldErrors['national_id'] = 'National ID is required.';
    } elseif (!preg_match('/^\d+$/', $nid)) {
        $fieldErrors['national_id'] = 'National ID must contain only numbers.';
    } elseif (strlen($nid) !== 14) {
        $fieldErrors['national_id'] = 'National ID must be exactly 14 digits.';
    }

    // ── Password ──
    if (empty($pass)) {
        $fieldErrors['password'] = 'Password is required.';
    } elseif (strlen($pass) < 8) {
        $fieldErrors['password'] = 'Password must be at least 8 characters.';
    }

    // ── Confirm Password ──
    if ($pass !== $pass2) {
        $fieldErrors['password_confirm'] = 'Passwords do not match.';
    }

    // ── Uniqueness checks (only if no field errors so far) ──
    if (empty($fieldErrors)) {
        // Duplicate email
        $chk = $conn->prepare("SELECT Passenger_ID FROM Passenger WHERE Email = ?");
        $chk->bind_param("s", $email);
        $chk->execute();
        if ($chk->get_result()->num_rows > 0) {
            $fieldErrors['email'] = 'An account with this email already exists.';
        }
        $chk->close();

        // Duplicate username
        $chk2 = $conn->prepare("SELECT Passenger_ID FROM Passenger WHERE Username = ?");
        $chk2->bind_param("s", $username);
        $chk2->execute();
        if ($chk2->get_result()->num_rows > 0) {
            $fieldErrors['username'] = 'This username is already taken.';
        }
        $chk2->close();

        // Duplicate National ID
        $chk3 = $conn->prepare("SELECT Passenger_ID FROM Passenger WHERE National_ID = ?");
        $chk3->bind_param("s", $nid);
        $chk3->execute();
        if ($chk3->get_result()->num_rows > 0) {
            $fieldErrors['national_id'] = 'This National ID is already registered.';
        }
        $chk3->close();
    }

    // ── Insert if no errors ──
    if (empty($fieldErrors)) {
        $newId = $conn->query("SELECT COALESCE(MAX(Passenger_ID),0)+1 as nid FROM Passenger")->fetch_assoc()['nid'];
        $hashed = password_hash($pass, PASSWORD_DEFAULT);

        $stmt = $conn->prepare("INSERT INTO Passenger (Passenger_ID, First_Name, Last_Name, Username, Phone, Email, Password, Gender, National_ID) VALUES (?,?,?,?,?,?,?,?,?)");
        $stmt->bind_param("issssssss", $newId, $first, $last, $username, $phone, $email, $hashed, $gender, $nid);

        if ($stmt->execute()) {
            $regStmt = $conn->prepare("INSERT INTO Regular (Passenger_ID, Loyalty_Pts) VALUES (?, 0)");
            $regStmt->bind_param("i", $newId); $regStmt->execute(); $regStmt->close();
            $_SESSION['passenger_id'] = $newId;
            $_SESSION['name'] = $first;
            setFlashMessage('success', "Welcome, $first! Your account has been created successfully.");
            $dest = !empty($redirect) ? $redirect : 'index.php';
            header("Location: " . $dest);
            exit;
        } else {
            $fieldErrors['_global'] = 'Registration failed: ' . $stmt->error;
        }
        $stmt->close();
    }
}

// Helper: output field error HTML
function fieldError($name, $errors) {
    if (isset($errors[$name])) {
        return '<div class="field-error"><i class="fas fa-exclamation-circle"></i> ' . htmlspecialchars($errors[$name]) . '</div>';
    }
    return '';
}
function fieldClass($name, $errors, $old) {
    if (isset($errors[$name])) return ' field-invalid';
    if (!empty($old) && !isset($errors[$name]) && isset($old[$name]) && $old[$name] !== '') return ' field-valid';
    return '';
}

require_once 'includes/header.php';
?>

<section class="auth-section">
    <div class="auth-card auth-card-wide">
        <div class="auth-header">
            <div class="auth-icon"><i class="fas fa-user-plus"></i></div>
            <h2>Create Account</h2>
            <p>Join TransitHub and start booking tickets today</p>
        </div>

        <?php if (isset($fieldErrors['_global'])): ?>
        <div class="auth-errors">
            <div class="auth-error-item"><i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($fieldErrors['_global']); ?></div>
        </div>
        <?php endif; ?>

        <form method="POST" action="register.php" id="registerForm" novalidate>
            <?php csrfField(); ?>
            <input type="hidden" name="redirect" value="<?php echo htmlspecialchars($redirect); ?>">
            <div class="form-grid">
                <!-- First Name -->
                <div class="auth-field<?php echo fieldClass('first_name', $fieldErrors, $old); ?>">
                    <label for="first_name"><i class="fas fa-user"></i> First Name</label>
                    <input type="text" id="first_name" name="first_name" required
                           value="<?php echo htmlspecialchars($old['first_name'] ?? ''); ?>"
                           placeholder="Ahmed" data-rule="name">
                    <?php echo fieldError('first_name', $fieldErrors); ?>
                    <div class="field-error js-error" id="err_first_name"></div>
                </div>
                <!-- Last Name -->
                <div class="auth-field<?php echo fieldClass('last_name', $fieldErrors, $old); ?>">
                    <label for="last_name"><i class="fas fa-user"></i> Last Name</label>
                    <input type="text" id="last_name" name="last_name" required
                           value="<?php echo htmlspecialchars($old['last_name'] ?? ''); ?>"
                           placeholder="Hassan" data-rule="name">
                    <?php echo fieldError('last_name', $fieldErrors); ?>
                    <div class="field-error js-error" id="err_last_name"></div>
                </div>
                <!-- Username -->
                <div class="auth-field<?php echo fieldClass('username', $fieldErrors, $old); ?>">
                    <label for="username"><i class="fas fa-at"></i> Username</label>
                    <input type="text" id="username" name="username" required
                           value="<?php echo htmlspecialchars($old['username'] ?? ''); ?>"
                           placeholder="ahmed_h" data-rule="username">
                    <?php echo fieldError('username', $fieldErrors); ?>
                    <div class="field-error js-error" id="err_username"></div>
                </div>
                <!-- Email -->
                <div class="auth-field<?php echo fieldClass('email', $fieldErrors, $old); ?>">
                    <label for="email"><i class="fas fa-envelope"></i> Email Address</label>
                    <input type="email" id="email" name="email" required
                           value="<?php echo htmlspecialchars($old['email'] ?? ''); ?>"
                           placeholder="you@example.com" data-rule="email">
                    <?php echo fieldError('email', $fieldErrors); ?>
                    <div class="field-error js-error" id="err_email"></div>
                </div>
                <!-- Phone -->
                <div class="auth-field<?php echo fieldClass('phone', $fieldErrors, $old); ?>">
                    <label for="phone"><i class="fas fa-phone"></i> Phone Number</label>
                    <input type="text" id="phone" name="phone" required
                           value="<?php echo htmlspecialchars($old['phone'] ?? ''); ?>"
                           placeholder="01012345678" maxlength="11" data-rule="phone">
                    <span class="field-hint">Numbers only, exactly 11 digits</span>
                    <?php echo fieldError('phone', $fieldErrors); ?>
                    <div class="field-error js-error" id="err_phone"></div>
                </div>
                <!-- Gender -->
                <div class="auth-field<?php echo fieldClass('gender', $fieldErrors, $old); ?>">
                    <label for="gender"><i class="fas fa-venus-mars"></i> Gender</label>
                    <select id="gender" name="gender" required data-rule="required">
                        <option value="">Select gender</option>
                        <option value="Male"   <?php echo ($old['gender'] ?? '') === 'Male'   ? 'selected' : ''; ?>>Male</option>
                        <option value="Female" <?php echo ($old['gender'] ?? '') === 'Female' ? 'selected' : ''; ?>>Female</option>
                    </select>
                    <?php echo fieldError('gender', $fieldErrors); ?>
                    <div class="field-error js-error" id="err_gender"></div>
                </div>
                <!-- National ID -->
                <div class="auth-field auth-field-full<?php echo fieldClass('national_id', $fieldErrors, $old); ?>">
                    <label for="national_id"><i class="fas fa-id-card"></i> National ID</label>
                    <input type="text" id="national_id" name="national_id" required
                           value="<?php echo htmlspecialchars($old['national_id'] ?? ''); ?>"
                           placeholder="12345678901234" maxlength="14" data-rule="nid">
                    <span class="field-hint">Numbers only, exactly 14 digits</span>
                    <?php echo fieldError('national_id', $fieldErrors); ?>
                    <div class="field-error js-error" id="err_national_id"></div>
                </div>
                <!-- Password -->
                <div class="auth-field<?php echo fieldClass('password', $fieldErrors, $old); ?>">
                    <label for="password"><i class="fas fa-lock"></i> Password</label>
                    <input type="password" id="password" name="password" required
                           placeholder="At least 8 characters" minlength="8" data-rule="password">
                    <div class="password-strength" id="pwStrength"></div>
                    <?php echo fieldError('password', $fieldErrors); ?>
                    <div class="field-error js-error" id="err_password"></div>
                </div>
                <!-- Confirm Password -->
                <div class="auth-field<?php echo fieldClass('password_confirm', $fieldErrors, $old); ?>">
                    <label for="password_confirm"><i class="fas fa-lock"></i> Confirm Password</label>
                    <input type="password" id="password_confirm" name="password_confirm" required
                           placeholder="Re-enter your password" data-rule="password_confirm">
                    <?php echo fieldError('password_confirm', $fieldErrors); ?>
                    <div class="field-error js-error" id="err_password_confirm"></div>
                </div>
            </div>

            <button type="submit" class="btn btn-primary auth-submit" id="registerBtn">
                <i class="fas fa-user-plus"></i> Create Account
            </button>
        </form>

        <div class="auth-footer">
            <p>Already have an account? <a href="login.php<?php echo !empty($redirect) ? '?redirect=' . urlencode($redirect) : ''; ?>">Sign In</a></p>
        </div>
    </div>
</section>

<!-- ============ FRONTEND VALIDATION ============ -->
<script>
(function() {
    const form = document.getElementById('registerForm');
    if (!form) return;

    // Validation rules
    const rules = {
        name: (v) => {
            if (!v.trim()) return 'This field is required.';
            if (!/^[A-Za-z\u00C0-\u024F\s\-']+$/.test(v)) return 'Must contain only letters (no numbers or symbols).';
            return '';
        },
        username: (v) => {
            if (!v.trim()) return 'Username is required.';
            if (v.length < 3) return 'Username must be at least 3 characters.';
            if (!/^[a-zA-Z0-9_]+$/.test(v)) return 'Only letters, numbers, and underscores allowed.';
            return '';
        },
        email: (v) => {
            if (!v.trim()) return 'Email is required.';
            if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v)) return 'Please enter a valid email address.';
            return '';
        },
        phone: (v) => {
            if (!v.trim()) return 'Phone number is required.';
            if (!/^\d+$/.test(v)) return 'Phone number must contain only numbers.';
            if (v.length !== 11) return 'Phone number must be exactly 11 digits.';
            return '';
        },
        nid: (v) => {
            if (!v.trim()) return 'National ID is required.';
            if (!/^\d+$/.test(v)) return 'National ID must contain only numbers.';
            if (v.length !== 14) return 'National ID must be exactly 14 digits (' + v.length + '/14).';
            return '';
        },
        password: (v) => {
            if (!v) return 'Password is required.';
            if (v.length < 8) return 'Password must be at least 8 characters (' + v.length + '/8).';
            return '';
        },
        password_confirm: (v) => {
            const pw = document.getElementById('password').value;
            if (!v) return 'Please confirm your password.';
            if (v !== pw) return 'Passwords do not match.';
            return '';
        },
        required: (v) => {
            if (!v) return 'This field is required.';
            return '';
        }
    };

    // Validate a single field
    function validateField(input) {
        const rule = input.dataset.rule;
        if (!rule || !rules[rule]) return true;

        const errDiv = document.getElementById('err_' + input.name);
        const parent = input.closest('.auth-field');
        const error = rules[rule](input.value);

        if (error) {
            if (errDiv) { errDiv.innerHTML = '<i class="fas fa-exclamation-circle"></i> ' + error; errDiv.style.display = 'flex'; }
            if (parent) { parent.classList.add('field-invalid'); parent.classList.remove('field-valid'); }
            return false;
        } else {
            if (errDiv) { errDiv.textContent = ''; errDiv.style.display = 'none'; }
            if (parent && input.value.trim()) { parent.classList.add('field-valid'); parent.classList.remove('field-invalid'); }
            return true;
        }
    }

    // Password strength indicator
    const pwInput = document.getElementById('password');
    const pwBar = document.getElementById('pwStrength');
    if (pwInput && pwBar) {
        pwInput.addEventListener('input', function() {
            const v = this.value;
            let strength = 0;
            if (v.length >= 8) strength++;
            if (v.length >= 12) strength++;
            if (/[A-Z]/.test(v)) strength++;
            if (/[0-9]/.test(v)) strength++;
            if (/[^A-Za-z0-9]/.test(v)) strength++;

            const labels = ['', 'Weak', 'Fair', 'Good', 'Strong', 'Excellent'];
            const colors = ['', '#ef4444', '#f59e0b', '#3b82f6', '#10b981', '#059669'];
            const pct = Math.min(strength / 5 * 100, 100);

            pwBar.innerHTML = v.length > 0 ?
                '<div class="pw-bar"><div class="pw-bar-fill" style="width:' + pct + '%;background:' + colors[strength] + '"></div></div><span class="pw-label" style="color:' + colors[strength] + '">' + labels[strength] + '</span>' : '';
        });
    }

    // Block non-numeric input for phone and NID
    document.querySelectorAll('[data-rule="phone"], [data-rule="nid"]').forEach(function(inp) {
        inp.addEventListener('keypress', function(e) {
            if (!/\d/.test(e.key) && e.key !== 'Backspace' && e.key !== 'Tab' && e.key !== 'Delete') {
                e.preventDefault();
            }
        });
        inp.addEventListener('paste', function(e) {
            const paste = (e.clipboardData || window.clipboardData).getData('text');
            if (!/^\d+$/.test(paste)) e.preventDefault();
        });
    });

    // Block numbers/symbols in name fields
    document.querySelectorAll('[data-rule="name"]').forEach(function(inp) {
        inp.addEventListener('keypress', function(e) {
            if (/\d/.test(e.key)) e.preventDefault();
        });
    });

    // Live validation on blur
    form.querySelectorAll('input, select').forEach(function(inp) {
        inp.addEventListener('blur', function() { validateField(this); });
        inp.addEventListener('input', function() {
            // Clear error on input if field was previously invalid
            if (this.closest('.auth-field').classList.contains('field-invalid')) {
                validateField(this);
            }
        });
    });

    // Validate all on submit
    form.addEventListener('submit', function(e) {
        let valid = true;
        form.querySelectorAll('input[data-rule], select[data-rule]').forEach(function(inp) {
            if (!validateField(inp)) valid = false;
        });
        if (!valid) {
            e.preventDefault();
            // Scroll to first error
            const firstErr = form.querySelector('.field-invalid');
            if (firstErr) firstErr.scrollIntoView({ behavior: 'smooth', block: 'center' });
        } else {
            // Disable button to prevent double submit
            const btn = document.getElementById('registerBtn');
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Creating Account...';
        }
    });
})();
</script>

<?php
closeConnection($conn);
require_once 'includes/footer.php';
?>
