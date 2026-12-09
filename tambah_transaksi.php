
<?php
session_start();
require 'koneksi.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$userId = $_SESSION['user_id'];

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
        $error = 'Masukkan jumlah uang yang valid.';
    } elseif ($description === '') {
        $error = 'Deskripsi transaksi wajib diisi.';
    } elseif (!$tanggalValid || $tanggalValid->format('Y-m-d') !== $date) {
        $error = 'Tanggal tidak valid.';
    } elseif (!in_array($category, $daftarKategori, true)) {
        $error = 'Kategori tidak valid.';
    } else {
        $stmt = $pdo->prepare("
            INSERT INTO transactions
            (user_id, type, amount, description, category, transaction_date)
            VALUES (?, ?, ?, ?, ?, ?)
        ");

        $stmt->execute([
            $userId,
            $type,
            $amount,
            $description,
            $category,
            $date
        ]);

        header('Location: dashboard.php');
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Transaksi</title>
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

        <h2>Tambah Transaksi</h2>

        <?php if ($error): ?>
            <div class="error">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <label>Jenis Transaksi</label>
            <select name="type" id="type" required>
                <option value="expense">Pengeluaran</option>
                <option value="income">Pemasukan</option>
            </select>

            <label>Kategori</label>
            <select name="category" id="category" required></select>

            <label>Jumlah Uang (Rp)</label>
            <input
                type="number"
                name="amount"
                min="1"
                step="1"
                placeholder="Contoh: 50000"
                required
            >

            <label>Deskripsi</label>
            <input
                type="text"
                name="description"
                placeholder="Contoh: Makan siang"
                required
            >

            <label>Tanggal Transaksi</label>
            <input
                type="date"
                name="transaction_date"
                value="<?= date('Y-m-d') ?>"
                required
            >

            <button type="submit" class="btn btn-primary">
                Simpan Transaksi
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

function updateCategory() {
    const selected = kategori[typeSelect.value];

    categorySelect.innerHTML = '';

    selected.forEach(item => {
        const option = document.createElement('option');
        option.value = item;
        option.textContent = item;
        categorySelect.appendChild(option);
    });
}

typeSelect.addEventListener('change', updateCategory);

updateCategory();
</script>

</body>
</html>
