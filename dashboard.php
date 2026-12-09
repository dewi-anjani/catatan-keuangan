
<?php
session_start();
require 'koneksi.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$userId = $_SESSION['user_id'];

// RINGKASAN KEUANGAN
$stmt = $pdo->prepare("
    SELECT
        SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END) AS total_income,
        SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END) AS total_expense
    FROM transactions
    WHERE user_id = ?
");

$stmt->execute([$userId]);
$summary = $stmt->fetch(PDO::FETCH_ASSOC);

$income = (float) ($summary['total_income'] ?? 0);
$expense = (float) ($summary['total_expense'] ?? 0);
$balance = $income - $expense;

// FILTER DAN PENCARIAN
$filterType = $_GET['type'] ?? 'all';
$startDate = $_GET['start_date'] ?? '';
$endDate = $_GET['end_date'] ?? '';
$search = trim($_GET['search'] ?? '');

$allowedTypes = ['all', 'income', 'expense'];

if (!in_array($filterType, $allowedTypes, true)) {
    $filterType = 'all';
}

function validDate($date) {
    $d = DateTime::createFromFormat('!Y-m-d', $date);
    return $d && $d->format('Y-m-d') === $date;
}

if ($startDate !== '' && !validDate($startDate)) {
    $startDate = '';
}

if ($endDate !== '' && !validDate($endDate)) {
    $endDate = '';
}

if (
    $startDate !== '' &&
    $endDate !== '' &&
    $startDate > $endDate
) {
    $startDate = '';
    $endDate = '';
}

// QUERY TRANSAKSI
$sql = "
    SELECT * FROM transactions
    WHERE user_id = ?
";

$params = [$userId];

if ($filterType !== 'all') {
    $sql .= " AND type = ?";
    $params[] = $filterType;
}

if ($startDate !== '') {
    $sql .= " AND transaction_date >= ?";
    $params[] = $startDate;
}

if ($endDate !== '') {
    $sql .= " AND transaction_date <= ?";
    $params[] = $endDate;
}

if ($search !== '') {
    $sql .= " AND description LIKE ?";
    $params[] = '%' . $search . '%';
}

$sql .= " ORDER BY transaction_date DESC, id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard | Catatan Keuangan</title>

    <link rel="stylesheet" href="style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        .chart-container {
            position: relative;
            width: 100%;
            max-width: 450px;
            height: 350px;
            margin: 20px auto;
        }

        .chart-description {
            color: #7b8498;
            margin-bottom: 20px;
        }

        .filter-container {
            margin-bottom: 25px;
        }

        .filter-form {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            align-items: end;
        }

        .filter-group {
            display: flex;
            flex-direction: column;
            gap: 7px;
        }

        .filter-group label {
            font-size: 14px;
            font-weight: 600;
        }

        .filter-group input,
        .filter-group select {
            padding: 11px;
            border: 1px solid #dce1ea;
            border-radius: 8px;
            background: white;
            font-size: 14px;
        }

        .filter-reset {
            text-decoration: none;
            display: inline-block;
            padding: 11px 18px;
            border-radius: 8px;
            background: #e9edf5;
            color: #26334d;
        }

        .filter-reset:hover {
            background: #dce3ef;
        }

        .search-input {
            min-width: 200px;
        }

        .category-badge {
            display: inline-block;
            background: #eef2ff;
            color: #3730a3;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
        }
    </style>
</head>

<body>

<div class="container">

    <!-- HEADER -->
    <div class="header">
        <div>
            <h1>
                Halo, <?= htmlspecialchars($_SESSION['user_name']) ?>!
            </h1>

            <p>Selamat datang di Catatan Keuangan.</p>
        </div>

        <a href="logout.php" class="btn btn-danger">
            Logout
        </a>
    </div>

    <!-- RINGKASAN KEUANGAN -->
    <div class="summary">

        <div class="card income">
            <p>Total Pemasukan</p>
            <h2>
                Rp <?= number_format($income, 0, ',', '.') ?>
            </h2>
        </div>

        <div class="card expense">
            <p>Total Pengeluaran</p>
            <h2>
                Rp <?= number_format($expense, 0, ',', '.') ?>
            </h2>
        </div>

        <div class="card balance">
            <p>Total Saldo</p>
            <h2>
                Rp <?= number_format($balance, 0, ',', '.') ?>
            </h2>
        </div>

    </div>

    <!-- GRAFIK KEUANGAN -->
    <div class="transaction-box" style="margin-bottom: 30px;">

        <h2>Grafik Keuangan</h2>

        <p class="chart-description">
            Perbandingan total pemasukan dan pengeluaran kamu.
        </p>

        <div class="chart-container">
            <canvas id="transactionChart"></canvas>
        </div>

    </div>

    <!-- RIWAYAT TRANSAKSI -->
    <div class="transaction-box">

        <div class="header">
            <div>
                <h2>Riwayat Transaksi</h2>
                <p>Daftar pemasukan dan pengeluaran kamu.</p>
            </div>

            <a href="tambah_transaksi.php" class="btn btn-primary">
                + Tambah Transaksi
            </a>
        </div>

        <!-- FILTER DAN PENCARIAN -->
        <div class="filter-container">

            <form method="GET" action="dashboard.php" class="filter-form">

                <div class="filter-group">
                    <label for="search">Cari Transaksi</label>

                    <input
                        type="text"
                        name="search"
                        id="search"
                        class="search-input"
                        placeholder="Contoh: bekel, makan..."
                        value="<?= htmlspecialchars($search) ?>"
                    >
                </div>

                <div class="filter-group">
                    <label for="type">Jenis Transaksi</label>

                    <select name="type" id="type">

                        <option value="all"
                            <?= $filterType === 'all' ? 'selected' : '' ?>>
                            Semua Transaksi
                        </option>

                        <option value="income"
                            <?= $filterType === 'income' ? 'selected' : '' ?>>
                            Pemasukan
                        </option>

                        <option value="expense"
                            <?= $filterType === 'expense' ? 'selected' : '' ?>>
                            Pengeluaran
                        </option>

                    </select>
                </div>

                <div class="filter-group">
                    <label for="start_date">Dari Tanggal</label>

                    <input
                        type="date"
                        name="start_date"
                        id="start_date"
                        value="<?= htmlspecialchars($startDate) ?>"
                    >
                </div>

                <div class="filter-group">
                    <label for="end_date">Sampai Tanggal</label>

                    <input
                        type="date"
                        name="end_date"
                        id="end_date"
                        value="<?= htmlspecialchars($endDate) ?>"
                    >
                </div>

                <button type="submit" class="btn btn-primary">
                    Terapkan Filter
                </button>

                <a href="dashboard.php" class="filter-reset">
                    Reset
                </a>

            </form>
        </div>

        <!-- TABEL TRANSAKSI -->
        <?php if (count($transactions) > 0): ?>

        <table>

            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Keterangan</th>
                    <th>Kategori</th>
                    <th>Jenis</th>
                    <th>Jumlah</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>

                <?php foreach ($transactions as $transaction): ?>

                <tr>

                    <td>
                        <?= htmlspecialchars($transaction['transaction_date']) ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($transaction['description']) ?>
                    </td>

                    <td>
                        <span class="category-badge">
                            <?= htmlspecialchars($transaction['category'] ?? 'Lainnya') ?>
                        </span>
                    </td>

                    <td>
                        <?php if ($transaction['type'] === 'income'): ?>

                            <span style="color: #16a34a;">
                                Pemasukan
                            </span>

                        <?php else: ?>

                            <span style="color: #dc2626;">
                                Pengeluaran
                            </span>

                        <?php endif; ?>
                    </td>

                    <td>
                        Rp <?= number_format($transaction['amount'], 0, ',', '.') ?>
                    </td>

                    <td>
                        <a href="edit_transaksi.php?id=<?= (int) $transaction['id'] ?>">
                            Edit
                        </a>

                        |

                        <a
                            href="hapus_transaksi.php?id=<?= (int) $transaction['id'] ?>"
                            onclick="return confirm('Yakin ingin menghapus transaksi ini?')"
                        >
                            Hapus
                        </a>
                    </td>

                </tr>

                <?php endforeach; ?>

            </tbody>

        </table>

        <?php else: ?>

            <p style="padding: 20px 0;">
                Tidak ada transaksi yang sesuai dengan pencarian atau filter.
            </p>

        <?php endif; ?>

    </div>

</div>

<!-- GRAFIK LINGKARAN -->
<script>

const ctx = document.getElementById('transactionChart');

new Chart(ctx, {

    type: 'doughnut',

    data: {
        labels: ['Pemasukan', 'Pengeluaran'],

        datasets: [{
            data: [
                <?= $income ?>,
                <?= $expense ?>
            ],

            backgroundColor: [
                '#22c55e',
                '#ef4444'
            ],

            borderWidth: 0,
            hoverOffset: 10
        }]
    },

    options: {
        responsive: true,
        maintainAspectRatio: false,
        cutout: '68%',

        plugins: {
            legend: {
                position: 'bottom',

                labels: {
                    padding: 20,
                    usePointStyle: true
                }
            },

            tooltip: {
                callbacks: {
                    label: function(context) {
                        return context.label + ': Rp ' +
                            context.raw.toLocaleString('id-ID');
                    }
                }
            }
        }
    }

});

</script>

</body>
</html>
