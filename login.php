<?php
session_start();
require_once 'db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = isset($_POST['action']) ? $_POST['action'] : '';
    $login = isset($_POST['login']) ? trim($_POST['login']) : '';
    $password = isset($_POST['password']) ? trim($_POST['password']) : '';

    if ($login === '' || $password === '') {
        $error = 'Please fill in both login and password.';
    } elseif ($action === 'login') {
        $stmt = $pdo->prepare('SELECT id, login, password, is_admin FROM users WHERE login = :login');
        $stmt->execute([':login' => $login]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['login'] = $user['login'];
            $_SESSION['is_admin'] = (int)$user['is_admin'];

            if ($user['is_admin'] == 1) {
                header('Location: admin.php');
            } else {
                header('Location: index.php');
            }
            exit;
        }

        $error = 'Invalid login or password.';
    } elseif ($action === 'register') {
        $stmt = $pdo->prepare('SELECT id FROM users WHERE login = :login');
        $stmt->execute([':login' => $login]);

        if ($stmt->fetch()) {
            $error = 'This login is already taken. Please choose another one.';
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare('INSERT INTO users (login, password, is_admin) VALUES (:login, :password, 0)');
            $stmt->execute([
                ':login' => $login,
                ':password' => $hashed_password,
            ]);
            $error = 'Registration successful. You can now sign in.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign In / Sign Up — MangaLib</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <style>
        body { background: #1a1a2e; }
        .card { background: #16213e; color: #eee; border: 1px solid #0f3460; }
        .card-header { background: #0f3460; }
        .form-control { background: #1a1a2e; color: #eee; border-color: #0f3460; }
        .form-control:focus { background: #1a1a2e; color: #eee; border-color: #e94560; }
    </style>
</head>
<body class="d-flex align-items-center justify-content-center min-vh-100">

<div class="container" style="max-width: 420px;">
    <h1 class="text-center text-light mb-4">📚 MangaLib</h1>

    <?php if ($error): ?>
        <div class="alert alert-warning"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="card mb-3">
        <div class="card-header">Sign in</div>
        <div class="card-body">
            <form action="" method="post">
                <input type="hidden" name="action" value="login">

                <div class="mb-3">
                    <label class="form-label">Login</label>
                    <input type="text" name="login" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Password</label>
                    <input type="password" name="password" class="form-control" required>
                </div>
                <button type="submit" class="btn btn-danger w-100">Sign in</button>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header">Sign up</div>
        <div class="card-body">
            <form action="" method="post">
                <input type="hidden" name="action" value="register">
                <div class="mb-3">
                    <label class="form-label">Choose a login</label>
                    <input type="text" name="login" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Choose a password</label>
                    <input type="password" name="password" class="form-control" required>
                </div>
                <button type="submit" class="btn btn-outline-light w-100">Create account</button>
            </form>
        </div>
    </div>
</div>

</body>
</html>
