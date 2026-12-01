<?php

require_once __DIR__ . '/../../php/auth.php';

sopheaStartSession();

if (sopheaAdminAuthenticated()) {
    header('Location: index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $password = (string) ($_POST['password'] ?? '');
    $token = (string) ($_POST['csrf_token'] ?? '');

    if (!sopheaVerifyCsrf($token)) {
        $error = 'Your session expired. Please try again.';
    } elseif (sopheaLogin($password)) {
        header('Location: index.php');
        exit;
    } else {
        $error = 'Incorrect password. Please try again.';
    }
}

$csrfToken = sopheaCsrfToken();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>SOPHEA | Administration</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            background: #f5f2ec;
            color: #252525;
            font-family: Arial, Helvetica, sans-serif;
        }

        .login-container {
            width: 100%;
            max-width: 420px;
            padding: 48px 36px;
            background: #fffdf9;
            border: 1px solid #e5e0d8;
            text-align: center;
        }

        .brand {
            margin: 0 0 12px;
            font-size: 30px;
            font-weight: 400;
            letter-spacing: 8px;
        }

        .subtitle {
            margin: 0 0 40px;
            color: #777;
            font-size: 11px;
            letter-spacing: 3px;
            text-transform: uppercase;
        }

        label {
            display: block;
            margin-bottom: 10px;
            text-align: left;
            font-size: 12px;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        input[type="password"] {
            width: 100%;
            height: 48px;
            padding: 12px;
            border: 1px solid #d8d3cc;
            border-radius: 0;
            background: #fff;
            font-size: 15px;
        }

        input:focus {
            outline: 1px solid #252525;
        }

        button {
            width: 100%;
            height: 48px;
            margin-top: 22px;
            border: none;
            background: #252525;
            color: #fff;
            font-size: 12px;
            letter-spacing: 2px;
            text-transform: uppercase;
            cursor: pointer;
        }

        button:hover {
            background: #444;
        }

        .error {
            margin-bottom: 20px;
            padding: 12px;
            background: #f8e9e6;
            color: #8c3026;
            font-size: 13px;
        }

        .footer {
            margin-top: 30px;
            color: #888;
            font-size: 11px;
        }
    </style>
</head>

<body>

    <main class="login-container">

        <h1 class="brand">SOPHEA</h1>

        <p class="subtitle">Administration</p>

        <?php if ($error !== ''): ?>
            <div class="error" role="alert">
                <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="login.php">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"
            >

            <label for="password">Administrator Password</label>

            <input
                type="password"
                id="password"
                name="password"
                required
                autofocus
                autocomplete="current-password"
            >

            <button type="submit">Sign In</button>

        </form>

        <p class="footer">Private Access · SOPHEA</p>

    </main>

</body>
</html>