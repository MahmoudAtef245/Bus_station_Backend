<?php
session_start();
$isEmp = isset($_SESSION['emp_id']);
session_unset();
session_destroy();
session_start();
$_SESSION['flash'] = ['type' => 'success', 'message' => 'You have been successfully logged out.'];
if ($isEmp) {
    header("Location: employee_login.php");
} else {
    header("Location: login.php");
}
exit;
?>
