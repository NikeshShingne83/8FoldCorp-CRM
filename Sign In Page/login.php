<?php
// ---- LOGIN LOGIC (Backend) ----
session_start();

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $servername = "8foldcorp.com";
    $username = "foldcorp_CRM";
    $password = "8foldcorp@2025";
    $dbname = "foldcorp_8Fold_Corp_CRM";

    // Temporary demo login (replace with database later)
    if ($username === "admin" && $password === "12345") {
        $_SESSION['user'] = $username;
        header("Location: dashboard.php");
        exit;
    } else {
        $error = "Invalid username or password";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>8 Fold Corp - Login</title>
    <link rel="stylesheet" href="login.css">
</head>

<body>

<div class="login-card">

    <h2 class="login-title">8 Fold Corp</h2>

    <?php if (!empty($error)): ?>
        <p style="color:red; text-align:center; margin-bottom:10px;">
            <?= $error ?>
        </p>
    <?php endif; ?>

    <form method="POST">

        <label>Username</label>
        <input type="email" name="username" required placeholder="Enter username">

        <label>Password</label>
        <input type="password" name="password" required placeholder="Enter password">

        <div class="options-row">
            <div>
                <input type="checkbox" checked>
                <label>Remember this Device</label>
            </div>
            <a href="#">Forgot Password?</a>
        </div>

        <button type="submit" class="btn-login">Sign In</button>
    </form>

    <div class="signup-row">
        <p>New to MaterialM?</p>
        <a href="#">Create an account</a>
    </div>

</div>

</body>
</html>
