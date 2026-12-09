
<?php
session_start();
require 'koneksi.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$userId = $_SESSION['user_id'];

$bulan = (int) date('n');
$tahun = (int) date('Y');

$pesan = '';
$error = '';

// Simpan atau perbarui budget
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $jumlah = filter_input(INPUT_POST, 'amount', FILTER_VALIDATE_FLOAT);

    if ($jumlah === false || $jumlah === null || $jumlah <= 0) {
        $error = 'Masukkan jumlah budget yang valid.';
    } else {
        $stmt = $pdo->prepare("
            INSERT INTO budgets (user_id, month, year, amount)
            VALUES (?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE amount = VALUES(amount)
        ");

        $stmt->execute([$userId, $bulan, $tahun, $jumlah]);
        $pesan = 'Budget bulanan berhasil disimpan!';
    }
}

// Ambil budget bulan ini
$stmt = $pdo->prepare("
    SELECT amount FROM budgets
    WHERE user_id = ? AND month = ? AND year = ?
");
$stmt->execute([$userId, $bulan, $tahun]);
$budget = $stmt->fetchColumn();

$budget = $budget !== false ? (float) $budget : 0;

// Hitung total pengeluaran bulan ini
$stmt = $pdo->prepare("
    SELECT COALESCE(SUM(amount), 0)
    FROM transactions
    WHERE user_id = ?
    AND type = 'expense'
    AND MONTH(transaction_date) = ?
    AND YEAR(transaction_date) = ?
");
$stmt->execute([$userId, $bulan, $tahun]);
$totalPengeluaran = (float) $stmt->fetchColumn();

$sisa = $budget - $totalPengeluaran;

$persentase = $budget > 0
    ? min(($totalPengeluaran / $budget) * 100, 100)
    : 0;

$namaBulan = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret',
    4 => 'April', 5 => 'Mei', 6 => 'Juni',
    7 => 'Juli', 8 => 'Agustus', 9 => 'September',
    10 => 'Oktober', 11 => 'November', 12 => 'Desember'
];

function rupiah($angka) {
    return 'Rp ' . number_format($angka, 0, ',', '.');
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Budget Bulanan</title>
    <link rel="stylesheet" href="style.css">

    <style>
        .budget-box {
            max-width: 650px;
            margin: 30px auto;
            padding: 25px;
            background: white;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.06);
        }

        .budget-box h2 {
            margin-top: 0;
        }

        .budget-number {
            font-size: 28px;
            font-weight: bold;
            margin: 15px 0;
        }

        .progress-bg {
            width: 100%;
            height: 16px;
            background: #e8edf3;
            border-radius: 20px;
            overflow: hidden;
            margin: 15px 0;
        }

        .progress-fill {
            height: 100%;
            background: #2563eb;
            border-radius: 20px;
        }

        .budget-info {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
            margin-top: 20px;
        }

        .info-card {
            background: #f4f7fb;
            padding: 15px;
            border-radius: 10px;
        }

        .info-card p {
            margin: 5px 0;
            font-weight: bold;
        }

        .budget-box input {
            width: 100%;
            padding: 12px;
            margin: 10px 0 15px;
            border: 1px solid #ccd3df;
            border-radius: 8px;
            box-sizing: border-box;
        }

        .message {
            padding: 12px;
            border-radius: 8px;
            background: #e7f8ed;
            color: #176b37;
            margin-bottom: 15px;
        }

        .error {
            padding: 12px;
            border-radius: 8px;
            background: #fdeaea;
            color: #a32121;
            margin-bottom: 15px;
        }

        .back-link {
            display: inline-block;
            margin-bottom: 15px;
            text-decoration: none;
        }
    </style>
</head>

<body>

<div class="container">

    <div class="budget-box">

        <a href="dashboard.php" class="back-link">← Kembali ke Dashboard</a>

        <h2>Budget Bulanan</h2>
        <p><?= $namaBulan[$bulan] ?> <?= $tahun ?></p>

        <?php if ($pesan): ?>
            <div class="message"><?= htmlspecialchars($pesan) ?></div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST">
            <label for="amount">Atur batas pengeluaran bulan ini</label>

            <input
                type="number"
                id="amount"
                name="amount"
                min="1"
                step="1"
                placeholder="Contoh: 1000000"
                value="<?= $budget > 0 ? htmlspecialchars((string)$budget) : '' ?>"
                required
            >

            <button type="submit" class="btn btn-primary">
                Simpan Budget
            </button>
        </form>

        <hr>

        <h3>Ringkasan Budget</h3>

        <div class="budget-number">
            <?= rupiah($budget) ?>
        </div>

        <p>Total pengeluaran: <strong><?= rupiah($totalPengeluaran) ?></strong></p>

        <div class="progress-bg">
            <div class="progress-fill"
                 style="width: <?= $persentase ?>%;">
            </div>
        </div>

        <p><?= number_format($persentase, 1) ?>% budget terpakai</p>

        <div class="budget-info">

            <div class="info-card">
                <small>Total Budget</small>
                <p><?= rupiah($budget) ?></p>
            </div>

            <div class="info-card">
                <small>Sisa Budget</small>
                <p style="color: <?= $sisa < 0 ? '#dc2626' : '#15803d' ?>">
                    <?= rupiah($sisa) ?>
                </p>
            </div>

        </div>

        <?php if ($budget > 0 && $totalPengeluaran > $budget): ?>
            <p style="color:#dc2626; font-weight:bold;">
                Pengeluaran sudah melewati batas budget!
            </p>
        <?php elseif ($budget > 0 && $persentase >= 80): ?>
            <p style="color:#b45309; font-weight:bold;">
                Pengeluaran sudah mendekati batas budget.
            </p>
        <?php elseif ($budget > 0): ?>
            <p style="color:#15803d; font-weight:bold;">
                Pengeluaran masih dalam batas budget.
            </p>
        <?php endif; ?>

    </div>

</div>

</body>
</html>
