
<?php

session_start();

require_once '../config/database.php';

if (isset($_SESSION['user_id'])) {
    header("Location: ../dashboard.php");
    exit;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        $error = "Permintaan tidak valid. Silakan coba lagi.";
    } else {

        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        $query = $pdo->prepare(
            "SELECT * FROM users WHERE username = ? LIMIT 1"
        );

        $query->execute([$username]);

        $user = $query->fetch();

        if ($user && password_verify($password, $user['password'])) {

            session_regenerate_id(true);

            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];

            header("Location: ../dashboard.php");
            exit;

        } else {
            $error = "Username atau password salah.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login | Little By Little</title>

    <link rel="stylesheet" href="../assets/css/login.css">
</head>
<body>

<div class="login-container">

    <div class="heart">♡</div>

    <h1>Little By Little</h1>

    <p class="subtitle">
        Welcome back to our little journey.
    </p>

    <div class="divider"></div>

    <h2>Welcome Back!</h2>

    <p class="description">
        Let's continue saving our dreams together.
    </p>

    <?php if ($error): ?>
        <div class="error">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <form method="POST">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>"
        >

        <label>Username</label>

        <input
            type="text"
            name="username"
            placeholder="Enter your username"
            required
            autocomplete="username"
        >

        <label>Password</label>

        <input
            type="password"
            name="password"
            placeholder="Enter your password"
            required
            autocomplete="current-password"
        >

        <button type="submit">
            Login to Our Journey ♡
        </button>

    </form>

    <footer>
        Made with love, for our future.
    </footer>

</div>

</body>
</html>
