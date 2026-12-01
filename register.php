<?php
require_once 'includes/auth.php';
$errors = []; $f = ['full_name'=>'','username'=>'','email'=>'','phone'=>'','address'=>''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($f as $k => $_) $f[$k] = trim($_POST[$k] ?? '');
    $pw = $_POST['password'] ?? '';
    if ($f['full_name'] === '') $errors[] = 'Enter your full name.';
    if (!preg_match('/^[A-Za-z0-9_]{3,30}$/', $f['username'])) $errors[] = 'Username must be 3-30 letters, numbers or underscores.';
    if (!filter_var($f['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email address.';
    if (strlen($pw) < 6) $errors[] = 'Password must be at least 6 characters.';
    if (!$errors) {
        $h = password_hash($pw, PASSWORD_DEFAULT);
        $st = $conn->prepare("INSERT INTO users (role_id,username,email,password,full_name,phone,address) VALUES (2,?,?,?,?,?,?)");
        $st->bind_param('ssssss', $f['username'], $f['email'], $h, $f['full_name'], $f['phone'], $f['address']);
        try { $st->execute(); header('Location: login.php?registered=1'); exit; }
        catch (mysqli_sql_exception $ex) { $errors[] = 'That username or email is already taken.'; }
    }
}
$title = 'Sign up'; include 'includes/header.php';
?>
<main class="auth">
  <form method="post" class="auth-card" novalidate>
    <h1>Create your account</h1>
    <p class="sub">Customer accounts can browse, save a cart and place orders.</p>
    <?php foreach ($errors as $er): ?><div class="alert"><?= e($er) ?></div><?php endforeach; ?>
    <label>Full name<input name="full_name" required value="<?= e($f['full_name']) ?>"></label>
    <div class="two">
      <label>Username<input name="username" required value="<?= e($f['username']) ?>"></label>
      <label>Phone<input name="phone" value="<?= e($f['phone']) ?>"></label>
    </div>
    <label>Email<input type="email" name="email" required value="<?= e($f['email']) ?>"></label>
    <label>Address<input name="address" value="<?= e($f['address']) ?>"></label>
    <label>Password<input type="password" name="password" required minlength="6"></label>
    <button class="primary-button wide" type="submit">Create account</button>
    <p class="alt">Already registered? <a href="login.php">Log in</a></p>
  </form>
</main>
<?php include 'includes/footer.php'; ?>