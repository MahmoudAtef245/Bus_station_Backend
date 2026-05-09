<?php
/**
 * Database Configuration & Connection
 * Bus Station Management System
 * 
 * Uses MySQLi for database operations.
 * Update credentials below to match your XAMPP setup.
 */

// Database credentials
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');           // Default XAMPP has no password
define('DB_NAME', 'bus_station_db');

/**
 * Get a MySQLi database connection
 * @return mysqli The database connection object
 */
function getConnection() {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }
    
    // Set charset to UTF-8
    $conn->set_charset("utf8mb4");
    
    return $conn;
}

/**
 * Close the database connection
 * @param mysqli $conn The connection to close
 */
function closeConnection($conn) {
    if ($conn) {
        $conn->close();
    }
}

/**
 * Sanitize user input to prevent SQL injection
 * @param mysqli $conn The database connection
 * @param string $input The input to sanitize
 * @return string The sanitized input
 */
function sanitize($conn, $input) {
    return $conn->real_escape_string(trim($input));
}

/**
 * Display a flash message (success or error)
 * @param string $type 'success' or 'error'
 * @param string $message The message text
 */
function setFlashMessage($type, $message) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

/**
 * Validate a redirect URL to prevent open redirect attacks.
 * Only allows relative paths within the application.
 * @param string $url The redirect URL to validate
 * @param string $default Fallback URL if invalid
 * @return string The safe redirect URL
 */
function safeRedirect($url, $default = 'index.php') {
    if (empty($url)) return $default;
    // Block absolute URLs, protocol-relative URLs, and anything with a colon (scheme)
    if (preg_match('#^https?://#i', $url) || preg_match('#^//#', $url) || strpos($url, ':') !== false) {
        return $default;
    }
    // Only allow simple relative paths (alphanumeric, underscore, dash, dot, slash, query string)
    if (!preg_match('#^[a-zA-Z0-9_\-./]+(\?[a-zA-Z0-9_\-=&%.]*)?$#', $url)) {
        return $default;
    }
    return $url;
}

/**
 * Generate a CSRF token and store it in the session
 * @return string The CSRF token
 */
function generateCsrfToken() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Validate a CSRF token from a form submission
 * @param string $token The token from the form
 * @return bool Whether the token is valid
 */
function validateCsrfToken($token) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Output a hidden CSRF token input field for forms
 */
function csrfField() {
    $token = generateCsrfToken();
    echo '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token) . '">';
}

/**
 * Get and clear the flash message
 * @return array|null The flash message array or null
 */
function getFlashMessage() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}
?>
