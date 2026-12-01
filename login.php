<?php
require_once 'includes/auth.php';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = trim($_POST['identity'] ?? ''); $pw = $_POST['password'] ?? '';
    $st = $conn->prepare("SELECT u.user_id,u.full_name,u.password,r.role_name FROM users u JOIN roles r ON r.role_id=u.role_id WHERE u.username=? OR u.email=?");
    $st->bind_param('ss', $id, $id); $st->execute();
    $row = $st->get_result()->fetch_assoc();
    // accepts hashed passwords, and upgrades the plain demo passwords on first login
    $ok = $row && (password_verify($pw, $row['password']) || hash_equals($row['password'], $pw));
    if ($ok) {
        if (!password_get_info($row['password'])['algo']) {
            $h = password_hash($pw, PASSWORD_DEFAULT);
            $up = $conn->prepare("UPDATE users SET password=? WHERE user_id=?");
            $up->bind_param('si', $h, $row['user_id']); $up->execute();
        }
        session_regenerate_id(true);
        $_SESSION['user'] = ['id'=>$row['user_id'],'name'=>$row['full_name'],'role'=>$row['role_name']];
        header('Location: ' . (in_array($row['role_name'], ['Admin','Staff']) ? 'admin/dashboard.php' : 'index.php')); exit;
    }
    $error = 'Username or password is incorrect.';
}
$title = 'Log in'; include 'includes/header.php';
?>
<main class="auth">
  <form method="post" class="auth-card" novalidate>
    <h1>Welcome back</h1>
    <p class="sub">Log in to see your orders and check out faster.</p>
    <?php if ($error): ?><div class="alert"><?= e($error) ?></div><?php endif; ?>
    <label>Username or email<input name="identity" required autofocus value="<?= e($_POST['identity'] ?? '') ?>"></label>
    <label>Password<input type="password" name="password" required></label>
    <button class="primary-button wide" type="submit">Log in</button>
    <p class="alt">New here? <a href="register.php">Create an account</a></p>
  </form>
</main>
<?php include 'includes/footer.php'; ?>