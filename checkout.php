<?php
require_once 'includes/auth.php';
$u = current_user(); if (!$u) { header('Location: login.php'); exit; }
$error = ''; $done = (int)($_GET['done'] ?? 0);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $cart = json_decode($_POST['cart'] ?? '[]', true) ?: [];
    $addr = trim($_POST['address'] ?? ''); $method = $_POST['method'] ?? '';
    if (!$cart || $addr === '' || !in_array($method, ['bKash', 'Nagad', 'Cash on Delivery'], true)) $error = 'Add items, an address and a payment method.';
    else try {
        $conn->begin_transaction(); $total = 0; $rows = [];
        foreach ($cart as $c) {   // prices and stock always come from the database, never the browser
            $id = (int)$c['id']; $q = max(1, (int)$c['qty']);
            $st = $conn->prepare("SELECT p.price, i.quantity_available FROM products p JOIN inventory i ON i.product_id=p.product_id WHERE p.product_id=? FOR UPDATE");
            $st->bind_param('i', $id); $st->execute(); $r = $st->get_result()->fetch_assoc();
            if (!$r || $r['quantity_available'] < $q) throw new Exception('One of your items just went out of stock.');
            $rows[] = [$id, $q, $r['price']]; $total += $q * $r['price'];
        }
        $st = $conn->prepare("INSERT INTO orders (user_id,total_amount,status,shipping_address) VALUES (?,?,'Pending',?)");
        $st->bind_param('ids', $u['id'], $total, $addr); $st->execute(); $oid = $conn->insert_id;
        $it = $conn->prepare("INSERT INTO order_items (order_id,product_id,quantity,unit_price,subtotal) VALUES (?,?,?,?,?)");
        foreach ($rows as [$pid, $q, $pr]) { $sub = $q * $pr; $it->bind_param('iiidd', $oid, $pid, $q, $pr, $sub); $it->execute(); }
        $ps = 'Pending';
        $py = $conn->prepare("INSERT INTO payments (order_id,payment_method,amount,status) VALUES (?,?,?,?)");
        $py->bind_param('isds', $oid, $method, $total, $ps); $py->execute();
        $conn->commit(); header('Location: ' . ($method === 'Cash on Delivery' ? "checkout.php?done=$oid" : "pay.php?order=$oid")); exit;
    } catch (Throwable $ex) { $conn->rollback(); $error = $ex->getMessage(); }
}
$title = 'Checkout'; include 'includes/header.php';
?>
<main class="auth">
<?php if ($done): ?>
  <div class="auth-card"><h1>Order #<?= $done ?> placed</h1>
    <p class="sub">Thank you. We are preparing your pieces.</p>
    <a class="primary-button wide" href="invoice.php?id=<?= $done ?>">View invoice</a>
    <a class="primary-button wide" href="index.php">Keep browsing</a></div>
  <script>localStorage.removeItem('ll_cart')</script>
<?php else: ?>
  <form method="post" class="auth-card" id="coForm">
    <h1>Checkout</h1>
    <div id="coLines" class="drawer-body"></div>
    <div class="total"><span>Total</span><strong id="coTotal"></strong></div>
    <?php if ($error): ?><div class="alert"><?= e($error) ?></div><?php endif; ?>
    <input type="hidden" name="cart" id="coCart">
    <label>Shipping address<input name="address" required></label>
    <label>Payment method<select name="method" class="sel"><option>bKash</option><option>Nagad</option><option>Cash on Delivery</option></select></label>
    <button class="primary-button wide" type="submit">Place order</button>
  </form>
  <script>
    const c = JSON.parse(localStorage.getItem('ll_cart') || '[]');
    document.getElementById('coCart').value = JSON.stringify(c);
    document.getElementById('coLines').innerHTML = c.length ? c.map(i => `<div class="line"><span>${i.name} × ${i.qty}</span><b>৳${(i.price*i.qty).toFixed(2)}</b></div>`).join('') : '<p class="muted-note">Your cart is empty.</p>';
    document.getElementById('coTotal').textContent = '৳' + c.reduce((n, i) => n + i.price * i.qty, 0).toFixed(2);
  </script>
<?php endif; ?>
</main>
<?php include 'includes/footer.php'; ?>