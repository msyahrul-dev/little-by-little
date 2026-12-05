
<?php
require_once __DIR__ . '/../includes/auth-check.php';
require_once __DIR__ . '/../config/database.php';

$error = '';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// Ambil daftar target
$goalQuery = $pdo->query("
    SELECT id, title, target_amount
    FROM savings_goals
    ORDER BY id DESC
");

$goals = $goalQuery->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        $error = 'Permintaan tidak valid. Silakan coba lagi.';
    } else {
        $goalId = filter_var(
            $_POST['goal_id'] ?? '',
            FILTER_VALIDATE_INT
        );

        $type = $_POST['type'] ?? '';
        $amount = $_POST['amount'] ?? '';
        $description = trim($_POST['description'] ?? '');
        $date = $_POST['transaction_date'] ?? '';

        // Pastikan target benar-benar tersedia
        $selectedGoal = null;

        foreach ($goals as $goal) {
            if ((int) $goal['id'] === $goalId) {
                $selectedGoal = $goal;
                break;
            }
        }

        if (!$selectedGoal) {
            $error = 'Silakan pilih target tabungan yang tersedia.';
        } elseif (!in_array($type, ['deposit', 'expense'], true)) {
            $error = 'Jenis transaksi tidak valid.';
        } elseif (!is_numeric($amount) || (float) $amount <= 0) {
            $error = 'Nominal harus lebih besar dari nol.';
        } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $error = 'Tanggal transaksi tidak valid.';
        } else {
            $dateObject = DateTime::createFromFormat('!Y-m-d', $date);

            if (!$dateObject || $dateObject->format('Y-m-d') !== $date) {
                $error = 'Tanggal transaksi tidak valid.';
            }
        }

        $proofName = null;
        $uploadedPath = null;

        if (!$error && isset($_FILES['proof']) &&
            $_FILES['proof']['error'] !== UPLOAD_ERR_NO_FILE) {

            if ($_FILES['proof']['error'] !== UPLOAD_ERR_OK) {
                $error = 'Bukti transaksi gagal diunggah.';
            } elseif ($_FILES['proof']['size'] > 3 * 1024 * 1024) {
                $error = 'Ukuran bukti maksimal 3 MB.';
            } else {
                $tmpPath = $_FILES['proof']['tmp_name'];
                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mime = $finfo->file($tmpPath);

                $allowedTypes = [
                    'image/jpeg' => 'jpg',
                    'image/png'  => 'png',
                    'image/webp' => 'webp'
                ];

                if (!isset($allowedTypes[$mime])) {
                    $error = 'Bukti harus berupa JPG, PNG, atau WEBP.';
                } else {
                    $uploadDirectory = __DIR__ . '/../uploads/receipts/';

                    if (!is_dir($uploadDirectory)) {
                        mkdir($uploadDirectory, 0755, true);
                    }

                    $proofName = bin2hex(random_bytes(16))
                        . '.' . $allowedTypes[$mime];

                    $uploadedPath = $uploadDirectory . $proofName;

                    if (!move_uploaded_file($tmpPath, $uploadedPath)) {
                        $error = 'Bukti transaksi gagal disimpan.';
                    }
                }
            }
        }

        if (!$error) {
            try {
                $pdo->beginTransaction();

                // Hitung saldo khusus target yang dipilih
                if ($type === 'expense') {
                    $balanceQuery = $pdo->prepare("
                        SELECT COALESCE(
                            SUM(
                                CASE
                                    WHEN type = 'deposit' THEN amount
                                    ELSE -amount
                                END
                            ), 0
                        ) AS balance
                        FROM transactions
                        WHERE goal_id = ?
                    ");

                    $balanceQuery->execute([$goalId]);
                    $goalBalance = (float) $balanceQuery->fetch()['balance'];

                    if ((float) $amount > $goalBalance) {
                        throw new DomainException(
                            'Saldo target ini tidak mencukupi untuk pengeluaran tersebut.'
                        );
                    }
                }

                // Simpan transaksi beserta targetnya
                $query = $pdo->prepare("
                    INSERT INTO transactions
                    (user_id, goal_id, type, amount, description, transaction_date)
                    VALUES (?, ?, ?, ?, ?, ?)
                ");

                $query->execute([
                    $_SESSION['user_id'],
                    $goalId,
                    $type,
                    $amount,
                    $description,
                    $date
                ]);

                $transactionId = $pdo->lastInsertId();

                // Simpan bukti transaksi jika tersedia
                if ($proofName !== null) {
                    $proofQuery = $pdo->prepare("
                        INSERT INTO transaction_proofs
                        (transaction_id, file_name)
                        VALUES (?, ?)
                    ");

                    $proofQuery->execute([
                        $transactionId,
                        $proofName
                    ]);
                }

                $pdo->commit();

                header('Location: ../dashboard.php?success=transaction');
                exit;

            } catch (DomainException $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                if ($uploadedPath && file_exists($uploadedPath)) {
                    unlink($uploadedPath);
                }

                $error = $e->getMessage();

            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                if ($uploadedPath && file_exists($uploadedPath)) {
                    unlink($uploadedPath);
                }

                error_log($e->getMessage());
                $error = 'Transaksi gagal disimpan. Silakan coba lagi.';
            }
        } elseif ($uploadedPath && file_exists($uploadedPath)) {
            unlink($uploadedPath);
        }
    }
}

$today = date('Y-m-d');
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Transaksi | Little By Little</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/transaction.css">
</head>
<body>

<div class="transaction-page">
    <div class="transaction-card">

        <a href="../dashboard.php" class="back-link">
            ← Kembali ke Dashboard
        </a>

        <div class="form-heading">
            <span>♡</span>
            <p class="section-label">OUR LITTLE JOURNEY</p>
            <h1>Tambah Transaksi</h1>
            <p>Every little step counts.</p>
        </div>

        <?php if ($error): ?>
            <div class="form-error"><?= e($error) ?></div>
        <?php endif; ?>

        <?php if (count($goals) === 0): ?>

            <div class="form-error">
                Belum ada target tabungan. Buat target terlebih dahulu sebelum mencatat transaksi.
            </div>

            <a href="../goals/index.php" class="submit-button" style="display:block;text-align:center;text-decoration:none;">
                Buat Target Tabungan
            </a>

        <?php else: ?>

            <form method="POST" enctype="multipart/form-data">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= e($_SESSION['csrf_token']) ?>"
                >

                <label for="goal_id">Pilih Target Tabungan</label>
                <select id="goal_id" name="goal_id" required>
                    <option value="">-- Pilih target --</option>

                    <?php foreach ($goals as $goal): ?>
                        <option
                            value="<?= (int) $goal['id'] ?>"
                            <?= (string)($_POST['goal_id'] ?? '') === (string)$goal['id'] ? 'selected' : '' ?>
                        >
                            <?= e($goal['title']) ?>
                            — <?= e('Rp ' . number_format($goal['target_amount'], 0, ',', '.')) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <label>Jenis Transaksi</label>

                <div class="type-options">
                    <label class="type-option">
                        <input
                            type="radio"
                            name="type"
                            value="deposit"
                            <?= ($_POST['type'] ?? 'deposit') === 'deposit' ? 'checked' : '' ?>
                        >
                        <span>＋ Pemasukan</span>
                    </label>

                    <label class="type-option">
                        <input
                            type="radio"
                            name="type"
                            value="expense"
                            <?= ($_POST['type'] ?? '') === 'expense' ? 'checked' : '' ?>
                        >
                        <span>− Pengeluaran</span>
                    </label>
                </div>

                <label for="amount">Nominal Transaksi</label>
                <div class="amount-input">
                    <span>Rp</span>
                    <input
                        type="number"
                        id="amount"
                        name="amount"
                        min="1"
                        step="1"
                        placeholder="Contoh: 100000"
                        value="<?= e($_POST['amount'] ?? '') ?>"
                        required
                    >
                </div>

                <label for="description">Deskripsi</label>
                <textarea
                    id="description"
                    name="description"
                    rows="3"
                    placeholder="Contoh: Tabungan bulan Desember"
                ><?= e($_POST['description'] ?? '') ?></textarea>

                <label for="transaction_date">Tanggal Transaksi</label>
                <input
                    type="date"
                    id="transaction_date"
                    name="transaction_date"
                    value="<?= e($_POST['transaction_date'] ?? $today) ?>"
                    required
                >

                <label for="proof">Bukti Transaksi (Opsional)</label>
                <input
                    type="file"
                    id="proof"
                    name="proof"
                    accept=".jpg,.jpeg,.png,.webp"
                >

                <small class="file-note">
                    JPG, PNG, WEBP. Maksimal 3 MB.
                </small>

                <button type="submit" class="submit-button">
                    Simpan Transaksi ♡
                </button>

            </form>

        <?php endif; ?>

    </div>
</div>

</body>
</html>
