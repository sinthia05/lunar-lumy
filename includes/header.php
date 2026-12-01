<?php require_once __DIR__ . '/auth.php'; $root = $root ?? ''; $u = current_user(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($title ?? 'Lunar & Lumy') ?> | Lunar & Lumy</title>
<link rel="stylesheet" href="<?= $root ?>assets/css/main.css">
</head>
<body>
<canvas id="dust"></canvas>
<header class="navbar">
  <a href="<?= $root ?>index.php" class="logo">Lunar <span>&</span> Lumy</a>
  <nav>
    <a href="<?= $root ?>index.php#home">Home</a>
    <a href="<?= $root ?>index.php#collection">Collection</a>
    <a href="<?= $root ?>index.php#about">Our Story</a>
    <?php if ($u): ?><a href="<?= $root ?>my-orders.php">My Orders</a><?php endif; ?>
    <?php if (is_staff()): ?><a href="<?= $root ?>admin/dashboard.php">Dashboard</a><a href="<?= $root ?>admin/orders.php">Orders</a><?php endif; ?>
    <?php if (is_admin()): ?><a href="<?= $root ?>admin/products.php">Products</a><?php endif; ?>
  </nav>
  <div class="nav-actions">
    <?php if ($u): ?>
      <span class="hello">Hi, <?= e(explode(' ', $u['name'])[0]) ?></span>
      <a href="<?= $root ?>logout.php" class="link-btn">Log out</a>
    <?php else: ?>
      <a href="<?= $root ?>login.php" class="link-btn">Log in</a>
      <a href="<?= $root ?>register.php" class="link-btn">Sign up</a>
    <?php endif; ?>
    <button class="cart-btn" id="cartOpen" aria-label="Open cart">Cart <b id="cartCount">0</b></button>
  </div>
</header>