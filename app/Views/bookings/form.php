<?php
require_once APP_PATH . '/Views/partials/icons.php';

$errors = $errors ?? [];
$val = static function (string $field, $default = '') use ($booking) {
    $old = \App\Core\Session::old($field, null);
    if ($old !== null) return $old;
    if ($booking && array_key_exists($field, $booking)) return $booking[$field];
    return $default;
};

$action   = $booking ? url('/bookings/' . $booking['id']) : url('/bookings');
$currency = setting('currency', 'KES');
?>

<div class="page-head">
  <div class="page-head__text">
    <h1><?= $booking ? 'Edit ' . e($booking['reference']) : 'New booking' ?></h1>
    <div class="page-head__sub">One client, one trip — the dates, the people and the price.</div>
  </div>
</div>

<form method="post" action="<?= e($action) ?>">
  <?= csrf_field() ?>

  <div class="grid-sidebar">
    <div>
      <div class="card">
        <div class="card__head"><div class="card__title">The trip</div></div>
        <div class="card__body">

          <div class="row">
            <div class="col field">
              <label class="label" for="client_id">Client <span class="req">*</span></label>
              <select class="select <?= isset($errors['client_id']) ? 'has-error' : '' ?>"
                      id="client_id" name="client_id" required>
                <option value="">Choose a client…</option>
                <?php foreach ($clients as $c): ?>
                  <option value="<?= (int) $c['id'] ?>"
                    <?= (int) $val('client_id', $presetClient) === (int) $c['id'] ? 'selected' : '' ?>>
                    <?= e($c['name']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
              <?= error_for($errors, 'client_id') ?>
            </div>

            <div class="col field">
              <label class="label" for="package_id">Tour package</label>
              <select class="select" id="package_id" name="package_id">
                <option value="">Bespoke — no package</option>
                <?php foreach ($packages as $p): ?>
                  <option value="<?= (int) $p['id'] ?>"
                    <?= (int) $val('package_id', $presetPackage) === (int) $p['id'] ? 'selected' : '' ?>>
                    <?= e($p['name']) ?><?= $p['destination'] ? ' — ' . e($p['destination']) : '' ?>
                  </option>
                <?php endforeach; ?>
              </select>
              <div class="text-xs text-muted mt-4">Picking one fills in the name and destination if you leave them blank.</div>
            </div>
          </div>

          <div class="field">
            <label class="label" for="title">Booking title</label>
            <input class="input" type="text" id="title" name="title" maxlength="200"
                   value="<?= e($val('title')) ?>"
                   placeholder="e.g. Mara Safari — Ochieng family">
            <div class="text-xs text-muted mt-4">Leave blank to use the package name.</div>
          </div>

          <div class="field">
            <label class="label" for="destination">Destination</label>
            <input class="input" type="text" id="destination" name="destination" maxlength="180"
                   value="<?= e($val('destination')) ?>" placeholder="e.g. Maasai Mara, Kenya">
          </div>

          <div class="row">
            <div class="col field">
              <label class="label" for="start_date">Travel from</label>
              <input class="input" type="date" id="start_date" name="start_date"
                     value="<?= e($val('start_date')) ?>">
            </div>
            <div class="col field">
              <label class="label" for="end_date">Travel to</label>
              <input class="input" type="date" id="end_date" name="end_date"
                     value="<?= e($val('end_date')) ?>">
            </div>
          </div>

          <div class="row">
            <div class="col field">
              <label class="label" for="pax_adults">Adults</label>
              <input class="input" type="number" id="pax_adults" name="pax_adults" min="1"
                     value="<?= e($val('pax_adults', '1')) ?>">
            </div>
            <div class="col field">
              <label class="label" for="pax_children">Children</label>
              <input class="input" type="number" id="pax_children" name="pax_children" min="0"
                     value="<?= e($val('pax_children', '0')) ?>">
            </div>
          </div>

          <div class="field">
            <label class="label" for="notes">Notes</label>
            <textarea class="textarea" id="notes" name="notes" rows="3"
                      placeholder="Anything the team should know about this booking…"><?= e($val('notes')) ?></textarea>
          </div>
        </div>
      </div>
    </div>

    <aside>
      <div class="card">
        <div class="card__head"><div class="card__title">Status &amp; money</div></div>
        <div class="card__body">

          <div class="field">
            <label class="label" for="status">Status</label>
            <select class="select" id="status" name="status">
              <?php foreach ($statuses as $key => $label): ?>
                <option value="<?= e($key) ?>" <?= $val('status', 'enquiry') === $key ? 'selected' : '' ?>>
                  <?= e($label) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="row">
            <div class="col field">
              <label class="label" for="total_amount">Total price</label>
              <input class="input <?= isset($errors['total_amount']) ? 'has-error' : '' ?>" type="number"
                     id="total_amount" name="total_amount" step="0.01" min="0"
                     value="<?= e($val('total_amount', '0')) ?>">
              <?= error_for($errors, 'total_amount') ?>
            </div>
            <div class="col field" style="max-width:110px">
              <label class="label" for="currency">Currency</label>
              <input class="input" type="text" id="currency" name="currency" maxlength="5"
                     value="<?= e($val('currency', $currency)) ?>">
            </div>
          </div>

          <div class="field">
            <label class="label" for="deposit_amount">Deposit to confirm</label>
            <input class="input <?= isset($errors['deposit_amount']) ? 'has-error' : '' ?>" type="number"
                   id="deposit_amount" name="deposit_amount" step="0.01" min="0"
                   value="<?= e($val('deposit_amount', '0')) ?>">
            <div class="text-xs text-muted mt-4">Capped at the total. Leave 0 if no deposit is taken.</div>
            <?= error_for($errors, 'deposit_amount') ?>
          </div>
        </div>
      </div>

      <div class="card">
        <div class="card__body flex gap-8">
          <button class="btn btn--primary" type="submit">
            <?= icon('check') ?> <?= $booking ? 'Save changes' : 'Create booking' ?>
          </button>
          <a class="btn btn--ghost" href="<?= url($booking ? '/bookings/' . $booking['id'] : '/bookings') ?>">Cancel</a>
        </div>
      </div>
    </aside>
  </div>
</form>
