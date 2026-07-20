<?php
session_start();

echo "<h2>Session Test</h2>";

echo "Session ID: " . session_id() . "<br>";

echo "<h3>Cookie Data:</h3>";
echo "<pre>";
print_r($_COOKIE);
echo "</pre>";

echo "<h3>Session Data:</h3>";
echo "<pre>";
print_r($_SESSION);
echo "</pre>";
?>