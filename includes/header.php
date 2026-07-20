<?php
if(session_status() === PHP_SESSION_NONE){
    session_start();
}

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/functions.php';

$prefix = $asset_prefix ?? '';
$unread = isset($_SESSION['user_id']) ? unread_count($conn, $_SESSION['user_id']) : 0;
$isAuthenticated = isset($_SESSION['role']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MT-Villa</title>
    <link rel="stylesheet" href="<?= $prefix ?>assets/css/style.css">
</head>

<body class="<?= $isAuthenticated ? 'has-sidebar' : '' ?>">

<header class="topbar <?= $isAuthenticated ? 'app-sidebar' : 'public-topbar' ?>">
    <div class="brand">
        <span class="brand-mark">MT</span>
        <div>
            <b>MT-Villa</b>
        </div>
    </div>

    <button class="menu-btn" onclick="toggleMenu()" aria-label="Open navigation">&#9776;</button>

    <nav id="navMenu">

        <?php if(!isset($_SESSION['role'])): ?>

            <a href="<?= $prefix ?>index.php">Home</a>
            <a href="<?= $prefix ?>login.php">Login</a>
            <a href="<?= $prefix ?>register.php">Register</a>

        <?php elseif($_SESSION['role'] === 'admin'): ?>

            <a href="<?= $prefix ?>admin/dashboard.php">Dashboard</a>
            <a href="<?= $prefix ?>notifications.php">Notifications (<?= $unread ?>)</a>
            <a href="<?= $prefix ?>admin/villas.php">Villas</a>
            <a href="<?= $prefix ?>admin/bookings.php">Bookings</a>
            <a href="<?= $prefix ?>admin/housekeeping_tasks.php">Housekeeping</a>
            <details class="nav-dropdown">
                <summary>Manage Account</summary>
                <div class="nav-dropdown__items">
                    <a href="<?= $prefix ?>admin/users.php">Customer Accounts</a>
                    <a href="<?= $prefix ?>admin/register_housekeeper.php">Register Housekeeper</a>
                </div>
            </details>
            <a href="<?= $prefix ?>profile.php">Profile</a>
            <a href="<?= $prefix ?>logout.php">Logout</a>

        <?php elseif($_SESSION['role'] === 'customer'): ?>

            <a href="<?= $prefix ?>customer/dashboard.php">Dashboard</a>
            <a href="<?= $prefix ?>notifications.php">Notifications (<?= $unread ?>)</a>
            <a href="<?= $prefix ?>customer/villas.php">Villas</a>
            <a href="<?= $prefix ?>customer/bookings.php">Bookings</a>
            <a href="<?= $prefix ?>customer/service_requests.php">Requests</a>
            <a href="<?= $prefix ?>profile.php">Profile</a>
            <a href="<?= $prefix ?>logout.php">Logout</a>

        <?php elseif($_SESSION['role'] === 'housekeeper'): ?>

            <a href="<?= $prefix ?>staff/dashboard.php">Dashboard</a>
            <a href="<?= $prefix ?>notifications.php">Notifications (<?= $unread ?>)</a>
            <a href="<?= $prefix ?>staff/tasks.php">Tasks</a>
            <a href="<?= $prefix ?>staff/history.php">History</a>
            <a href="<?= $prefix ?>profile.php">Profile</a>
            <a href="<?= $prefix ?>logout.php">Logout</a>

        <?php endif; ?>

    </nav>
</header>

<main>
