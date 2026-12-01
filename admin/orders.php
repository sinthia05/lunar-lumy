<?php
require_once '../includes/auth.php'; require_staff();
$statuses = ['Pending', 'Processing', 'Shipped', 'Delivered', 'Cancelled'];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($_POST['status'] ?? '', $statuses, true)) {
    $id = (int)$_POST['order_id']; $s = $_POST['status'];
    $conn->begin_transaction();
    $st = $conn->prepare("UPDATE orders SET status=? WHERE order_id=?"); $st->bind_param('si', $s, $id); $st->execute();
    if ($s === 'Delivered') { $p = $conn->prepare("UPDATE payments SET status='Paid' WHERE order_id=? AND status='Pending'"); $p->bind_param('i', $id); $p->execute(); }
    $conn->commit(); header('Location: ' . $_SERVER['REQUEST_URI']); exit;
}
$fs = $_GET['status'] ?? ''; $q = trim($_GET['q'] ?? ''); $qn = (int)$q;
$st = $conn->prepare("SELECT o.order_id, u.full_name, o.order_date, o.total_amount, o.status, pay.payment_method, pay.status ps
  FROM orders o JOIN users u ON u.user_id=o.user_id LEFT JOIN payments pay ON pay.order_id=o.order_id
  WHERE (?='' OR o.status=?) AND (u.full_name LIKE CONCAT('%',?,'%') OR o.order_id=?) ORDER BY o.order_date DESC");
$st->bind_param('sssi', $fs, $fs, $q, $qn); $st->execute(); $rows = $st->get_result()->fetch_all(MYSQLI_ASSOC);
$root = '../'; $title = 'Orders'; include '../includes/header.php';
?>
<main class="dash"><h1>Orders</h1>
  <form class="panel form-grid" method="get">
    <label>Search customer or order #<input name="q" value="<?= e($q) ?>"></label>
    <label>Status<select name="status"><option value="">All</option><?php foreach ($statuses as $s): ?><option <?= $fs === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?></select></label>
    <label>&nbsp;<button class="primary-button wide">Filter</button></label>
  </form>
  <section class="panel"><div class="table-wrap"><table>
    <tr><th>#</th><th>Customer</th><th>Date</th><th>Total</th><th>Payment</th><th>Status</th></tr>
    <?php foreach ($rows as $r): ?>
    <tr><td><a href="../invoice.php?id=<?= $r['order_id'] ?>"><?= $r['order_id'] ?></a></td><td><?= e($r['full_name']) ?></td><td><?= date('d M Y', strtotime($r['order_date'])) ?></td>
      <td>৳<?= number_format($r['total_amount'], 2) ?></td><td><?= e(($r['payment_method'] ?? '-') . ' · ' . ($r['ps'] ?? 'Unpaid')) ?></td>
      <td><form method="post"><input type="hidden" name="order_id" value="<?= $r['order_id'] ?>">
        <select name="status" onchange="this.form.submit()"><?php foreach ($statuses as $s): ?><option <?= $r['status'] === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?></select></form></td></tr>
    <?php endforeach; if (!$rows): ?><tr><td colspan="6">No orders match.</td></tr><?php endif; ?>
  </table></div></section></main>
<?php include '../includes/footer.php'; ?>