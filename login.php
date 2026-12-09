
<?php
session_start();
require 'koneksi.php';

if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

$message = '';
if (isset($_GET['registered'])) {
    $message = 'Registrasi berhasil! Silakan login.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && password_verify($password, $user['password'])) {
        session_regenerate_id(true);

        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];

        header('Location: dashboard.php');
        exit;
    } else {
        $message = 'Email atau password salah.';
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Catatan Keuangan</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

<div class="form-box">

    <h2>Selamat Datang!</h2>

    <p style="color: #7b8498; margin-bottom: 25px;">
        Silakan login untuk mengelola keuanganmu.
    </p>

    <?php if ($message): ?>
        <p style="color: #dc2626; margin-bottom: 15px;">
            <?= htmlspecialchars($message) ?>
        </p>
    <?php endif; ?>

    <form method="POST">

        <div class="form-group">
            <label>Email</label>
            <input type="email" name="email"
                   placeholder="Masukkan email" required>
        </div>

        <div class="form-group">
            <label>Password</label>
            <input type="password" name="password"
                   placeholder="Masukkan password" required>
        </div>

        <button type="submit" class="btn-submit">
            Login
        </button>

    </form>

    <p style="text-align: center; margin-top: 22px; color: #7b8498;">
        Belum punya akun?
        <a href="register.php" style="color: #315efb;">
            Daftar sekarang
        </a>
    </p>

</div>

</body>
</html>
