<?php

function is_logged_in() {
    return isset($_SESSION['user_id']);
}

function require_role($role) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (!isset($_SESSION['user_id']) || !isset($_SESSION['role'])) {
        header('Location: ../login.php');
        exit();
    }

    if (trim($_SESSION['role']) !== $role) {
        header('Location: ../login.php');
        exit();
    }
}

function password_is_valid($password) {
    $pattern = '/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[~!?@#$%^&*_\-+()\[\]{}><\/\\|"\'.\,\:;])[A-Za-z\d~!?@#$%^&*_\-+()\[\]{}><\/\\|"\'.\,\:;]{8,}$/';
    return preg_match($pattern, $password);
}

function birth_date_is_valid($birthDate) {
    $date = DateTime::createFromFormat('Y-m-d', $birthDate);
    return $date && $date->format('Y-m-d') === $birthDate && $birthDate <= date('Y-m-d');
}

function add_notification($conn, $userId, $title, $message, $type = 'system', $channel = 'system') {
    $stmt = $conn->prepare('INSERT INTO notifications(user_id,title,message,type,channel) VALUES(?,?,?,?,?)');
    $stmt->bind_param('issss', $userId, $title, $message, $type, $channel);
    return $stmt->execute();
}

function unread_count($conn, $userId) {
    $stmt = $conn->prepare("SELECT COUNT(*) total FROM notifications WHERE user_id=? AND status='unread'");
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc()['total'] ?? 0;
}

function mark_read($conn, $userId) {
    $stmt = $conn->prepare("UPDATE notifications SET status='read' WHERE user_id=?");
    $stmt->bind_param('i', $userId);
    $stmt->execute();
}

function status_badge($status) {
    $escapedStatus = htmlspecialchars($status);
    $label = ucfirst(str_replace('_', ' ', $escapedStatus));
    return "<span class='badge badge-$escapedStatus'>$label</span>";
}

function calculate_total($checkIn, $checkOut, $price) {
    $startDate = new DateTime($checkIn);
    $endDate = new DateTime($checkOut);
    $days = $startDate->diff($endDate)->days;

    if ($days < 1) {
        $days = 1;
    }

    return $days * $price;
}

function booking_overlap($conn, $villaId, $checkIn, $checkOut) {
    $stmt = $conn->prepare("SELECT COUNT(*) total FROM bookings WHERE villa_id=? AND status IN('pending','confirmed') AND NOT(check_out<=? OR check_in>=?)");
    $stmt->bind_param('iss', $villaId, $checkIn, $checkOut);
    $stmt->execute();
    return ($stmt->get_result()->fetch_assoc()['total'] ?? 0) > 0;
}
?>
