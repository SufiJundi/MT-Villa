<?php
include 'config.php';

$result = $conn->query("SELECT DATABASE() AS db");
$row = $result->fetch_assoc();

echo "Connected database: " . $row['db'];