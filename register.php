
<?php
session_start();
require 'koneksi.php';

if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = 'Nama atau email tidak valid.';
    } elseif (strlen($password) < 8) {
        $message = 'Password minimal 8 karakter.';
    } else {
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        try {
            $stmt = $pdo->prepare("
                INSERT INTO users (name, email, password)
                VALUES (?, ?, ?)
            ");

            $stmt->execute([$name, $email, $hashedPassword]);

            header('Location: login.php?registered=1');
            exit;

        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $message = 'Email sudah terdaftar.';
            } else {
                $message = 'Registrasi gagal. Silakan coba lagi.';
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrasi | Catatan Keuangan</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

<div class="form-box">

    <h2>Buat Akun Baru</h2>

    <p style="color: #7b8498; margin-bottom: 25px;">
        Mulai kelola pemasukan dan pengeluaranmu.
    </p>

    <?php if ($message): ?>
        <p style="color: #dc2626; margin-bottom: 15px;">
            <?= htmlspecialchars($message) ?>
        </p>
    <?php endif; ?>

    <form method="POST">

        <div class="form-group">
            <label>Nama Lengkap</label>
            <input type="text" name="name"
                   placeholder="Masukkan nama lengkap"
                   maxlength="100" required>
        </div>

        <div class="form-group">
            <label>Email</label>
            <input type="email" name="email"
                   placeholder="Masukkan email"
                   maxlength="100" required>
        </div>

        <div class="form-group">
            <label>Password</label>
            <input type="password" name="password"
                   placeholder="Minimal 8 karakter"
                   minlength="8" required>
        </div>

        <button type="submit" class="btn-submit">
            Daftar Sekarang
        </button>

    </form>

    <p style="text-align: center; margin-top: 22px; color: #7b8498;">
        Sudah punya akun?
        <a href="login.php" style="color: #315efb;">
            Login
        </a>
    </p>

</div>

</body>
</html>
