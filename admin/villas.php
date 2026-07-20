<?php 
session_start(); 

$asset_prefix = '../'; 

include '../config.php'; 
include '../includes/functions.php'; 

require_role('admin'); 

$msg = $_GET['message'] ?? '';

if (isset($_GET['delete'])) {

    $id = (int)$_GET['delete'];

    $stmt = $conn->prepare('DELETE FROM villas WHERE villa_id=?');
    $stmt->bind_param('i', $id);

    $msg = $stmt->execute() ? 'Villa deleted.' : 'Delete failed.';
}

$list = $conn->query('SELECT * FROM villas ORDER BY villa_id DESC'); 

include '../includes/header.php'; 
?>

<div class="wrapper">
    <div class="page-title">
        <div>
            <h1>Villa Records</h1>
            <p class="small">View and manage all registered villa details.</p>
        </div>
        <a class="btn" href="add_villa.php">Add Villa</a>
    </div>

    <?php if ($msg): ?>
        <div class="success"><?= $msg ?></div>
    <?php endif; ?>

    <div class="card table-wrap">

            <table>
                <tr>
                    <th>Image</th>
                    <th>Name</th>
                    <th>Price</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>

                <?php while ($v = $list->fetch_assoc()): ?>
                    <tr>
                        <td>
                            <img 
                                src="../<?= htmlspecialchars($v['image']) ?>" 
                                class="villa-table-img"
                                alt="Villa Image"
                            >
                        </td>

                        <td>
                            <?= htmlspecialchars($v['villa_name']) ?><br>
                            <span class="small">
                                <?= htmlspecialchars($v['location']) ?>
                            </span>
                        </td>

                        <td>
                            RM <?= number_format($v['price_per_night'], 2) ?>
                        </td>

                        <td>
                            <?= status_badge($v['status']) ?>
                        </td>

                        <td class="actions action-buttons">
                            <a class="btn btn-secondary" href="add_villa.php?edit=<?= $v['villa_id'] ?>">Edit</a>
                            <a class="btn btn-danger" onclick="return confirmAction('Delete this villa?')" href="?delete=<?= $v['villa_id'] ?>">Delete</a>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </table>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
