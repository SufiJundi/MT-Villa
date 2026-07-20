<?php
$host = "localhost";
$user = "root";
$password = "";
$database = "mt_villa";
$conn = new mysqli($host, $user, $password, $database);

if ($conn->connect_error) { 
  die("Database connection failed: " . $conn->connect_error); 
  }

$conn->set_charset("utf8mb4");

date_default_timezone_set("Asia/Kuala_Lumpur");

function clean($v){ 
  return htmlspecialchars(trim($v), ENT_QUOTES, 'UTF-8'); 
  }

