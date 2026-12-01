<footer>
  <h2>Lunar <span>&</span> Lumy</h2>
  <p>A little sparkle. A little magic.</p>
  <p class="copyright">© 2026 Lunar & Lumy. All rights reserved.</p>
</footer>
<div class="scrim" id="scrim"></div>
<aside class="drawer" id="drawer" aria-label="Shopping cart">
  <div class="drawer-head"><h3>Your cart</h3><button id="cartClose" aria-label="Close cart">✕</button></div>
  <div id="cartItems" class="drawer-body"></div>
  <div class="drawer-foot">
    <div class="total"><span>Total</span><strong id="cartTotal">৳0.00</strong></div>
    <a href="<?= $root ?? '' ?>checkout.php" class="primary-button wide">Checkout</a>
  </div>
</aside>
<dialog id="quick" class="quick"></dialog>
<div id="toast" class="toast" role="status"></div>
<script src="<?= $root ?? '' ?>assets/js/main.js"></script>
</body>
</html>