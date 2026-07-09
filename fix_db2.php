<?php
require 'config.php';
$pdo->exec("UPDATE items_reports SET status = 'open' WHERE status = ''");
echo "Fixed empty status!";
?>
