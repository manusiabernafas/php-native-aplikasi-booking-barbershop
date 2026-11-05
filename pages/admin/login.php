<?php
if (user()) redirect('antrean');
$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $u = q('SELECT * FROM users WHERE username = ?', [trim($_POST['username'] ?? '')])->fetch();
    if ($u && password_verify($_POST['password'] ?? '', $u['password'])) {
        session_regenerate_id(true);
        unset($u['password']);
        $_SESSION['user'] = $u;
        redirect('antrean');
    }
    $error = 'Username atau password salah.';
}
?>
<!DOCTYPE html>
<html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Masuk · <?= e(setting()['nama']) ?></title><link href="https://fonts.googleapis.com/css2?family=Oswald:wght@400;500;600&display=swap" rel="stylesheet"><link rel="stylesheet" href="assets/css/style.css"></head>
<body><div class="login-page"><form method="post" class="card login-box">
    <?= csrf_field() ?>
    <div class="brand"><span class="pole"><?= icon('scissors', 20) ?></span><div><strong><?= e(setting()['nama']) ?></strong><small>Panel kasir</small></div></div>
    <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
    <div style="margin-bottom:12px"><label>Username</label><input type="text" name="username" required autofocus></div>
    <div style="margin-bottom:18px"><label>Password</label><input type="password" name="password" required></div>
    <button class="btn btn-copper btn-block">Masuk</button>
    <div class="note">Akun demo: <b>admin</b> / <b>admin123</b> atau <b>kasir</b> / <b>admin123</b></div>
    <p style="text-align:center;margin:14px 0 0"><a href="<?= url('booking') ?>">Halaman booking pelanggan</a></p>
</form></div></body></html>
