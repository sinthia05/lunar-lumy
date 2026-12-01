<?php
require_once '../includes/auth.php'; require_admin();
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['product_id'] ?? 0);
    try {
        if (($_POST['action'] ?? '') === 'delete') {
            $conn->begin_transaction();
            foreach (["DELETE FROM inventory WHERE product_id=?", "DELETE FROM products WHERE product_id=?"] as $sql) { $d = $conn->prepare($sql); $d->bind_param('i', $id); $d->execute(); }
            $conn->commit(); $msg = 'Product deleted.';
        } else {
            $cat = (int)$_POST['category_id']; $name = trim($_POST['product_name']); $desc = trim($_POST['description']);
            $price = (float)$_POST['price']; $img = trim($_POST['image_url']); $qty = max(0, (int)$_POST['qty']);
            if ($name === '' || $price < 0 || !$cat) throw new Exception('Name, category and a valid price are required.');
            if (!empty($_FILES['image']['name']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                $f = $_FILES['image']; $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
                $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
                if (!$ext || $f['size'] > 2 * 1024 * 1024) throw new Exception('Photo must be a JPG, PNG or WebP under 2 MB.');
                $dir = __DIR__ . '/../assets/img/products/'; if (!is_dir($dir)) mkdir($dir, 0777, true);
                $fn = bin2hex(random_bytes(8)) . '.' . $ext; move_uploaded_file($f['tmp_name'], $dir . $fn); $img = 'assets/img/products/' . $fn;
            }
            $conn->begin_transaction();
            if ($id) { $s = $conn->prepare("UPDATE products SET category_id=?,product_name=?,description=?,price=?,image_url=NULLIF(?,'') WHERE product_id=?"); $s->bind_param('issdsi', $cat, $name, $desc, $price, $img, $id); $s->execute(); }
            else { $s = $conn->prepare("INSERT INTO products (category_id,product_name,description,price,image_url) VALUES (?,?,?,?,NULLIF(?,''))"); $s->bind_param('issds', $cat, $name, $desc, $price, $img); $s->execute(); $id = $conn->insert_id; }
            $i = $conn->prepare("INSERT INTO inventory (product_id,quantity_available) VALUES (?,?) ON DUPLICATE KEY UPDATE quantity_available=VALUES(quantity_available)");
            $i->bind_param('ii', $id, $qty); $i->execute(); $conn->commit(); $msg = 'Product saved.';
        }
    } catch (Throwable $ex) {
        $conn->rollback();
        $msg = str_contains($ex->getMessage(), 'foreign key') ? 'This product is in past orders, so it cannot be deleted.' : $ex->getMessage();
    }
}
$cats = $conn->query("SELECT category_id, category_name FROM categories ORDER BY category_name")->fetch_all(MYSQLI_ASSOC);
$rows = $conn->query("SELECT p.*, c.category_name, COALESCE(i.quantity_available,0) qty FROM products p JOIN categories c ON c.category_id=p.category_id LEFT JOIN inventory i ON i.product_id=p.product_id ORDER BY p.product_id DESC")->fetch_all(MYSQLI_ASSOC);
$root = '../'; $title = 'Products'; include '../includes/header.php';
?>
<main class="dash"><h1>Products</h1>
  <?php if ($msg): ?><div class="alert"><?= e($msg) ?></div><?php endif; ?>
  <form class="panel" method="post" id="pf" enctype="multipart/form-data"><h2 id="ft">Add a product</h2><input type="hidden" name="product_id" value="0">
    <div class="form-grid">
      <label>Name<input name="product_name" required></label>
      <label>Category<select name="category_id"><?php foreach ($cats as $c): ?><option value="<?= $c['category_id'] ?>"><?= e($c['category_name']) ?></option><?php endforeach; ?></select></label>
      <label>Price (৳)<input name="price" type="number" step="0.01" min="0" required></label>
      <label>Stock<input name="qty" type="number" min="0" value="0"></label>
      <label>Photo (JPG, PNG, WebP, max 2 MB)<input type="file" name="image" accept="image/*"></label><input type="hidden" name="image_url">
    </div>
    <label style="margin-top:14px">Description<textarea name="description" rows="2"></textarea></label>
    <div class="btn-row"><button class="primary-button" style="border:0;cursor:pointer">Save product</button><button type="button" class="add-button" id="clr">Clear</button></div>
  </form>
  <section class="panel"><input id="ps" placeholder="Search products" style="margin-bottom:14px"><div class="table-wrap"><table id="pt">
    <tr><th></th><th>Name</th><th>Category</th><th>Price</th><th>Stock</th><th></th></tr>
    <?php foreach ($rows as $r): ?>
    <tr><td><?php if ($r['image_url']): ?><img class="thumb" src="../<?= e($r['image_url']) ?>" alt=""><?php endif; ?></td><td><?= e($r['product_name']) ?></td><td><?= e($r['category_name']) ?></td><td>৳<?= number_format($r['price'], 2) ?></td><td><?= (int)$r['qty'] ?></td>
      <td><button class="add-button ed" data-p="<?= e(json_encode($r)) ?>">Edit</button>
        <form method="post" style="display:inline" onsubmit="return confirm('Delete this product?')"><input type="hidden" name="action" value="delete"><input type="hidden" name="product_id" value="<?= $r['product_id'] ?>"><button class="add-button danger">Delete</button></form></td></tr>
    <?php endforeach; ?></table></div></section></main>
<script>
const f = document.getElementById('pf');
document.querySelectorAll('.ed').forEach(b => b.onclick = () => { const p = JSON.parse(b.dataset.p);
  f.product_id.value = p.product_id; f.product_name.value = p.product_name; f.category_id.value = p.category_id; f.price.value = p.price;
  f.qty.value = p.qty; f.image_url.value = p.image_url || ''; f.description.value = p.description || '';
  document.getElementById('ft').textContent = 'Edit product'; scrollTo({top: 0, behavior: 'smooth'}); });
document.getElementById('clr').onclick = () => { f.reset(); f.product_id.value = 0; document.getElementById('ft').textContent = 'Add a product'; };
document.getElementById('ps').oninput = e => document.querySelectorAll('#pt tr').forEach((r, i) => { if (i) r.hidden = !r.textContent.toLowerCase().includes(e.target.value.toLowerCase()); });
</script>
<?php include '../includes/footer.php'; ?>