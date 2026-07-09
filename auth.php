<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

require_once 'config.php';
$stmtAuth = $pdo->prepare("SELECT status, role FROM users WHERE id = ?");
$stmtAuth->execute([$_SESSION['user_id']]);
$authUser = $stmtAuth->fetch();

if (!$authUser || $authUser['status'] === 'blocked') {
    session_destroy();
    header("Location: login.php?msg=blocked");
    exit;
}

$_SESSION['role'] = $authUser['role'];

?>
