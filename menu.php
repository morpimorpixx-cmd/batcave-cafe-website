<?php
require __DIR__ . '/lib/bootstrap.php';
$title = 'Menu'; $page = 'menu';
expire_unpaid();
$items = rows('SELECT * FROM menu_items ORDER BY id');
require __DIR__ . '/partials/header.php';
?>
<div class="section">
  <h1>Menu</h1>
  <nav class="filters" aria-label="Categories"><?php foreach (CATEGORIES as $key => $label): ?><a href="#<?= $key ?>"><?= $label ?></a><?php endforeach; ?></nav>
  <div class="order-layout">
    <div>
      <?php foreach (CATEGORIES as $key => $label): ?>
        <h2 id="<?= $key ?>"><?= $label ?></h2>
        <ul class="menu-grid">
          <?php foreach ($items as $m): if ($m['category'] !== $key) continue;
              $soldOut = !$m['available'] || ($m['stock'] !== null && $m['stock'] < 1); ?>
            <li class="item<?= $soldOut ? ' sold-out' : '' ?>" data-id="<?= $m['id'] ?>" data-name="<?= e($m['name']) ?>" data-price="<?= e($m['price']) ?>">
              <?php if ($m['image']): ?><img src="<?= e($m['image']) ?>" alt="" loading="lazy"><?php endif; ?>
              <h3><?= e($m['name']) ?></h3>
              <p class="price"><?= money($m['price']) ?></p>
              <?php if ($soldOut): ?>
                <p class="muted">Sold out</p>
              <?php else: ?>
                <div class="stepper">
                  <button type="button" data-step="-1" aria-label="Remove one <?= e($m['name']) ?>">−</button>
                  <output>0</output>
                  <button type="button" data-step="1" aria-label="Add one <?= e($m['name']) ?>">+</button>
                </div>
              <?php endif; ?>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endforeach; ?>
    </div>
    <aside class="panel" aria-label="Your order">
      <h2><?= icon('cart') ?> Your order</h2>
      <table><tbody id="lines"></tbody></table>
      <p class="total">Total <b id="total">₱0.00</b></p>
      <?php if (!is_open()): ?><p class="notice error" role="status"><?= CLOSED_MESSAGE ?></p><?php endif; ?>
      <form id="orderForm" data-signed-in="<?= current_user() ? '1' : '' ?>">
        <label>Payment method
          <select name="payment_method"><?php foreach (PAYMENT_METHODS as $p): ?><option><?= $p ?></option><?php endforeach; ?></select>
        </label>
        <label data-for="cash">Cash you will hand over <input type="number" name="customer_payment" min="0" step="0.01" inputmode="decimal"></label>
        <label data-for="ref" hidden>Payment reference number <input type="text" name="reference_no" maxlength="40"></label>
        <p id="change" class="muted"></p>
        <p id="message" class="notice error" role="alert" hidden></p>
        <button class="button" type="submit"<?= is_open() ? '' : ' disabled' ?>>Place order</button>
      </form>
    </aside>
  </div>
</div>
<script src="assets/common.js"></script>
<script src="menu/menuscript.js"></script>
<?php require __DIR__ . '/partials/footer.php'; ?>
