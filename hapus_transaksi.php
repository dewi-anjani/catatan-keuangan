
<?php
session_start();
require 'koneksi.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    header('Location: dashboard.php');
    exit;
}

$stmt = $pdo->prepare("
    DELETE FROM transactions
    WHERE id = ? AND user_id = ?
");

$stmt->execute([$id, $_SESSION['user_id']]);

header('Location: dashboard.php');
exit;
