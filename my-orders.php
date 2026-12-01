<?php
require_once 'includes/auth.php';
$u = current_user(); if (!$u) { header('Location: login.php'); exit; }
$st = $conn->prepare("SELECT o.order_id, o.order_date, o.total_amount, o.status, pay.payment_method, pay.status ps,
  (SELECT SUM(quantity) FROM order_items WHERE order_id=o.order_id) items
  FROM orders o LEFT JOIN payments pay ON pay.order_id=o.order_id WHERE o.user_id=? ORDER BY o.order_date DESC");
$st->bind_param('i', $u['id']); $st->execute(); $rows = $st->get_result()->fetch_all(MYSQLI_ASSOC);
$title = 'My orders'; include 'includes/header.php';
?>
<main class="dash"><h1>My orders</h1>
<?php if (!$rows): ?><section class="panel"><p class="muted-note">You haven't ordered anything yet.</p><a class="primary-button" href="index.php#collection">Browse the collection</a></section>
<?php else: ?><section class="panel"><div class="table-wrap"><table>
  <tr><th>Order</th><th>Date</th><th>Items</th><th>Total</th><th>Payment</th><th>Status</th><th></th></tr>
  <?php foreach ($rows as $r): ?>
  <tr><td>#<?= $r['order_id'] ?></td><td><?= date('d M Y', strtotime($r['order_date'])) ?></td><td><?= (int)$r['items'] ?></td>
    <td>৳<?= number_format($r['total_amount'], 2) ?></td><td><?= e(($r['payment_method'] ?? '-') . ' · ' . ($r['ps'] ?? 'Unpaid')) ?></td>
    <td><span class="pill <?= strtolower($r['status']) ?>"><?= e($r['status']) ?></span></td>
    <td><a class="add-button" style="text-decoration:none" href="invoice.php?id=<?= $r['order_id'] ?>">Invoice</a>
      <?php if (($r['ps'] ?? '') === 'Pending' && $r['payment_method'] !== 'Cash on Delivery' && $r['status'] !== 'Cancelled'): ?>
        <a class="add-button" style="text-decoration:none" href="pay.php?order=<?= $r['order_id'] ?>">Pay now</a><?php endif; ?></td></tr>
  <?php endforeach; ?></table></div></section><?php endif; ?>
</main>
<?php include 'includes/footer.php'; ?>