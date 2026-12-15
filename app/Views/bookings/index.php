<?php
require_once APP_PATH . '/Views/partials/icons.php';

/** The tone a status wears as a badge. */
$tone = static fn(string $s): string => match ($s) {
    'confirmed', 'travelling' => 'navy',
    'deposit_paid'            => 'amber',
    'paid', 'completed'       => 'green',
    'cancelled'               => 'red',
    default                   => 'grey',
};

$dates = static function (array $b): string {
    if (!$b['start_date']) return '—';
    $out = fdate($b['start_date']);
    if ($b['end_date']) $out .= ' – ' . fdate($b['end_date']);
    return $out;
};
?>

<div class="page-head">
  <div class="page-head__text">
    <h1>Bookings</h1>
    <div class="page-head__sub">Trips clients have booked, and where each one has got to.</div>
  </div>
  <?php if (can('bookings.manage')): ?>
    <div class="page-head__actions">
      <a class="btn btn--primary" href="<?= url('/bookings/create') ?>"><?= icon('plus') ?> New booking</a>
    </div>
  <?php endif; ?>
</div>

<div class="stat-grid">
  <div class="stat stat--navy">
    <div class="stat__label">Bookings</div>
    <div class="stat__value"><?= number_format((int) ($stats['total'] ?? 0)) ?></div>
  </div>
  <div class="stat stat--green">
    <div class="stat__label">Open</div>
    <div class="stat__value"><?= number_format((int) ($stats['open'] ?? 0)) ?></div>
    <div class="stat__meta">Not yet completed or cancelled</div>
  </div>
  <div class="stat stat--amber">
    <div class="stat__label">Travelling within 30 days</div>
    <div class="stat__value"><?= number_format((int) ($stats['soon'] ?? 0)) ?></div>
    <div class="stat__meta">Worth checking are ready</div>
  </div>
</div>

<div class="card">
  <form class="filters" method="get" action="<?= url('/bookings') ?>">
    <div class="field" style="min-width:230px">
      <label class="label" for="q">Search</label>
      <input class="input" type="search" id="q" name="q" value="<?= e($filters['search']) ?>"
             placeholder="Reference, client or destination" data-debounce-submit>
    </div>

    <div class="field">
      <label class="label" for="status">Status</label>
      <select class="select" id="status" name="status" data-auto-submit>
        <option value="">All statuses</option>
        <?php foreach ($statuses as $key => $label): ?>
          <option value="<?= e($key) ?>" <?= $filters['status'] === $key ? 'selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="field">
      <label class="label" for="when">When</label>
      <select class="select" id="when" name="when" data-auto-submit>
        <option value="">Any time</option>
        <option value="upcoming" <?= $filters['when'] === 'upcoming' ? 'selected' : '' ?>>Upcoming</option>
        <option value="past"     <?= $filters['when'] === 'past'     ? 'selected' : '' ?>>Past</option>
      </select>
    </div>

    <div class="filters__spacer"></div>
    <a class="btn btn--ghost btn--sm" href="<?= url('/bookings') ?>">Clear</a>
  </form>

  <?php if (!$bookings): ?>
    <div class="empty">
      <div class="empty__icon"><?= icon('calendar') ?></div>
      <div class="empty__title">No bookings yet</div>
      <p class="empty__text">
        When a client books a trip, record it here — the dates, who is
        travelling, the price and where it has got to.
      </p>
      <?php if (can('bookings.manage')): ?>
        <a class="btn btn--primary" href="<?= url('/bookings/create') ?>"><?= icon('plus') ?> New booking</a>
      <?php endif; ?>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table">
        <thead>
          <tr>
            <th>Booking</th>
            <th>Client</th>
            <th>Travel dates</th>
            <th class="num">People</th>
            <th class="num">Total</th>
            <th>Status</th>
            <th class="actions">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($bookings as $b):
              $pax = (int) $b['pax_adults'] + (int) $b['pax_children'];
          ?>
            <tr>
              <td>
                <a class="table__primary" href="<?= url('/bookings/' . $b['id']) ?>"><?= e($b['title']) ?></a>
                <div class="table__muted">
                  <code class="text-xs"><?= e($b['reference']) ?></code>
                  <?php if ($b['destination']): ?> · <?= e($b['destination']) ?><?php endif; ?>
                </div>
              </td>
              <td class="text-sm">
                <a href="<?= url('/clients/' . $b['client_id']) ?>"><?= e($b['client_name']) ?></a>
              </td>
              <td class="text-sm"><?= e($dates($b)) ?></td>
              <td class="num"><?= $pax ?></td>
              <td class="num fw-600">
                <?= (float) $b['total_amount'] > 0 ? e($b['currency']) . ' ' . number_format((float) $b['total_amount'], 0) : '—' ?>
              </td>
              <td><span class="badge badge--<?= $tone($b['status']) ?>"><?= e($statuses[$b['status']] ?? $b['status']) ?></span></td>
              <td class="actions">
                <a class="btn btn--outline btn--sm" href="<?= url('/bookings/' . $b['id']) ?>"><?= icon('eye') ?></a>
                <?php if (can('bookings.manage')): ?>
                  <a class="btn btn--outline btn--sm" href="<?= url('/bookings/' . $b['id'] . '/edit') ?>"><?= icon('edit') ?></a>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <div class="table-foot">
      <span>Showing <?= count($bookings) ?> of <?= number_format($pager['total']) ?> booking(s)</span>
      <?php require APP_PATH . '/Views/partials/pagination.php'; ?>
    </div>
  <?php endif; ?>
</div>
