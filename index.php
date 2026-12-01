<?php
require_once 'includes/auth.php';
$products = $conn->query("SELECT p.product_id,p.product_name,p.description,p.price,p.image_url,c.category_name,
        COALESCE(i.quantity_available,0) AS stock
    FROM products p
    INNER JOIN categories c ON c.category_id=p.category_id
    LEFT JOIN inventory i ON i.product_id=p.product_id
    ORDER BY p.product_id");
$cats = $conn->query("SELECT category_name FROM categories ORDER BY category_name");
$title = 'Jewelry & Accessories'; include 'includes/header.php';
?>
<section class="hero luxe" id="home">
  <div class="hero-content">
    <p class="eyebrow">Lunar & Lumy jewelry</p>
    <h1>Wear the moon.</h1>
    <p class="hero-description">Necklaces, bracelets and little charms with a glow of their own.</p>
    <a href="#collection" class="primary-button">Enter the collection</a>
    <p class="hint">Scroll and the moon fills.</p>
  </div>
  <div class="moon" id="moon" aria-hidden="true"></div>
</section>

<section class="collection" id="collection">
  <div class="section-heading">
    <p class="eyebrow">CURATED JUST FOR YOU</p>
    <h2>Our Collection</h2>
    <p>Little treasures, thoughtfully selected.</p>
  </div>

  <div class="toolbar">
    <input type="search" id="search" placeholder="Search by name or description" aria-label="Search products">
    <div class="chips" id="chips">
      <button class="chip active" data-cat="all">All</button>
      <?php while ($c = $cats->fetch_assoc()): ?>
        <button class="chip" data-cat="<?= e($c['category_name']) ?>"><?= e($c['category_name']) ?></button>
      <?php endwhile; ?>
    </div>
    <select id="sort" aria-label="Sort products">
      <option value="default">Featured</option>
      <option value="low">Price: low to high</option>
      <option value="high">Price: high to low</option>
      <option value="az">Name: A to Z</option>
    </select>
  </div>
  <p class="result-count" id="resultCount"></p>

  <div class="product-grid" id="grid">
  <?php $i = 0; while ($p = $products->fetch_assoc()): $i++; ?>
    <article class="product-card" data-id="<?= $p['product_id'] ?>" data-name="<?= e($p['product_name']) ?>"
      data-cat="<?= e($p['category_name']) ?>" data-price="<?= $p['price'] ?>" data-order="<?= $i ?>"
      data-desc="<?= e($p['description'] ?? '') ?>" data-stock="<?= (int)$p['stock'] ?>">
      <div class="product-image">
        <?php if (!empty($p['image_url'])): ?>
          <img src="<?= e($p['image_url']) ?>" alt="<?= e($p['product_name']) ?>">
        <?php else: ?>
          <div class="image-placeholder"><span>L & L</span></div>
        <?php endif; ?>
        <?php if ($p['stock'] <= 0): ?><span class="tag out">Sold out</span>
        <?php elseif ($p['stock'] <= 10): ?><span class="tag low">Only <?= (int)$p['stock'] ?> left</span><?php endif; ?>
      </div>
      <div class="product-info">
        <p class="product-category"><?= e($p['category_name']) ?></p>
        <h3><?= e($p['product_name']) ?></h3>
        <p class="product-description"><?= e($p['description'] ?? '') ?></p>
        <div class="product-bottom">
          <span class="price">৳<?= number_format((float)$p['price'], 2) ?></span>
          <span class="card-actions">
            <button class="add-button view" type="button">View</button>
            <button class="add-button add" type="button" <?= $p['stock'] <= 0 ? 'disabled' : '' ?>>Add to cart</button>
          </span>
        </div>
      </div>
    </article>
  <?php endwhile; ?>
  </div>
  <div class="empty" id="empty" hidden>
    <p>No pieces match your search.</p>
    <button class="add-button" id="reset" type="button">Clear filters</button>
  </div>
</section>

<section class="about" id="about">
  <p class="eyebrow">THE STORY OF LUNAR & LUMY</p>
  <h2>Beauty lives in the little things.</h2>
  <p>We believe every little detail can add a touch of magic to your day. Find something that feels uniquely yours.</p>
</section>
<?php include 'includes/footer.php'; ?>