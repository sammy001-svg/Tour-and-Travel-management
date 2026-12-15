<?php
require_once APP_PATH . '/Views/partials/icons.php';

/** How a package price reads on a row. */
$priceLabel = static function (array $p): string {
    $amount = (float) $p['price'];

    if ($amount <= 0.009) {
        return 'On request';
    }

    $shown  = e($p['currency']) . ' ' . number_format($amount, 0);
    $prefix = $p['pricing_type'] === 'from' ? 'From ' : '';
    $suffix = match ($p['pricing_type']) {
        'per_group' => ' total',
        default     => ' pp',
    };

    return $prefix . $shown . $suffix;
};

/** Days + nights as a short phrase, e.g. "5 days / 4 nights". */
$duration = static function (array $p): string {
    $d = (int) $p['days'];
    $n = (int) $p['nights'];
    $out = $d . ' day' . ($d === 1 ? '' : 's');
    if ($n > 0) {
        $out .= ' / ' . $n . ' night' . ($n === 1 ? '' : 's');
    }
    return $out;
};
?>

<div class="page-head">
  <div class="page-head__text">
    <h1>Tour packages</h1>
    <div class="page-head__sub">The trips we sell — pick from these when raising a booking.</div>
  </div>
  <?php if (can('packages.manage')): ?>
    <div class="page-head__actions">
      <a class="btn btn--primary" href="<?= url('/tour-packages/create') ?>"><?= icon('plus') ?> New package</a>
    </div>
  <?php endif; ?>
</div>

<div class="stat-grid">
  <div class="stat stat--navy">
    <div class="stat__label">Packages</div>
    <div class="stat__value"><?= number_format((int) ($stats['total'] ?? 0)) ?></div>
  </div>
  <div class="stat stat--green">
    <div class="stat__label">On sale</div>
    <div class="stat__value"><?= number_format((int) ($stats['active'] ?? 0)) ?></div>
    <div class="stat__meta">Active and bookable</div>
  </div>
</div>

<div class="card">
  <form class="filters" method="get" action="<?= url('/tour-packages') ?>">
    <div class="field" style="min-width:230px">
      <label class="label" for="q">Search</label>
      <input class="input" type="search" id="q" name="q" value="<?= e($filters['search']) ?>"
             placeholder="Name, code or destination" data-debounce-submit>
    </div>

    <?php if ($categories): ?>
      <div class="field">
        <label class="label" for="category">Category</label>
        <select class="select" id="category" name="category" data-auto-submit>
          <option value="">All categories</option>
          <?php foreach ($categories as $cat): ?>
            <option value="<?= e($cat) ?>" <?= $filters['category'] === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    <?php endif; ?>

    <div class="field">
      <label class="label" for="status">Status</label>
      <select class="select" id="status" name="status" data-auto-submit>
        <option value="active"   <?= $filters['status'] === 'active'   ? 'selected' : '' ?>>On sale</option>
        <option value="inactive" <?= $filters['status'] === 'inactive' ? 'selected' : '' ?>>Off sale</option>
        <option value=""         <?= $filters['status'] === ''         ? 'selected' : '' ?>>All</option>
      </select>
    </div>

    <div class="filters__spacer"></div>
    <a class="btn btn--ghost btn--sm" href="<?= url('/tour-packages') ?>">Clear</a>
  </form>

  <?php if (!$packages): ?>
    <div class="empty">
      <div class="empty__icon"><?= icon('map-pin') ?></div>
      <div class="empty__title">No tour packages yet</div>
      <p class="empty__text">
        Add the trips you sell — destination, how many days, what is included and
        the price — so you can quote and book them in a few clicks.
      </p>
      <?php if (can('packages.manage')): ?>
        <a class="btn btn--primary" href="<?= url('/tour-packages/create') ?>"><?= icon('plus') ?> New package</a>
      <?php endif; ?>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table">
        <thead>
          <tr>
            <th>Package</th>
            <th>Destination</th>
            <th>Duration</th>
            <th class="num">Price</th>
            <th>Status</th>
            <th class="actions">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($packages as $p): ?>
            <tr>
              <td>
                <a class="table__primary" href="<?= url('/tour-packages/' . $p['id']) ?>"><?= e($p['name']) ?></a>
                <div class="table__muted">
                  <code class="text-xs"><?= e($p['code']) ?></code>
                  <?php if ($p['category']): ?>
                    · <?= e($p['category']) ?>
                  <?php endif; ?>
                </div>
              </td>
              <td class="text-sm"><?= e($p['destination'] ?: '—') ?></td>
              <td class="text-sm"><?= e($duration($p)) ?></td>
              <td class="num fw-600"><?= $priceLabel($p) ?></td>
              <td>
                <?php if ((int) $p['is_active'] === 1): ?>
                  <span class="badge badge--green">On sale</span>
                <?php else: ?>
                  <span class="badge badge--grey">Off sale</span>
                <?php endif; ?>
              </td>
              <td class="actions">
                <a class="btn btn--outline btn--sm" href="<?= url('/tour-packages/' . $p['id']) ?>"><?= icon('eye') ?></a>
                <?php if (can('packages.manage')): ?>
                  <a class="btn btn--outline btn--sm" href="<?= url('/tour-packages/' . $p['id'] . '/edit') ?>"><?= icon('edit') ?></a>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>
