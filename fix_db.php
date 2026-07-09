<?php
require_once 'config.php';
$pdo->exec("UPDATE items_reports SET status = 'open' WHERE status = 'active'");
echo "Fixed!";
?>
