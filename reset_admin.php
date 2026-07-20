<?php
include 'config.php';

$name = "MT-Villa Owner";
$email = "owner@admin.com";
$password = password_hash("Admin@123", PASSWORD_DEFAULT);
$phone = "60123456789";
$birthDate = '1991-01-01';
$role = "admin";

$stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $update = $conn->prepare("UPDATE users SET full_name=?, password=?, phone_number=?, DOB=?, role=? WHERE email=?");
    $update->bind_param("ssssss", $name, $password, $phone, $birthDate, $role, $email);
    
    if ($update->execute()) {
        echo "Admin account reset successfully.<br>";
        echo "Email: owner@admin.com<br>";
        echo "Password: Admin@123<br>";
        echo "Role: admin";
    } else {
        echo "Failed to update admin.";
    }
} else {
    $insert = $conn->prepare("INSERT INTO users(full_name, email, password, phone_number, DOB, role) VALUES (?, ?, ?, ?, ?, ?)");
    $insert->bind_param("ssssss", $name, $email, $password, $phone, $birthDate, $role);

    if ($insert->execute()) {
        echo "Admin account created successfully.<br>";
        echo "Email: owner@admin.com<br>";
        echo "Password: Admin@123<br>";
        echo "Role: admin";
    } else {
        echo "Failed to create admin.";
    }
}
?>
