<?php
require_once '../includes/auth.php';
require_staff();
$one = fn($sql) => $conn->query($sql)->fetch_row()[0] ?? 0;
$revenue   = $one("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status='Paid'");
$orders    = $one("SELECT COUNT(*) FROM orders");
$customers = $one("SELECT COUNT(*) FROM users WHERE role_id=(SELECT role_id FROM roles WHERE role_name='Customer')");
$lowStock  = $one("SELECT COUNT(*) FROM inventory WHERE quantity_available<=10");
$status = $conn->query("SELECT status, COUNT(*) n FROM orders GROUP BY status ORDER BY n DESC")->fetch_all(MYSQLI_ASSOC);
$top = $conn->query("SELECT p.product_name, SUM(oi.quantity) units, SUM(oi.subtotal) sales
    FROM order_items oi INNER JOIN products p ON p.product_id=oi.product_id
    GROUP BY p.product_id, p.product_name ORDER BY units DESC LIMIT 5")->fetch_all(MYSQLI_ASSOC);
$recent = $conn->query("SELECT o.order_id, u.full_name, o.order_date, o.total_amount, o.status, pay.status AS pay_status
    FROM orders o INNER JOIN users u ON u.user_id=o.user_id
    LEFT JOIN payments pay ON pay.order_id=o.order_id ORDER BY o.order_date DESC LIMIT 8")->fetch_all(MYSQLI_ASSOC);
$maxStatus = max(array_column($status, 'n') ?: [1]); $maxUnits = max(array_column($top, 'units') ?: [1]);
$root = '../'; $title = 'Dashboard'; include '../includes/header.php';
?>
<main class="dash">
  <h1>Store overview</h1>
  <div class="stats">
    <div class="stat"><span>Paid revenue</span><b>৳<?= number_format($revenue, 2) ?></b></div>
    <div class="stat"><span>Orders</span><b><?= (int)$orders ?></b></div>
    <div class="stat"><span>Customers</span><b><?= (int)$customers ?></b></div>
    <div class="stat warn"><span>Low stock items</span><b><?= (int)$lowStock ?></b></div>
  </div>
  <div class="panels">
    <section class="panel"><h2>Orders by status</h2>
      <?php foreach ($status as $s): ?>
        <div class="bar-row"><span><?= e($s['status']) ?></span>
          <div class="bar"><i style="width:<?= $s['n'] / $maxStatus * 100 ?>%"></i></div><b><?= $s['n'] ?></b></div>
      <?php endforeach; ?>
    </section>
    <section class="panel"><h2>Best sellers</h2>
      <?php foreach ($top as $t): ?>
        <div class="bar-row"><span><?= e($t['product_name']) ?></span>
          <div class="bar"><i style="width:<?= $t['units'] / $maxUnits * 100 ?>%"></i></div><b><?= $t['units'] ?></b></div>
      <?php endforeach; ?>
    </section>
  </div>
  <section class="panel"><h2>Recent orders</h2>
    <div class="table-wrap"><table>
      <tr><th>#</th><th>Customer</th><th>Date</th><th>Total</th><th>Order</th><th>Payment</th></tr>
      <?php foreach ($recent as $r): ?>
        <tr><td><?= $r['order_id'] ?></td><td><?= e($r['full_name']) ?></td>
          <td><?= date('d M Y', strtotime($r['order_date'])) ?></td><td>৳<?= number_format($r['total_amount'], 2) ?></td>
          <td><span class="pill <?= strtolower($r['status']) ?>"><?= e($r['status']) ?></span></td>
          <td><?= e($r['pay_status'] ?? 'Unpaid') ?></td></tr>
      <?php endforeach; ?>
    </table></div>
  </section>
</main>
<?php include '../includes/footer.php'; ?>