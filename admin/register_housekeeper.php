<?php
session_start();

$asset_prefix = '../';

include '../config.php';
include '../includes/functions.php';

require_role('admin');

$msg = $_GET['message'] ?? '';

$staff = $conn->query("SELECT * FROM users WHERE role='housekeeper' ORDER BY created_at DESC");

include '../includes/header.php';
?>

<div class="wrapper">
    <div class="page-title">
        <div>
            <h1>Housekeeper List</h1>
            <p class="small">View all registered housekeeper accounts.</p>
        </div>
        <a class="btn" href="add_housekeeper.php">Register Housekeeper</a>
    </div>

    <?php if ($msg): ?>
        <div class="success"><?= htmlspecialchars($msg) ?></div>
    <?php endif; ?>

    <div class="card table-wrap">
        <table>
            <tr>
                <th>Name</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Date of Birth</th>
            </tr>
            <?php while ($housekeeper = $staff->fetch_assoc()): ?>
                <tr>
                    <td><?= htmlspecialchars($housekeeper['full_name']) ?></td>
                    <td><?= htmlspecialchars($housekeeper['email']) ?></td>
                    <td><?= htmlspecialchars($housekeeper['phone_number']) ?></td>
                    <td><?= $housekeeper['DOB'] ? htmlspecialchars(date('d M Y', strtotime($housekeeper['DOB']))) : 'Not recorded' ?></td>
                </tr>
            <?php endwhile; ?>
        </table>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
