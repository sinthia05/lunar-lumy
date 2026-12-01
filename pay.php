<?php
require_once 'includes/auth.php';
$u = current_user(); if (!$u) { header('Location: login.php'); exit; }
$oid = (int)($_GET['order'] ?? 0);
$st = $conn->prepare("SELECT o.total_amount, p.payment_method, p.status FROM orders o JOIN payments p ON p.order_id=o.order_id WHERE o.order_id=? AND o.user_id=?");
$st->bind_param('ii', $oid, $u['id']); $st->execute(); $o = $st->get_result()->fetch_assoc();
if (!$o) { header('Location: index.php'); exit; }
$paid = $o['status'] === 'Paid'; $err = '';
if (!$paid && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $num = preg_replace('/\D/', '', $_POST['wallet'] ?? ''); $pin = $_POST['pin'] ?? '';
    if (!preg_match('/^01\d{9}$/', $num)) $err = 'Enter a valid 11-digit number starting with 01.';
    elseif (!preg_match('/^\d{5}$/', $pin)) $err = 'PIN must be 5 digits.';  // demo only: the PIN is never stored
    else {
        $conn->begin_transaction();
        $a = $conn->prepare("UPDATE payments SET status='Paid', payment_date=NOW() WHERE order_id=?"); $a->bind_param('i', $oid); $a->execute();
        $b = $conn->prepare("UPDATE orders SET status='Processing' WHERE order_id=? AND status='Pending'"); $b->bind_param('i', $oid); $b->execute();
        $conn->commit(); header("Location: pay.php?order=$oid"); exit;
    }
}
$m = $o['payment_method']; $title = 'Payment'; include 'includes/header.php';
?>
<main class="auth"><div class="auth-card pay <?= strtolower($m) ?>">
<script>localStorage.removeItem('ll_cart')</script>
<?php if ($paid): ?>
  <h1>Payment received</h1><p class="sub">Order #<?= $oid ?> is paid with <?= e($m) ?>. We are preparing it now.</p>
  <a class="primary-button wide" href="invoice.php?id=<?= $oid ?>">View invoice</a>
  <a class="primary-button wide" href="index.php">Keep browsing</a>
<?php else: ?>
  <h1>Pay with <?= e($m) ?></h1>
  <p class="sub">Order #<?= $oid ?> · <b>৳<?= number_format($o['total_amount'], 2) ?></b></p>
  <div class="demo">Demo payment page. No real money moves and the PIN is not saved.</div>
  <?php if ($err): ?><div class="alert"><?= e($err) ?></div><?php endif; ?>
  <form method="post" id="pf" novalidate>
    <div id="s1"><label><?= e($m) ?> account number<input name="wallet" inputmode="numeric" placeholder="01XXXXXXXXX" maxlength="11"></label>
      <button type="button" class="primary-button wide" id="next">Continue</button></div>
    <div id="s2" hidden><label>Enter your 5-digit PIN<input name="pin" type="password" inputmode="numeric" maxlength="5"></label>
      <button class="primary-button wide" type="submit">Confirm payment</button></div>
  </form>
  <script>
    const f = document.getElementById('pf');
    document.getElementById('next').onclick = () => { if (/^01\d{9}$/.test(f.wallet.value)) { s1.hidden = true; s2.hidden = false; f.pin.focus(); } else f.wallet.focus(); };
    <?php if ($err && !empty($_POST['wallet'])): ?>s1.hidden = true; s2.hidden = false;<?php endif; ?>
  </script>
<?php endif; ?>
</div></main>
<?php include 'includes/footer.php'; ?>