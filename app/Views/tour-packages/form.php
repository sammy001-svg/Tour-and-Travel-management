<?php
require_once APP_PATH . '/Views/partials/icons.php';

$errors = $errors ?? [];
$val = static function (string $field, $default = '') use ($package) {
    $old = \App\Core\Session::old($field, null);
    if ($old !== null) return $old;
    if ($package && array_key_exists($field, $package)) return $package[$field];
    return $default;
};

$action   = $package ? url('/tour-packages/' . $package['id']) : url('/tour-packages');
$currency = setting('currency', 'KES');
?>

<div class="page-head">
  <div class="page-head__text">
    <h1><?= $package ? 'Edit ' . e($package['name']) : 'New tour package' ?></h1>
    <div class="page-head__sub">A trip to a destination, so many days and nights, at a price.</div>
  </div>
</div>

<form method="post" action="<?= e($action) ?>">
  <?= csrf_field() ?>

  <div class="grid-sidebar">
    <div>
      <div class="card">
        <div class="card__head"><div class="card__title">The tour</div></div>
        <div class="card__body">

          <div class="field">
            <label class="label" for="name">Package name <span class="req">*</span></label>
            <input class="input <?= isset($errors['name']) ? 'has-error' : '' ?>" type="text"
                   id="name" name="name" required maxlength="180"
                   value="<?= e($val('name')) ?>"
                   placeholder="e.g. Maasai Mara 3-Day Safari">
            <?= error_for($errors, 'name') ?>
          </div>

          <div class="row">
            <div class="col field">
              <label class="label" for="destination">Destination</label>
              <input class="input" type="text" id="destination" name="destination" maxlength="180"
                     value="<?= e($val('destination')) ?>" placeholder="e.g. Maasai Mara, Kenya">
            </div>
            <div class="col field">
              <label class="label" for="category">Category</label>
              <input class="input" type="text" id="category" name="category" maxlength="60"
                     value="<?= e($val('category')) ?>" placeholder="e.g. Safari, Beach, City break"
                     list="tour-categories">
              <?php if (!empty($categories)): ?>
                <datalist id="tour-categories">
                  <?php foreach ($categories as $cat): ?>
                    <option value="<?= e($cat) ?>"></option>
                  <?php endforeach; ?>
                </datalist>
              <?php endif; ?>
            </div>
          </div>

          <div class="field">
            <label class="label" for="summary">Summary</label>
            <input class="input" type="text" id="summary" name="summary" maxlength="255"
                   value="<?= e($val('summary')) ?>"
                   placeholder="One line shown in lists — the hook for the trip">
          </div>

          <div class="field">
            <label class="label" for="description">Description</label>
            <textarea class="textarea" id="description" name="description" rows="5"
                      placeholder="What the trip is, what makes it worth taking…"><?= e($val('description')) ?></textarea>
          </div>

          <div class="row">
            <div class="col field">
              <label class="label" for="inclusions">What's included</label>
              <textarea class="textarea" id="inclusions" name="inclusions" rows="5"
                        placeholder="One per line:&#10;Park fees&#10;Full-board accommodation&#10;4x4 game drives"><?= e($val('inclusions')) ?></textarea>
              <div class="text-xs text-muted mt-4">One item per line.</div>
            </div>
            <div class="col field">
              <label class="label" for="exclusions">What's not included</label>
              <textarea class="textarea" id="exclusions" name="exclusions" rows="5"
                        placeholder="One per line:&#10;International flights&#10;Visa fees&#10;Travel insurance"><?= e($val('exclusions')) ?></textarea>
              <div class="text-xs text-muted mt-4">One item per line.</div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <aside>
      <div class="card">
        <div class="card__head"><div class="card__title">Pricing &amp; details</div></div>
        <div class="card__body">

          <div class="field">
            <label class="label" for="pricing_type">Priced <span class="req">*</span></label>
            <select class="select" id="pricing_type" name="pricing_type" required>
              <?php foreach ($pricingTypes as $key => $label): ?>
                <option value="<?= e($key) ?>" <?= $val('pricing_type', 'per_person') === $key ? 'selected' : '' ?>>
                  <?= e($label) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="row">
            <div class="col field">
              <label class="label" for="price">Price</label>
              <input class="input <?= isset($errors['price']) ? 'has-error' : '' ?>" type="number"
                     id="price" name="price" step="0.01" min="0"
                     value="<?= e($val('price', '0')) ?>">
              <div class="text-xs text-muted mt-4">Leave 0 for "on request".</div>
              <?= error_for($errors, 'price') ?>
            </div>
            <div class="col field" style="max-width:110px">
              <label class="label" for="currency">Currency</label>
              <input class="input" type="text" id="currency" name="currency" maxlength="5"
                     value="<?= e($val('currency', $currency)) ?>">
            </div>
          </div>

          <div class="row">
            <div class="col field">
              <label class="label" for="days">Days</label>
              <input class="input" type="number" id="days" name="days" min="1"
                     value="<?= e($val('days', '1')) ?>">
            </div>
            <div class="col field">
              <label class="label" for="nights">Nights</label>
              <input class="input" type="number" id="nights" name="nights" min="0"
                     value="<?= e($val('nights', '0')) ?>">
            </div>
          </div>

          <div class="row">
            <div class="col field">
              <label class="label" for="min_pax">Min. people</label>
              <input class="input" type="number" id="min_pax" name="min_pax" min="1"
                     value="<?= e($val('min_pax', '1')) ?>">
            </div>
            <div class="col field">
              <label class="label" for="max_pax">Max. people</label>
              <input class="input" type="number" id="max_pax" name="max_pax" min="1"
                     value="<?= e($val('max_pax')) ?>" placeholder="No limit">
            </div>
          </div>

          <hr>

          <label class="check-row">
            <input type="checkbox" name="is_active" value="1" <?= $val('is_active', 1) ? 'checked' : '' ?>>
            <span>
              <strong>On sale</strong>
              <span class="text-xs text-muted d-block">
                Off-sale packages stay on record but cannot be booked.
              </span>
            </span>
          </label>

          <div class="field mt-16">
            <label class="label" for="sort_order">Sort order</label>
            <input class="input" type="number" id="sort_order" name="sort_order" min="0"
                   value="<?= e($val('sort_order', '0')) ?>">
            <div class="text-xs text-muted mt-4">Lower numbers show first.</div>
          </div>
        </div>
      </div>

      <div class="card">
        <div class="card__body flex gap-8">
          <button class="btn btn--primary" type="submit">
            <?= icon('check') ?> <?= $package ? 'Save changes' : 'Create package' ?>
          </button>
          <a class="btn btn--ghost" href="<?= url($package ? '/tour-packages/' . $package['id'] : '/tour-packages') ?>">Cancel</a>
        </div>
      </div>
    </aside>
  </div>
</form>
