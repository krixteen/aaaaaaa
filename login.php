<?php
session_start();
include 'config.php';

$error = "";

if (isset($_POST['login'])) {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT * FROM users WHERE username = ? AND status = 'Active'");
    $stmt->execute([$username]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        // EMERGENCY BYPASS: Tinitingnan kung match ang plain text O ang hash
        if ($password === $user['password'] || password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role'] = $user['role'];

            header("Location: index.php");
            echo "<script>window.location.href='index.php';</script>";
            exit();
        } else {
            $error = "Maling Password! Ang password sa DB ay: " . $user['password'];
        }
    } else {
        $error = "Username na '$username' ay hindi mahanap o Inactive.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>EnSLP Login Bypass</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body style="background: #f4f4f4; display: flex; align-items: center; justify-content: center; height: 100vh;">
    <div style="background: white; padding: 30px; border-radius: 10px; shadow: 0px 0px 10px rgba(0,0,0,0.1); width: 350px;">
        <h4 class="text-center">EnSLP IMS Login</h4>
        <hr>
        <?php if($error): ?>
            <div class="alert alert-danger small"><?php echo $error; ?></div>
        <?php endif; ?>
        <form method="POST">
            <div class="mb-3">
                <label>Username</label>
                <input type="text" name="username" class="form-control" required>
            </div>
            <div class="mb-3">
                <label>Password</label>
                <input type="password" name="password" class="form-control" required>
            </div>
            <button type="submit" name="login" class="btn btn-primary w-100">LOGIN</button>
        </form>
    </div>
</body>
</html>