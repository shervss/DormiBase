<?php
/** Login page, for all roles. */
require 'includes/init.php';

if (current_user()) {
    redirect('index.php');
}

$error = '';
if (form_submitted()) {
    $user = fetch_one('SELECT * FROM users WHERE username = ?', [post_text('username', 50)]);

    if (!$user || !password_verify((string) ($_POST['password'] ?? ''), $user['password_hash'])) {
        $error = 'Incorrect username or password.';
    } elseif (!$user['is_active']) {
        $error = 'This account is disabled. Please contact the administrator.';
    } else {
        session_regenerate_id(true); // new session ID after login, for security
        $_SESSION['user_id'] = $user['user_id'];
        redirect(home_page($user));
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Log in · <?= APP_NAME ?></title>
    <link rel="icon" href="assets/img/icon.png">
    <link rel="stylesheet" href="assets/vendor/bootstrap.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<main class="login-page">
    <form class="login-card" method="post">
        <div class="brand mb-4">
            <img src="assets/img/logo.png" alt="<?= APP_NAME ?>">
            <span><?= e(DORM_NAME) ?></span>
        </div>
        <h1 class="h4 mb-3">Log in</h1>
        <?php if ($error): ?>
            <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
        <?php endif; ?>
        <?= csrf_field() ?>
        <div class="mb-3">
            <label class="form-label" for="username">Username</label>
            <input class="form-control" id="username" name="username" maxlength="50"
                   value="<?= e(post_text('username', 50)) ?>" autocomplete="username" required autofocus>
        </div>
        <div class="mb-4">
            <label class="form-label" for="password">Password</label>
            <input class="form-control" id="password" name="password" type="password"
                   autocomplete="current-password" required>
        </div>
        <button class="btn btn-primary w-100" type="submit">Log in</button>
        <p class="muted small mt-3 mb-0">Forgot your password? Ask the administrator or caretaker to reset it. New tenants receive their login from the office.</p>
    </form>
</main>
</body>
</html>
