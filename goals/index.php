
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

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$error = '';
$success = '';

// Proses penambahan target
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        $error = 'Permintaan tidak valid. Silakan coba lagi.';
    } else {
        $title = trim($_POST['title'] ?? '');
        $targetAmount = $_POST['target_amount'] ?? '';
        $deadline = $_POST['deadline'] ?? '';

        if ($title === '' || mb_strlen($title) > 150) {
            $error = 'Nama target wajib diisi dan maksimal 150 karakter.';
        } elseif (!is_numeric($targetAmount) || (float) $targetAmount <= 0) {
            $error = 'Nominal target harus lebih besar dari nol.';
        } elseif ($deadline !== '') {
            $dateObject = DateTime::createFromFormat('!Y-m-d', $deadline);

            if (!$dateObject || $dateObject->format('Y-m-d') !== $deadline) {
                $error = 'Tanggal target tidak valid.';
            }
        }

        if (!$error) {
            $query = $pdo->prepare("
                INSERT INTO savings_goals (title, target_amount, deadline)
                VALUES (?, ?, ?)
            ");

            $query->execute([
                $title,
                $targetAmount,
                $deadline !== '' ? $deadline : null
            ]);

            header('Location: index.php?success=created');
            exit;
        }
    }
}

// Ambil semua target beserta saldo masing-masing
$goalQuery = $pdo->query("
    SELECT
        g.*,
        COALESCE(
            (
                SELECT SUM(
                    CASE
                        WHEN t.type = 'deposit' THEN t.amount
                        ELSE -t.amount
                    END
                )
                FROM transactions t
                WHERE t.goal_id = g.id
            ), 0
        ) AS current_balance
    FROM savings_goals g
    ORDER BY g.id DESC
");

$goals = $goalQuery->fetchAll();

// Hitung total dana dari seluruh target
$totalGoalBalance = 0;

foreach ($goals as $goal) {
    $totalGoalBalance += (float) $goal['current_balance'];
}

// Pesan sukses
if (($_GET['success'] ?? '') === 'created') {
    $success = 'Target tabungan berhasil ditambahkan!';
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Target Tabungan | Little By Little</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/goals.css">
</head>
<body>

<div class="goals-container">

    <header class="goals-header">
        <div>
            <p class="section-label">OUR LITTLE DREAMS</p>
            <h1>Target Tabungan</h1>
            <p class="goals-subtitle">
                Impian besar dimulai dari langkah kecil.
            </p>
        </div>

        <a href="../dashboard.php" class="back-button">
            ← Dashboard
        </a>
    </header>

    <section class="balance-highlight">
        <div>
            <p>Total Dana di Semua Target</p>
            <h2><?= rupiah($totalGoalBalance) ?></h2>
            <small>Our money, our future ♡</small>
        </div>
        <span>♡</span>
    </section>

    <section class="goal-form-panel">
        <div class="panel-title">
            <p class="section-label">MAKE IT HAPPEN</p>
            <h2>Buat Target Baru</h2>
        </div>

        <?php if ($error): ?>
            <div class="goal-message error-message">
                <?= e($error) ?>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="goal-message success-message">
                <?= e($success) ?>
            </div>
        <?php endif; ?>

        <form method="POST" class="goal-form">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= e($_SESSION['csrf_token']) ?>"
            >

            <div class="form-field">
                <label for="title">Nama Target</label>
                <input
                    type="text"
                    id="title"
                    name="title"
                    maxlength="150"
                    placeholder="Contoh: Liburan Bersama"
                    required
                    value="<?= e($_POST['title'] ?? '') ?>"
                >
            </div>

            <div class="form-field">
                <label for="target_amount">Nominal Target (Rp)</label>
                <input
                    type="number"
                    id="target_amount"
                    name="target_amount"
                    min="1"
                    step="1"
                    placeholder="Contoh: 5000000"
                    required
                    value="<?= e($_POST['target_amount'] ?? '') ?>"
                >
            </div>

            <div class="form-field">
                <label for="deadline">Tanggal Target (Opsional)</label>
                <input
                    type="date"
                    id="deadline"
                    name="deadline"
                    value="<?= e($_POST['deadline'] ?? '') ?>"
                >
            </div>

            <button type="submit" class="goal-submit">
                + Simpan Target
            </button>

        </form>
    </section>

    <section class="goal-list-section">

        <div class="panel-title">
            <p class="section-label">OUR FUTURE</p>
            <h2>Daftar Impian Kita</h2>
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

            <div class="goals-empty">
                <span>♡</span>
                <h3>Belum ada target tabungan</h3>
                <p>
                    Buat target pertama dan mulai wujudkan impian kalian.
                </p>
            </div>

        <?php endif; ?>

    </section>

    <footer class="goals-footer">
        Made with love, for our future. ♡
    </footer>

</div>

</body>
</html>
