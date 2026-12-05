
<?php
require_once __DIR__ . '/includes/auth-check.php';
require_once __DIR__ . '/config/database.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Fungsi format rupiah
function rupiah($amount)
{
    return 'Rp ' . number_format((float) $amount, 0, ',', '.');
}

// Fungsi keamanan output
function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// Mengambil total pemasukan, pengeluaran, dan saldo bersama
$summaryQuery = $pdo->query("
    SELECT
        COALESCE(SUM(CASE WHEN type = 'deposit' THEN amount ELSE 0 END), 0) AS total_deposit,
        COALESCE(SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END), 0) AS total_expense
    FROM transactions
");

$summary = $summaryQuery->fetch();

$totalDeposit = (float) $summary['total_deposit'];
$totalExpense = (float) $summary['total_expense'];
$balance = $totalDeposit - $totalExpense;

// Mengambil SEMUA target beserta saldo masing-masing
$goalQuery = $pdo->query("
    SELECT
        g.*,
        COALESCE((
            SELECT SUM(
                CASE
                    WHEN t.type = 'deposit' THEN t.amount
                    ELSE -t.amount
                END
            )
            FROM transactions t
            WHERE t.goal_id = g.id
        ), 0) AS current_balance
    FROM savings_goals g
    ORDER BY g.id DESC
");

$goals = $goalQuery->fetchAll();

// Mengambil 5 transaksi terbaru beserta nama target
$transactionQuery = $pdo->query("
    SELECT
        t.*,
        u.name AS user_name,
        g.title AS goal_title
    FROM transactions t
    JOIN users u ON t.user_id = u.id
    LEFT JOIN savings_goals g ON t.goal_id = g.id
    ORDER BY t.transaction_date DESC, t.id DESC
    LIMIT 5
");

$transactions = $transactionQuery->fetchAll();

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | Little By Little</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<div class="dashboard-container">

    <aside class="sidebar">
        <div class="brand">
            <span class="brand-heart">♡</span>
            <h2>Little By Little</h2>
            <p>Our little journey</p>
        </div>

        <nav class="navigation">
            <a href="dashboard.php" class="active">⌂ Dashboard</a>
            <a href="transactions/add.php">＋ Transactions</a>
            <a href="goals/index.php">♡ Savings Goals</a>
            <a href="transactions/history.php">▤ History</a>
        </nav>

        <div class="sidebar-bottom">
            <p>Made with love, for our future.</p>

            <form action="auth/logout.php" method="POST">
                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= e($_SESSION['csrf_token']) ?>"
                >
                <button type="submit" class="logout-button">
                    Logout
                </button>
            </form>
        </div>
    </aside>

    <main class="main-content">

        <header class="topbar">
            <div>
                <p class="topbar-subtitle">OUR LITTLE JOURNEY</p>
                <h1>Dashboard</h1>
            </div>

            <div class="user-profile">
                <div class="profile-avatar">♡</div>
                <div>
                    <strong><?= e($_SESSION['user_name']) ?></strong>
                    <small>Our Saver</small>
                </div>
            </div>
        </header>

        <section class="welcome-section">
            <div>
                <p class="welcome-label">WELCOME TO OUR SPACE</p>
                <h2>Hi, <?= e($_SESSION['user_name']) ?>! ♡</h2>
                <p>
                    A little saved today, a beautiful future tomorrow.
                </p>
            </div>
            <div class="welcome-decoration">♡</div>
        </section>

        <!-- RINGKASAN KEUANGAN -->
        <section class="summary-grid">

            <div class="summary-card balance-card">
                <div class="card-icon">♡</div>
                <p>Total Tabungan Bersama</p>
                <h2><?= rupiah($balance) ?></h2>
                <small>Our growing future</small>
            </div>

            <div class="summary-card">
                <div class="card-icon">↗</div>
                <p>Total Pemasukan</p>
                <h2><?= rupiah($totalDeposit) ?></h2>
                <small>Money saved together</small>
            </div>

            <div class="summary-card">
                <div class="card-icon">↘</div>
                <p>Total Pengeluaran</p>
                <h2><?= rupiah($totalExpense) ?></h2>
                <small>Money spent together</small>
            </div>

        </section>

        <!-- SEMUA TARGET TABUNGAN -->
        <section class="panel goal-panel">

            <div class="panel-heading">
                <div>
                    <p class="section-label">OUR DREAM</p>
                    <h3>Target Tabungan Kita</h3>
                </div>

                <a href="goals/index.php" class="heading-heart">♡</a>
            </div>

            <?php if (count($goals) > 0): ?>

                <div class="goals-grid">

                    <?php foreach ($goals as $goal): ?>

                        <?php
                            $target = (float) $goal['target_amount'];
                            $goalBalance = (float) $goal['current_balance'];

                            $progress = $target > 0
                                ? min(100, max(0, ($goalBalance / $target) * 100))
                                : 0;

                            $remaining = max(0, $target - $goalBalance);
                        ?>

                        <article class="goal-card">

                            <div class="goal-card-top">
                                <span class="goal-heart">♡</span>

                                <span class="goal-status">
                                    <?= $progress >= 100 ? 'Tercapai!' : 'Dalam Proses' ?>
                                </span>
                            </div>

                            <h3><?= e($goal['title']) ?></h3>

                            <p class="goal-card-label">Target Tabungan</p>

                            <h2><?= rupiah($target) ?></h2>

                            <div class="goal-progress-info">
                                <span>Progres</span>
                                <strong>
                                    <?= number_format($progress, 1, ',', '.') ?>%
                                </strong>
                            </div>

                            <div class="goal-progress-track">
                                <div
                                    class="goal-progress-fill"
                                    style="width: <?= $progress ?>%"
                                ></div>
                            </div>

                            <div class="goal-card-footer">
                                <span>Saldo saat ini</span>
                                <strong><?= rupiah($goalBalance) ?></strong>
                            </div>

                            <div class="goal-card-footer">
                                <span>Sisa target</span>
                                <strong><?= rupiah($remaining) ?></strong>
                            </div>

                            <div class="goal-deadline">
                                <?php if (!empty($goal['deadline'])): ?>
                                    Tenggat:
                                    <?= date('d M Y', strtotime($goal['deadline'])) ?>
                                <?php else: ?>
                                    Tidak ada tenggat waktu
                                <?php endif; ?>
                            </div>

                        </article>

                    <?php endforeach; ?>

                </div>

            <?php else: ?>

                <div class="empty-state">
                    <span>♡</span>
                    <p>Belum ada target tabungan.</p>
                    <small>Target impian kalian akan muncul di sini.</small>

                    <a href="goals/index.php">
                        Buat Target Pertama
                    </a>
                </div>

            <?php endif; ?>

        </section>

        <!-- REMINDER -->
        <section class="panel quote-panel">
            <span class="quote-heart">♡</span>
            <p class="section-label">A LITTLE REMINDER</p>
            <h3>Small steps, big dreams.</h3>
            <p>
                Tidak harus langsung besar.
                Yang penting kita terus bertumbuh bersama.
            </p>
            <span class="quote-decoration">Little By Little</span>
        </section>

        <!-- TRANSAKSI TERBARU -->
        <section class="panel transaction-panel">

            <div class="panel-heading">
                <div>
                    <p class="section-label">YOUR ACTIVITY</p>
                    <h3>Transaksi Terbaru</h3>
                </div>

                <a href="transactions/history.php" class="heading-heart">♡</a>
            </div>

            <?php if (count($transactions) > 0): ?>

                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>Deskripsi</th>
                                <th>Pengguna</th>
                                <th>Target</th>
                                <th>Tanggal</th>
                                <th>Jumlah</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php foreach ($transactions as $transaction): ?>

                                <tr>
                                    <td>
                                        <strong>
                                            <?= e($transaction['description'] ?: 'Tanpa deskripsi') ?>
                                        </strong>
                                    </td>

                                    <td>
                                        <?= e($transaction['user_name']) ?>
                                    </td>

                                    <td>
                                        <?= e($transaction['goal_title'] ?? 'Belum dialokasikan') ?>
                                    </td>

                                    <td>
                                        <?= date(
                                            'd M Y',
                                            strtotime($transaction['transaction_date'])
                                        ) ?>
                                    </td>

                                    <td class="<?= $transaction['type'] === 'deposit' ? 'amount-in' : 'amount-out' ?>">
                                        <?= $transaction['type'] === 'deposit' ? '+' : '-' ?>
                                        <?= rupiah($transaction['amount']) ?>
                                    </td>
                                </tr>

                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

            <?php else: ?>

                <div class="empty-transactions">
                    <span>♡</span>
                    <p>Belum ada transaksi.</p>
                    <small>Riwayat tabungan kalian akan muncul di sini.</small>
                </div>

            <?php endif; ?>

        </section>

        <footer class="dashboard-footer">
            Made with love, for our future. ♡
        </footer>

    </main>
</div>

</body>
</html>
