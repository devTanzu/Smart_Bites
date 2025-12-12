<?php
session_start();
unset($_SESSION['db_initialized']);
require_once 'config.php';
echo "Database reinitialized successfully!";
?>