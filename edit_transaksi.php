
<?php
session_start();
require 'koneksi.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$userId = $_SESSION['user_id'];
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id <= 0) {
    header('Location: dashboard.php');
    exit;
}

// Ambil transaksi milik user yang sedang login
$stmt = $pdo->prepare("
    SELECT * FROM transactions
    WHERE id = ? AND user_id = ?
");
$stmt->execute([$id, $userId]);
$transaction = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$transaction) {
    header('Location: dashboard.php');
    exit;
}

$kategoriPengeluaran = [
    'Makanan',
    'Transportasi',
    'Belanja',
    'Pendidikan',
    'Kesehatan',
    'Hiburan',
    'Tagihan',
    'Lainnya'
];

$kategoriPemasukan = [
    'Gaji',
    'Bonus',
    'Hadiah',
    'Usaha',
    'Uang Saku',
    'Lainnya'
];

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $type = $_POST['type'] ?? '';
    $amount = filter_input(INPUT_POST, 'amount', FILTER_VALIDATE_FLOAT);
    $description = trim($_POST['description'] ?? '');
    $date = $_POST['transaction_date'] ?? '';
    $category = $_POST['category'] ?? '';

    $daftarKategori = $type === 'income'
        ? $kategoriPemasukan
        : $kategoriPengeluaran;

    $tanggalValid = DateTime::createFromFormat('!Y-m-d', $date);

    if (!in_array($type, ['income', 'expense'], true)) {
        $error = 'Jenis transaksi tidak valid.';
    } elseif ($amount === false || $amount === null || $amount <= 0) {
        $error = 'Jumlah uang harus lebih dari nol.';
    } elseif ($description === '') {
        $error = 'Deskripsi tidak boleh kosong.';
    } elseif (!$tanggalValid || $tanggalValid->format('Y-m-d') !== $date) {
        $error = 'Tanggal transaksi tidak valid.';
    } elseif (!in_array($category, $daftarKategori, true)) {
        $error = 'Kategori tidak valid.';
    } else {
        $stmt = $pdo->prepare("
            UPDATE transactions
            SET type = ?,
                amount = ?,
                description = ?,
                category = ?,
                transaction_date = ?
            WHERE id = ? AND user_id = ?
        ");

        $stmt->execute([
            $type,
            $amount,
            $description,
            $category,
            $date,
            $id,
            $userId
        ]);

        header('Location: dashboard.php');
        exit;
    }

    // Pertahankan isian jika validasi gagal
    $transaction['type'] = $type;
    $transaction['amount'] = $amount ?: $transaction['amount'];
    $transaction['description'] = $description;
    $transaction['category'] = $category;
    $transaction['transaction_date'] = $date;
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Transaksi</title>
    <link rel="stylesheet" href="style.css">

    <style>
        .form-box {
            max-width: 500px;
            margin: 30px auto;
            padding: 25px;
            background: white;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.06);
        }

        .form-box input,
        .form-box select {
            width: 100%;
            padding: 12px;
            margin: 8px 0 18px;
            border: 1px solid #ccd3df;
            border-radius: 8px;
            box-sizing: border-box;
        }

        .error {
            background: #fdeaea;
            color: #a32121;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 15px;
        }
    </style>
</head>

<body>

<div class="container">
    <div class="form-box">

        <a href="dashboard.php">← Kembali ke Dashboard</a>

        <h2>Edit Transaksi</h2>

        <?php if ($error): ?>
            <div class="error"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="POST">

            <label>Jenis Transaksi</label>
            <select name="type" id="type" required>
                <option value="expense"
                    <?= $transaction['type'] === 'expense' ? 'selected' : '' ?>>
                    Pengeluaran
                </option>

                <option value="income"
                    <?= $transaction['type'] === 'income' ? 'selected' : '' ?>>
                    Pemasukan
                </option>
            </select>

            <label>Kategori</label>
            <select name="category" id="category" required></select>

            <label>Jumlah Uang (Rp)</label>
            <input
                type="number"
                name="amount"
                min="1"
                step="0.01"
                value="<?= e($transaction['amount']) ?>"
                required
            >

            <label>Deskripsi</label>
            <input
                type="text"
                name="description"
                maxlength="255"
                value="<?= e($transaction['description']) ?>"
                required
            >

            <label>Tanggal Transaksi</label>
            <input
                type="date"
                name="transaction_date"
                value="<?= e($transaction['transaction_date']) ?>"
                required
            >

            <button type="submit" class="btn btn-primary">
                Simpan Perubahan
            </button>

        </form>

    </div>
</div>

<script>
const kategori = {
    expense: [
        'Makanan',
        'Transportasi',
        'Belanja',
        'Pendidikan',
        'Kesehatan',
        'Hiburan',
        'Tagihan',
        'Lainnya'
    ],
    income: [
        'Gaji',
        'Bonus',
        'Hadiah',
        'Usaha',
        'Uang Saku',
        'Lainnya'
    ]
};

const typeSelect = document.getElementById('type');
const categorySelect = document.getElementById('category');

const kategoriAwal = <?= json_encode($transaction['category'] ?? 'Lainnya') ?>;

function updateCategory() {
    const daftar = kategori[typeSelect.value];

    categorySelect.innerHTML = '';

    daftar.forEach(item => {
        const option = document.createElement('option');
        option.value = item;
        option.textContent = item;

        if (item === kategoriAwal) {
            option.selected = true;
        }

        categorySelect.appendChild(option);
    });
}

typeSelect.addEventListener('change', updateCategory);

updateCategory();
</script>

</body>
</html>
