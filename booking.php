<?php
require __DIR__ . '/lib/bootstrap.php';
$title = 'Book the room'; $page = 'booking';
require __DIR__ . '/partials/header.php';
$rules = ['maxPax' => MAX_PAX, 'first' => FIRST_HOUR, 'last' => LAST_HOUR, 'closing' => CLOSING_HOUR, 'study' => STUDY_RATE,
    'addon' => ADDON_RATE, 'eventShort' => EVENT_RATE_SHORT, 'eventLong' => EVENT_RATE_LONG, 'signedIn' => (bool) current_user()];
?>
<div class="section">
  <h1>Book the room</h1>
  <p class="muted">Study: <?= money(STUDY_RATE) ?> per person per hour. Event: <?= money(EVENT_RATE_SHORT) ?> for one hour, <?= money(EVENT_RATE_LONG) ?> per hour for two or more. Add-ons: <?= money(ADDON_RATE) ?> each per hour.</p>
  <div class="order-layout">
    <form id="bookingForm" novalidate>
      <fieldset>
        <legend>Date and time</legend>
        <label>Date <input type="date" name="reservation_date" required></label>
        <div id="slots" class="slots" role="group" aria-label="Start time"></div>
        <div class="fields">
          <label>Type <select name="room_type"><option>Study</option><option>Event</option></select></label>
          <label>People <select name="pax_count"></select></label>
          <label>Hours <select name="duration_hours"></select></label>
        </div>
      </fieldset>
      <fieldset>
        <legend>Your details</legend>
        <label>Full name <input name="name" autocomplete="name" maxlength="100"></label>
        <div class="fields">
          <label>SR code <input name="sr_code" placeholder="23-12345" maxlength="8"></label>
          <label>Contact number <input name="contact_no" placeholder="09XXXXXXXXX" maxlength="11" inputmode="numeric" autocomplete="tel"></label>
        </div>
      </fieldset>
      <fieldset>
        <legend>Add-ons and payment</legend>
        <?php foreach (ADDONS as $a): ?>
          <label class="check"><input type="checkbox" name="addons" value="<?= e($a) ?>"> <?= e($a) ?></label>
        <?php endforeach; ?>
        <div class="fields">
          <label>Payment method <select name="payment_method"><?php foreach (PAYMENT_METHODS as $p): ?><option><?= $p ?></option><?php endforeach; ?></select></label>
          <label data-for="cash">Cash you will hand over <input type="number" name="customer_payment" min="0" step="0.01" inputmode="decimal"></label>
          <label data-for="ref" hidden>Payment reference number <input name="reference_no" maxlength="40"></label>
        </div>
      </fieldset>
    </form>
    <aside class="panel" aria-label="Booking summary">
      <h2><?= icon('room') ?> Summary</h2>
      <p id="summary" class="muted">Pick a date and time.</p>
      <p class="total">Total <b id="total">₱0.00</b></p>
      <p id="message" class="notice error" role="alert" hidden></p>
      <button class="button" type="submit" form="bookingForm">Request booking</button>
      <p class="muted">Staff confirm each request. Check its status under My orders.</p>
    </aside>
  </div>
</div>
<script>const RULES = <?= json_encode($rules) ?>;</script>
<script src="assets/common.js"></script>
<script src="booking/bookingscript.js"></script>
<?php require __DIR__ . '/partials/footer.php'; ?>
