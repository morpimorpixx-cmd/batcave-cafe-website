<?php
require __DIR__ . '/lib/bootstrap.php';
$title = 'Study and coffee near BSU Malvar'; $page = 'index';
$picks = rows('SELECT name, price, image FROM menu_items WHERE available = 1 ORDER BY id LIMIT 4');
require __DIR__ . '/partials/header.php';
?>
<section class="hero">
  <video autoplay muted loop playsinline aria-hidden="true"><source src="asset/coffee.mp4" type="video/mp4"></video>
  <div class="hero-text">
    <h1>Your night-time study and coffee haven</h1>
    <p>Where late nights meet great coffee near BSU Malvar Campus.</p>
    <div class="actions"><a class="button" href="menu.php">Order now</a><a class="button ghost" href="booking.php">Reserve the room</a></div>
  </div>
</section>
<section class="section">
  <h2>From the counter</h2>
  <ul class="price-list">
    <?php foreach ($picks as $m): ?>
      <li><?php if ($m['image']): ?><img src="<?= e($m['image']) ?>" alt=""><?php endif; ?><span><?= e($m['name']) ?></span><b><?= money($m['price']) ?></b></li>
    <?php endforeach; ?>
  </ul>
  <p><a href="menu.php">See the full menu</a></p>
</section>
<section class="section split">
  <img src="asset/middle-photo.jpg" alt="Inside the café">
  <div>
    <h2>Book the room</h2>
    <p>Study groups pay <?= money(STUDY_RATE) ?> per person per hour. Events can take the whole room, up to <?= MAX_PAX ?> people.</p>
    <p><a class="button" href="booking.php">Check open times</a></p>
  </div>
</section>
<section class="section prose">
  <h2>Our vision</h2>
  <p>To be the undisputed sanctuary and second home for the BSU community, recognized as the best late-night establishment that fuels academic success, fosters genuine connection, and elevates the local coffee culture in Malvar.</p>
  <h2>Our mission</h2>
  <p>The Malvar Bat Cave Café is dedicated to providing a consistently comfortable, secure, and inspiring environment where students can focus and socialize. We commit to serving high-quality coffee and nourishment, and offering a seamless, professional experience through functional services like our dedicated reservation system, ensuring every visit lights up the path to their next achievement.</p>
  <p><a href="events.php">See events</a> · <a href="contact.php">Contact us</a></p>
</section>
<?php require __DIR__ . '/partials/footer.php'; ?>
