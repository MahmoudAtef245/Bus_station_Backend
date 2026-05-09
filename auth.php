<?php
/**
 * Authentication & Role-Based Access Control
 * 
 * Employee Roles & Permissions:
 *   Manager  → full access, main statistics dashboard
 *   Driver   → dispatch dashboard, manage schedules/tickets/routes
 *   Mechanic → fix dashboard, manage maintenance/buses
 * 
 * Non-Manager employees are redirected to their role-specific dashboard.
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ── Role → Dashboard mapping ──
define('ROLE_DASHBOARDS', [
    'Manager'  => 'index.php',
    'Driver'   => 'dashboard_driver.php',
    'Mechanic' => 'dashboard_mechanic.php',
]);

// ── Permission map: role → allowed pages/actions ──
define('ROLE_PERMISSIONS', [
    'Manager' => 'all',
    'Driver'  => [
        'view'   => ['stations','routes','buses','schedules','passengers','payments'],
        'manage' => [],
        'dashboard' => 'dashboard_driver',
    ],
    'Mechanic' => [
        'view'   => ['stations','routes','buses','schedules','maintenance'],
        'manage' => ['maintenance','buses'],
        'dashboard' => 'dashboard_mechanic',
    ],
]);

// Pages that are each role's own dashboard (no restriction on self)
define('DASHBOARD_PAGES', ['index', 'dashboard_driver', 'dashboard_mechanic']);

// ── Identity helpers ──
function isLoggedIn() {
    return isset($_SESSION['passenger_id']) || isset($_SESSION['emp_id']);
}
function isEmployee() {
    return isset($_SESSION['emp_id']);
}
function isPassenger() {
    return isset($_SESSION['passenger_id']);
}
function getEmployeeRole() {
    return $_SESSION['role'] ?? '';
}
function getSessionName() {
    return $_SESSION['name'] ?? 'User';
}

/**
 * Can this role access the main statistics dashboard (index.php)?
 */
function canAccessMainDashboard() {
    $role = getEmployeeRole();
    return $role === 'Manager';
}

/**
 * Get the correct dashboard URL for the current employee role.
 */
function getDashboardUrl() {
    $role = getEmployeeRole();
    return ROLE_DASHBOARDS[$role] ?? 'index.php';
}

/**
 * Get the page name of the employee's own dashboard (without .php).
 */
function getOwnDashboardPage() {
    $role = getEmployeeRole();
    $perms = ROLE_PERMISSIONS[$role] ?? [];
    if ($perms === 'all') return 'index';
    return $perms['dashboard'] ?? 'index';
}

// ── Permission checks ──

function canView($page) {
    if (!isEmployee()) return false;
    $role = getEmployeeRole();
    $perms = ROLE_PERMISSIONS[$role] ?? [];
    if ($perms === 'all') return true;
    // Employees can always view their own dashboard page
    $ownDash = $perms['dashboard'] ?? '';
    if ($page === $ownDash) return true;
    return in_array($page, $perms['view'] ?? []);
}

function canManage($page) {
    if (!isEmployee()) return false;
    $role = getEmployeeRole();
    $perms = ROLE_PERMISSIONS[$role] ?? [];
    if ($perms === 'all') return true;
    return in_array($page, $perms['manage'] ?? []);
}

// ── Guards ──

function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: login.php");
        exit;
    }
}

function requireEmployee() {
    if (!isEmployee()) {
        if (session_status() === PHP_SESSION_NONE) session_start();
        $_SESSION['flash'] = ['type' => 'error', 'message' => 'Access denied. Employees only.'];
        header("Location: index.php");
        exit;
    }
}

function requireViewAccess($page) {
    requireEmployee();
    if (!canView($page)) {
        $url = getDashboardUrl();
        $_SESSION['flash'] = ['type' => 'error', 'message' => 'You do not have permission to access this page.'];
        header("Location: $url");
        exit;
    }
}

function requireManageAccess($page) {
    requireEmployee();
    if (!canManage($page)) {
        $url = getDashboardUrl();
        $_SESSION['flash'] = ['type' => 'error', 'message' => 'You do not have permission to perform this action.'];
        header("Location: $url");
        exit;
    }
}

/**
 * Redirect employee to their own dashboard if they don't belong on this page.
 * Call this on dashboard pages (index, dashboard_driver, dashboard_mechanic).
 */
function enforceOwnDashboard($thisPage) {
    if (!isEmployee()) return; // passengers/guests can see index.php
    $own = getOwnDashboardPage();
    if ($thisPage !== $own) {
        $url = getDashboardUrl();
        $_SESSION['flash'] = ['type' => 'error', 'message' => 'Redirected to your dashboard.'];
        header("Location: $url");
        exit;
    }
}
?>
