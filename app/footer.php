</main>

<footer class="site-footer">
  <div class="wrap footer-grid">
    <div>
      <p class="footer-title">MediQuick Pharmacy</p>
      <p>14 Galle Road, Colombo 03<br>Open 8.00am to 9.00pm, every day</p>
    </div>
    <div>
      <p class="footer-title">Shop</p>
      <p><a href="<?= url('/products.php') ?>">All products</a><br>
         <a href="<?= url('/cart.php') ?>">Cart</a><br>
         <a href="<?= url('/account/orders.php') ?>">My orders</a></p>
    </div>
    <div>
      <p class="footer-title">Help</p>
      <p><a href="<?= url('/contact.php') ?>">Contact and inquiries</a><br>
         <a href="<?= url('/health-tips.php') ?>">Health tips</a><br>
         <a href="<?= url('/about.php') ?>">About MediQuick</a></p>
    </div>
    <div>
      <p class="footer-title">Please note</p>
      <p class="small">Student project. Prices, products and payments are sample data; payments run in test mode and no real money moves.</p>
    </div>
  </div>
  <p class="wrap small copyright">&copy; <?= date('Y') ?> MediQuick Pharmacy. Always read the label and ask a pharmacist if you are unsure.</p>
</footer>

<script src="<?= url('/assets/app.js') ?>" defer></script>
</body>
</html>
