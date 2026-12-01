<?php
require_once 'includes/auth.php';
$u = current_user(); if (!$u) { header('Location: login.php'); exit; }
$id = (int)($_GET['id'] ?? 0); $staff = is_staff() ? 1 : 0;
$st = $conn->prepare("SELECT o.*, u.full_name, u.email, u.phone, pay.payment_method, pay.status ps, pay.payment_date
  FROM orders o JOIN users u ON u.user_id=o.user_id LEFT JOIN payments pay ON pay.order_id=o.order_id
  WHERE o.order_id=? AND (o.user_id=? OR ?)");
$st->bind_param('iii', $id, $u['id'], $staff); $st->execute(); $o = $st->get_result()->fetch_assoc();
if (!$o) { header('Location: my-orders.php'); exit; }
$it = $conn->prepare("SELECT p.product_name, oi.quantity, oi.unit_price, oi.subtotal FROM order_items oi JOIN products p ON p.product_id=oi.product_id WHERE oi.order_id=?");
$it->bind_param('i', $id); $it->execute(); $items = $it->get_result()->fetch_all(MYSQLI_ASSOC);
$title = 'Invoice'; include 'includes/header.php';
?>
<main class="inv-wrap">
  <div class="invoice">
    <div class="inv-top"><div><h1>Lunar <span>&</span> Lumy</h1><p>Jewelry & Accessories</p></div>
      <div class="inv-meta"><h2>INVOICE</h2><p>No. LL-<?= str_pad($o['order_id'], 5, '0', STR_PAD_LEFT) ?></p><p><?= date('d M Y, h:i A', strtotime($o['order_date'])) ?></p></div></div>
    <div class="inv-cols">
      <div><small>Billed to</small><p><b><?= e($o['full_name']) ?></b><br><?= e($o['email']) ?><br><?= e($o['phone'] ?? '') ?></p></div>
      <div><small>Ship to</small><p><?= e($o['shipping_address']) ?></p></div>
      <div><small>Payment</small><p><?= e($o['payment_method'] ?? 'None') ?><br><?= e($o['ps'] ?? 'Unpaid') ?></p><p>Order: <span class="pill <?= strtolower($o['status']) ?>"><?= e($o['status']) ?></span></p></div>
    </div>
    <table><tr><th>Item</th><th>Qty</th><th>Unit price</th><th>Subtotal</th></tr>
      <?php foreach ($items as $i): ?><tr><td><?= e($i['product_name']) ?></td><td><?= (int)$i['quantity'] ?></td>
        <td>৳<?= number_format($i['unit_price'], 2) ?></td><td>৳<?= number_format($i['subtotal'], 2) ?></td></tr><?php endforeach; ?>
      <tr class="grand"><td colspan="3">Total</td><td>৳<?= number_format($o['total_amount'], 2) ?></td></tr>
    </table>
    <p class="thanks">Thank you for shopping with Lunar & Lumy.</p>
  </div>
  <div class="inv-actions no-print"><button class="primary-button" style="border:0;cursor:pointer" onclick="print()">Print / Save as PDF</button>
    <a class="add-button" href="my-orders.php" style="text-decoration:none">Back to orders</a></div>
</main>
<?php include 'includes/footer.php'; ?>