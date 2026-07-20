<?php
session_start();

$asset_prefix = '../';

include '../config.php';
include '../includes/functions.php';

require_role('admin');

$msg = '';

if (isset($_GET['delete'])) {
    $id = (int) $_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM users WHERE user_id=? AND role='customer'");
    $stmt->bind_param('i', $id);
    $msg = $stmt->execute() ? 'Customer deleted.' : 'Failed.';
}

$users = $conn->query("SELECT * FROM users WHERE role='customer' ORDER BY created_at DESC");

include '../includes/header.php';
?>

<div class="wrapper">
    <div class="page-title"><h1>Manage Customer Accounts</h1></div>

    <?php if ($msg): ?>
        <div class="success"><?= $msg ?></div>
    <?php endif; ?>

    <div class="card table-wrap">
        <table>
            <tr>
                <th>Name</th>
                <th>Email</th>
                <th>Phone</th>
                <th>Date of Birth</th>
                <th>Action</th>
            </tr>
            <?php while ($user = $users->fetch_assoc()): ?>
                <tr>
                    <td><?= htmlspecialchars($user['full_name']) ?></td>
                    <td><?= htmlspecialchars($user['email']) ?></td>
                    <td><?= htmlspecialchars($user['phone_number']) ?></td>
                    <td><?= $user['DOB'] ? htmlspecialchars(date('d M Y', strtotime($user['DOB']))) : 'Not recorded' ?></td>
                    <td><a class="btn btn-danger" onclick="return confirmAction('Delete customer?')" href="?delete=<?= $user['user_id'] ?>">Delete</a></td>
                </tr>
            <?php endwhile; ?>
        </table>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
