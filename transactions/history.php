
<?php
require_once __DIR__ . '/../includes/auth-check.php';
require_once __DIR__ . '/../config/database.php';

function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function rupiah($amount)
{
    return 'Rp ' . number_format((float) $amount, 0, ',', '.');
}

// Filter transaksi
$filter = $_GET['type'] ?? 'all';

if (!in_array($filter, ['all', 'deposit', 'expense'], true)) {
    $filter = 'all';
}

// Ambil seluruh riwayat transaksi
$sql = "
    SELECT
        t.*,
        u.name AS user_name,
        g.title AS goal_title,
        p.file_name AS proof_file
    FROM transactions t
    JOIN users u ON t.user_id = u.id
    LEFT JOIN savings_goals g ON t.goal_id = g.id
    LEFT JOIN transaction_proofs p ON t.id = p.transaction_id
";

$params = [];

if ($filter !== 'all') {
    $sql .= " WHERE t.type = ?";
    $params[] = $filter;
}

$sql .= "
    ORDER BY t.transaction_date DESC, t.id DESC
";

$query = $pdo->prepare($sql);
$query->execute($params);
$transactions = $query->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Transaksi | Little By Little</title>

    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/history.css?v=2">
</head>

<body>

<div class="history-container">

    <!-- HEADER -->
    <header class="history-header">

        <div>
            <p class="section-label">OUR LITTLE JOURNEY</p>
            <h1>Riwayat Transaksi</h1>

            <p class="history-subtitle">
                Setiap langkah kecil menuju impian kita.
            </p>
        </div>

        <div class="history-actions">

            <a href="../dashboard.php" class="back-button">
                ← Dashboard
            </a>

            <a href="add.php" class="add-button">
                + Tambah Transaksi
            </a>

        </div>

    </header>


    <!-- HISTORY PANEL -->
    <section class="history-panel">

        <!-- FILTER -->
        <div class="filter-bar">

            <div>
                <h3>Semua Aktivitas</h3>

                <p>
                    <?= count($transactions) ?> transaksi ditemukan
                </p>
            </div>

            <form method="GET" class="filter-form">

                <select name="type" onchange="this.form.submit()">

                    <option value="all"
                        <?= $filter === 'all' ? 'selected' : '' ?>>
                        Semua Transaksi
                    </option>

                    <option value="deposit"
                        <?= $filter === 'deposit' ? 'selected' : '' ?>>
                        Pemasukan
                    </option>

                    <option value="expense"
                        <?= $filter === 'expense' ? 'selected' : '' ?>>
                        Pengeluaran
                    </option>

                </select>

            </form>

        </div>


        <!-- TRANSACTION TABLE -->
        <?php if (count($transactions) > 0): ?>

            <div class="history-table-wrapper">

                <table class="history-table">

                    <thead>
                        <tr>
                            <th>Transaksi</th>
                            <th>Dicatat Oleh</th>
                            <th>Tanggal</th>
                            <th>Nominal</th>
                            <th>Bukti</th>
                            <th>Target</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($transactions as $transaction): ?>

                            <tr>

                                <!-- DESKRIPSI TRANSAKSI -->
                                <td>
                                    <div class="transaction-name">

                                        <span class="<?= $transaction['type'] === 'deposit' ? 'icon-in' : 'icon-out' ?>">
                                            <?= $transaction['type'] === 'deposit' ? '↗' : '↘' ?>
                                        </span>

                                        <div>

                                            <strong>
                                                <?= e($transaction['description'] ?: 'Tanpa deskripsi') ?>
                                            </strong>

                                            <small>
                                                <?= $transaction['type'] === 'deposit'
                                                    ? 'Pemasukan'
                                                    : 'Pengeluaran' ?>
                                            </small>

                                        </div>

                                    </div>
                                </td>


                                <!-- NAMA PENGGUNA -->
                                <td>
                                    <?= e($transaction['user_name']) ?>
                                </td>


                                <!-- TANGGAL -->
                                <td>
                                    <?= date(
                                        'd M Y',
                                        strtotime($transaction['transaction_date'])
                                    ) ?>
                                </td>


                                <!-- NOMINAL -->
                                <td class="<?= $transaction['type'] === 'deposit' ? 'history-in' : 'history-out' ?>">

                                    <?= $transaction['type'] === 'deposit' ? '+' : '-' ?>

                                    <?= rupiah($transaction['amount']) ?>

                                </td>


                                <!-- BUKTI TRANSAKSI -->
                                <td>

                                    <?php if (!empty($transaction['proof_file'])): ?>

                                        <a
                                            class="proof-link"
                                            href="../uploads/receipts/<?= rawurlencode($transaction['proof_file']) ?>"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                        >
                                            Lihat Bukti
                                        </a>

                                    <?php else: ?>

                                        <span class="no-proof">
                                            Tidak ada
                                        </span>

                                    <?php endif; ?>

                                </td>


                                <!-- TARGET TABUNGAN -->
                                <td>

                                    <?php if (!empty($transaction['goal_title'])): ?>

                                        <?= e($transaction['goal_title']) ?>

                                    <?php else: ?>

                                        <span class="no-proof">
                                            Belum dialokasikan
                                        </span>

                                    <?php endif; ?>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>


        <?php else: ?>


            <!-- EMPTY STATE -->
            <div class="history-empty">

                <span>♡</span>

                <h3>Belum ada transaksi</h3>

                <p>
                    <?= $filter === 'all'
                        ? 'Transaksi kalian akan muncul di halaman ini.'
                        : 'Belum ada transaksi untuk kategori ini.' ?>
                </p>

                <a href="add.php" class="add-button">
                    Tambah Transaksi
                </a>

            </div>


        <?php endif; ?>

    </section>


    <!-- FOOTER -->
    <footer class="history-footer">
        Made with love, for our future. ♡
    </footer>

</div>

</body>
</html>
