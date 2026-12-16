<?php
require_once APP_PATH . '/Views/partials/icons.php';

$amount = (float) $package['price'];
$priceText = $amount <= 0.009
    ? 'On request'
    : ($package['pricing_type'] === 'from' ? 'From ' : '')
      . e($package['currency']) . ' ' . number_format($amount, 0)
      . ($package['pricing_type'] === 'per_group' ? ' total' : ' per person');

$days   = (int) $package['days'];
$nights = (int) $package['nights'];
$durationText = $days . ' day' . ($days === 1 ? '' : 's')
    . ($nights > 0 ? ' / ' . $nights . ' night' . ($nights === 1 ? '' : 's') : '');

/** Split a textarea block into trimmed, non-empty lines. */
$lines = static function (?string $text): array {
    if ($text === null || trim($text) === '') return [];
    return array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $text)), static fn($l) => $l !== ''));
};
$included = $lines($package['inclusions'] ?? null);
$excluded = $lines($package['exclusions'] ?? null);
?>

<div class="page-head">
  <div class="page-head__text">
    <div class="breadcrumb">
      <a href="<?= url('/tour-packages') ?>">Tour packages</a> <span>/</span> <?= e($package['code']) ?>
    </div>
    <h1><?= e($package['name']) ?></h1>
    <div class="page-head__sub">
      <?php if ($package['destination']): ?><?= icon('map-pin') ?> <?= e($package['destination']) ?><?php endif; ?>
      <?php if ($package['category']): ?>
        <span aria-hidden="true">·</span> <span class="badge badge--grey"><?= e($package['category']) ?></span>
      <?php endif; ?>
      <span aria-hidden="true">·</span>
      <?php if ((int) $package['is_active'] === 1): ?>
        <span class="badge badge--green">On sale</span>
      <?php else: ?>
        <span class="badge badge--grey">Off sale</span>
      <?php endif; ?>
    </div>
  </div>

  <?php if (can('packages.manage')): ?>
    <div class="page-head__actions">
      <a class="btn btn--outline" href="<?= url('/tour-packages/' . $package['id'] . '/edit') ?>">
        <?= icon('edit') ?> Edit
      </a>
      <?php if (can('records.delete')): ?>
        <form method="post" action="<?= url('/tour-packages/' . $package['id'] . '/delete') ?>" style="display:inline"
              data-confirm="Delete &quot;<?= e($package['name']) ?>&quot;? A package that has been booked is deactivated instead.">
          <?= csrf_field() ?>
          <button class="btn btn--outline btn--danger" type="submit"><?= icon('trash') ?> Delete</button>
        </form>
      <?php endif; ?>
    </div>
  <?php endif; ?>
</div>

<div class="grid-sidebar">
  <div>
    <?php if ($package['summary']): ?>
      <div class="card">
        <div class="card__body">
          <p class="text-lg" style="margin:0"><?= e($package['summary']) ?></p>
        </div>
      </div>
    <?php endif; ?>

    <?php if ($package['description']): ?>
      <div class="card">
        <div class="card__head"><div class="card__title">About this trip</div></div>
        <div class="card__body">
          <p style="white-space:pre-line;margin:0"><?= e($package['description']) ?></p>
        </div>
      </div>
    <?php endif; ?>

    <?php if ($included || $excluded): ?>
      <div class="card">
        <div class="card__head"><div class="card__title">What the price covers</div></div>
        <div class="card__body">
          <div class="row">
            <?php if ($included): ?>
              <div class="col">
                <div class="text-xs uppercase fw-700 text-muted mb-8">Included</div>
                <?php foreach ($included as $item): ?>
                  <div class="flex items-center gap-8 mb-8 text-sm text-green"><?= icon('check') ?><span><?= e($item) ?></span></div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
            <?php if ($excluded): ?>
              <div class="col">
                <div class="text-xs uppercase fw-700 text-muted mb-8">Not included</div>
                <?php foreach ($excluded as $item): ?>
                  <div class="flex items-center gap-8 mb-8 text-sm text-muted"><?= icon('x') ?><span><?= e($item) ?></span></div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </div>
    <?php endif; ?>

    <?php if ($itinerary || can('packages.manage')): ?>
      <div class="card">
        <div class="card__head">
          <?= icon('calendar') ?>
          <div>
            <div class="card__title">Itinerary</div>
            <div class="card__sub">The day-by-day plan travellers see, and that prints on the voucher.</div>
          </div>
        </div>
        <div class="card__body">
          <?php if (!$itinerary): ?>
            <p class="text-sm text-muted">No itinerary yet.</p>
          <?php else: ?>
            <?php foreach ($itinerary as $it): ?>
              <div class="flex gap-12 mb-16" style="align-items:flex-start">
                <span class="badge badge--navy" style="flex:0 0 auto">Day <?= (int) $it['day_number'] ?></span>
                <div style="flex:1;min-width:0">
                  <div class="fw-600"><?= e($it['title']) ?></div>
                  <?php if ($it['description']): ?>
                    <div class="text-sm" style="white-space:pre-line"><?= e($it['description']) ?></div>
                  <?php endif; ?>
                  <?php if ($it['overnight'] || $it['meals']): ?>
                    <div class="text-xs text-muted mt-4">
                      <?php if ($it['overnight']): ?><?= icon('map-pin') ?> <?= e($it['overnight']) ?><?php endif; ?>
                      <?php if ($it['meals']): ?><?= $it['overnight'] ? ' · ' : '' ?>Meals: <?= e($it['meals']) ?><?php endif; ?>
                    </div>
                  <?php endif; ?>
                </div>
                <?php if (can('packages.manage')): ?>
                  <form method="post" action="<?= url('/tour-packages/' . $package['id'] . '/itinerary/' . $it['id'] . '/delete') ?>" style="flex:0 0 auto"
                        data-confirm="Remove Day <?= (int) $it['day_number'] ?> from the itinerary?">
                    <?= csrf_field() ?>
                    <button class="btn btn--ghost btn--sm" type="submit" title="Remove"><?= icon('x') ?></button>
                  </form>
                <?php endif; ?>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>

          <?php if (can('packages.manage')): ?>
            <form method="post" action="<?= url('/tour-packages/' . $package['id'] . '/itinerary') ?>"
                  class="mt-16" style="border-top:1px solid var(--border);padding-top:16px">
              <?= csrf_field() ?>
              <div class="text-sm fw-600 mb-8">Add a day</div>
              <div class="row">
                <div class="col field" style="max-width:90px">
                  <label class="label" for="day_number">Day</label>
                  <input class="input" type="number" id="day_number" name="day_number" min="0" placeholder="auto">
                </div>
                <div class="col field">
                  <label class="label" for="it_title">Title <span class="req">*</span></label>
                  <input class="input" type="text" id="it_title" name="title" maxlength="200" required
                         placeholder="e.g. Arrival & transfer to camp">
                </div>
              </div>
              <div class="field">
                <label class="label" for="it_desc">What happens</label>
                <textarea class="textarea" id="it_desc" name="description" rows="3"
                          placeholder="Morning game drive, lunch at the lodge, afternoon at leisure…"></textarea>
              </div>
              <div class="row">
                <div class="col field">
                  <label class="label" for="it_overnight">Overnight</label>
                  <input class="input" type="text" id="it_overnight" name="overnight" maxlength="160"
                         placeholder="e.g. Mara Serena Lodge">
                </div>
                <div class="col field" style="max-width:150px">
                  <label class="label" for="it_meals">Meals</label>
                  <input class="input" type="text" id="it_meals" name="meals" maxlength="40" placeholder="B / L / D">
                </div>
              </div>
              <button class="btn btn--primary btn--sm" type="submit"><?= icon('plus') ?> Add day</button>
            </form>
          <?php endif; ?>
        </div>
      </div>
    <?php endif; ?>
  </div>

  <aside>
    <div class="card">
      <div class="card__head"><div class="card__title">At a glance</div></div>
      <div class="card__body">
        <dl class="dl">
          <dt>Price</dt><dd class="fw-700"><?= $priceText ?></dd>
          <dt>Duration</dt><dd><?= e($durationText) ?></dd>
          <dt>Group size</dt>
          <dd>
            <?= (int) $package['min_pax'] ?>
            <?php if (!empty($package['max_pax'])): ?>&ndash; <?= (int) $package['max_pax'] ?><?php else: ?>+<?php endif; ?>
            people
          </dd>
          <dt>Reference</dt><dd><code><?= e($package['code']) ?></code></dd>
        </dl>
      </div>
    </div>
  </aside>
</div>
