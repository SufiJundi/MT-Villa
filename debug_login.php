<?php
session_start();
include 'config.php';

echo "<h2>Login Debug Test</h2>";
echo "Connected database successfully<br>";
echo "Session ID: " . session_id() . "<br><br>";

if (isset($_POST['login'])) {

    $email = strtolower(trim($_POST['email']));
    $password = $_POST['password'];

    echo "<b>Email entered:</b> " . htmlspecialchars($email) . "<br>";

    $stmt = $conn->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
    $stmt->bind_param("s", $email);
    $stmt->execute();

    $res = $stmt->get_result();

    echo "<b>User found:</b> " . $res->num_rows . "<br>";

    if ($res->num_rows === 1) {
        $u = $res->fetch_assoc();

        echo "<b>Database role:</b> [" . htmlspecialchars($u['role']) . "]<br>";
        echo "<b>Password hash length:</b> " . strlen($u['password']) . "<br>";
        echo "<b>Password hash starts with:</b> " . htmlspecialchars(substr($u['password'], 0, 10)) . "<br>";

        if (password_verify($password, $u['password'])) {
            echo "<h3 style='color:green;'>Password correct ✅</h3>";

            $_SESSION['user_id'] = $u['user_id'];
            $_SESSION['full_name'] = $u['full_name'];
            $_SESSION['email'] = $u['email'];
            $_SESSION['role'] = trim($u['role']);

            echo "<h3>Session created:</h3>";
            echo "<pre>";
            print_r($_SESSION);
            echo "</pre>";

            echo "<a href='admin/dashboard.php'>Go to Admin Dashboard</a><br>";
            echo "<a href='customer/dashboard.php'>Go to Customer Dashboard</a><br>";
            echo "<a href='staff/dashboard.php'>Go to Staff Dashboard</a><br>";

        } else {
            echo "<h3 style='color:red;'>Password wrong ❌</h3>";
        }
    }
}
?>

<hr>

<form method="POST">
    <label>Email</label><br>
    <input type="email" name="email" value="owner@admin.com"><br><br>

    <label>Password</label><br>
    <input type="password" name="password" value="Admin@123"><br><br>

    <button type="submit" name="login">Test Login</button>
</form>