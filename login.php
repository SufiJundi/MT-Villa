<?php
$query = isset($_GET['account_deleted']) ? '?account_deleted=1' : '';
header('Location: index.php' . $query);
exit();
