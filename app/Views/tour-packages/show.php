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
