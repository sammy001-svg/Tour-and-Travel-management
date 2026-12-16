<?php
require_once APP_PATH . '/Views/partials/icons.php';

$tone = static fn(string $s): string => match ($s) {
    'confirmed', 'travelling' => 'navy',
    'deposit_paid'            => 'amber',
    'paid', 'completed'       => 'green',
    'cancelled'               => 'red',
    default                   => 'grey',
};

$money = static fn($amount): string => e($booking['currency']) . ' ' . number_format((float) $amount, 2);

$canManage = can('bookings.manage');

$adults   = (int) $booking['pax_adults'];
$children = (int) $booking['pax_children'];
$paxText  = $adults . ' adult' . ($adults === 1 ? '' : 's')
    . ($children > 0 ? ', ' . $children . ' child' . ($children === 1 ? '' : 'ren') : '');

$datesText = '—';
if ($booking['start_date']) {
    $datesText = fdate($booking['start_date']);
    if ($booking['end_date']) {
        $datesText .= ' – ' . fdate($booking['end_date']);
        $nights = (int) floor((strtotime($booking['end_date']) - strtotime($booking['start_date'])) / 86400);
        if ($nights > 0) {
            $datesText .= ' · ' . $nights . ' night' . ($nights === 1 ? '' : 's');
        }
    }
}
?>

<div class="page-head">
  <div class="page-head__text">
    <div class="breadcrumb">
      <a href="<?= url('/bookings') ?>">Bookings</a> <span>/</span> <?= e($booking['reference']) ?>
    </div>
    <h1><?= e($booking['title']) ?></h1>
    <div class="page-head__sub">
      <span class="badge badge--<?= $tone($booking['status']) ?>"><?= e($statuses[$booking['status']] ?? $booking['status']) ?></span>
      <?php if ($booking['destination']): ?>
        <span aria-hidden="true">·</span> <?= icon('map-pin') ?> <?= e($booking['destination']) ?>
      <?php endif; ?>
    </div>
  </div>

  <div class="page-head__actions">
    <a class="btn btn--outline" href="<?= url('/bookings/' . $booking['id'] . '/voucher') ?>" target="_blank" rel="noopener">
      <?= icon('printer') ?> Voucher
    </a>
    <?php if ($canManage): ?>
      <a class="btn btn--outline" href="<?= url('/bookings/' . $booking['id'] . '/edit') ?>"><?= icon('edit') ?> Edit</a>
      <?php if (can('records.delete')): ?>
        <form method="post" action="<?= url('/bookings/' . $booking['id'] . '/delete') ?>" style="display:inline"
              data-confirm="Delete booking <?= e($booking['reference']) ?>? This cannot be undone.">
          <?= csrf_field() ?>
          <button class="btn btn--outline btn--danger" type="submit"><?= icon('trash') ?> Delete</button>
        </form>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</div>

<div class="grid-sidebar">
  <div>
    <div class="card">
      <div class="card__head"><div class="card__title">Trip</div></div>
      <div class="card__body">
        <dl class="dl">
          <dt>Reference</dt><dd><code><?= e($booking['reference']) ?></code></dd>
          <dt>Package</dt>
          <dd>
            <?php if ($package): ?>
              <a href="<?= url('/tour-packages/' . $package['id']) ?>"><?= e($package['name']) ?></a>
              <span class="text-muted">(<?= e($package['code']) ?>)</span>
            <?php else: ?>
              <span class="text-muted">Bespoke — no package</span>
            <?php endif; ?>
          </dd>
          <dt>Destination</dt><dd><?= e($booking['destination'] ?: '—') ?></dd>
          <dt>Travel dates</dt><dd><?= e($datesText) ?></dd>
          <dt>People</dt><dd><?= e($paxText) ?></dd>
        </dl>
      </div>
    </div>

    <div class="card">
      <div class="card__head">
        <div>
          <div class="card__title">Travellers</div>
          <div class="card__sub">The manifest — who is going, with the details tickets and visas need.</div>
        </div>
      </div>
      <div class="card__body">
        <?php if (!$travellers): ?>
          <p class="text-sm text-muted">No travellers named yet.</p>
        <?php else: ?>
          <div class="table-wrap">
            <table class="table table--compact">
              <thead>
                <tr><th>Name</th><th>Type</th><th>Passport</th><th>Nationality</th><?php if ($canManage): ?><th class="actions"></th><?php endif; ?></tr>
              </thead>
              <tbody>
                <?php foreach ($travellers as $t): ?>
                  <tr>
                    <td>
                      <span class="fw-600"><?= e($t['full_name']) ?></span>
                      <?php if ((int) $t['is_lead'] === 1): ?>
                        <span class="badge badge--navy">Lead</span>
                      <?php endif; ?>
                      <?php if ($t['notes']): ?>
                        <div class="text-xs text-muted"><?= e($t['notes']) ?></div>
                      <?php endif; ?>
                    </td>
                    <td class="text-sm"><?= e($travellerTypes[$t['traveller_type']] ?? $t['traveller_type']) ?></td>
                    <td class="text-sm"><?= e($t['passport_number'] ?: '—') ?></td>
                    <td class="text-sm"><?= e($t['nationality'] ?: '—') ?></td>
                    <?php if ($canManage): ?>
                      <td class="actions">
                        <form method="post" action="<?= url('/bookings/' . $booking['id'] . '/travellers/' . $t['id'] . '/delete') ?>"
                              data-confirm="Remove <?= e($t['full_name']) ?> from the manifest?">
                          <?= csrf_field() ?>
                          <button class="btn btn--ghost btn--sm" type="submit" title="Remove"><?= icon('x') ?></button>
                        </form>
                      </td>
                    <?php endif; ?>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>

        <?php if ($canManage): ?>
          <form method="post" action="<?= url('/bookings/' . $booking['id'] . '/travellers') ?>" class="mt-16">
            <?= csrf_field() ?>
            <div class="text-sm fw-600 mb-8">Add a traveller</div>
            <div class="row">
              <div class="col field">
                <label class="label" for="full_name">Full name <span class="req">*</span></label>
                <input class="input" type="text" id="full_name" name="full_name" required maxlength="160"
                       placeholder="As on their passport">
              </div>
              <div class="col field" style="max-width:150px">
                <label class="label" for="traveller_type">Type</label>
                <select class="select" id="traveller_type" name="traveller_type">
                  <?php foreach ($travellerTypes as $key => $label): ?>
                    <option value="<?= e($key) ?>"><?= e($label) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>
            <div class="row">
              <div class="col field">
                <label class="label" for="passport_number">Passport no.</label>
                <input class="input" type="text" id="passport_number" name="passport_number" maxlength="40">
              </div>
              <div class="col field">
                <label class="label" for="nationality">Nationality</label>
                <input class="input" type="text" id="nationality" name="nationality" maxlength="60">
              </div>
              <div class="col field">
                <label class="label" for="date_of_birth">Date of birth</label>
                <input class="input" type="date" id="date_of_birth" name="date_of_birth">
              </div>
            </div>
            <div class="field">
              <label class="label" for="traveller_notes">Notes</label>
              <input class="input" type="text" id="traveller_notes" name="notes" maxlength="255"
                     placeholder="Dietary needs, mobility, room-sharing">
            </div>
            <label class="check-row">
              <input type="checkbox" name="is_lead" value="1">
              <span><strong>Lead traveller</strong>
                <span class="text-xs text-muted d-block">The person we deal with. There is only ever one.</span>
              </span>
            </label>
            <div class="mt-16">
              <button class="btn btn--primary btn--sm" type="submit"><?= icon('plus') ?> Add to manifest</button>
            </div>
          </form>
        <?php endif; ?>
      </div>
    </div>

    <?php if ($booking['notes']): ?>
      <div class="card">
        <div class="card__head"><div class="card__title">Notes</div></div>
        <div class="card__body">
          <p style="white-space:pre-line;margin:0"><?= e($booking['notes']) ?></p>
        </div>
      </div>
    <?php endif; ?>
  </div>

  <aside>
    <?php if ($canManage): ?>
      <div class="card">
        <div class="card__head"><div class="card__title">Move it along</div></div>
        <div class="card__body">
          <form method="post" action="<?= url('/bookings/' . $booking['id'] . '/status') ?>" class="flex gap-8" style="align-items:flex-end">
            <?= csrf_field() ?>
            <div class="field" style="flex:1;margin:0">
              <label class="label" for="set-status">Status</label>
              <select class="select" id="set-status" name="status">
                <?php foreach ($statuses as $key => $label): ?>
                  <option value="<?= e($key) ?>" <?= $booking['status'] === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <button class="btn btn--primary" type="submit">Update</button>
          </form>
        </div>
      </div>
    <?php endif; ?>

    <div class="card">
      <div class="card__head"><div class="card__title">Money</div></div>
      <div class="card__body">
        <dl class="dl">
          <dt>Total price</dt><dd class="fw-700"><?= (float) $booking['total_amount'] > 0 ? $money($booking['total_amount']) : 'On request' ?></dd>
          <dt>Deposit</dt><dd><?= (float) $booking['deposit_amount'] > 0 ? $money($booking['deposit_amount']) : '—' ?></dd>
        </dl>

        <hr>

        <?php if ($invoice): ?>
          <div class="text-xs uppercase fw-700 text-muted mb-8">Invoice</div>
          <a class="flex items-center gap-8" href="<?= url('/invoices/' . $invoice['id']) ?>">
            <?= icon('receipt') ?> <span class="fw-600"><?= e($invoice['doc_number']) ?></span>
          </a>
          <div class="text-sm text-muted mt-4">
            <?= e(label_of($invoice['status'])) ?>
            <?php if ((float) $invoice['balance'] > 0): ?>
              · <span class="text-red fw-600"><?= $money($invoice['balance']) ?> outstanding</span>
            <?php else: ?>
              · <span class="text-green">Settled</span>
            <?php endif; ?>
          </div>
        <?php elseif (can('documents.manage') && (float) $booking['total_amount'] > 0 && $booking['status'] !== 'cancelled'): ?>
          <form method="post" action="<?= url('/bookings/' . $booking['id'] . '/invoice') ?>"
                data-confirm="Raise an invoice for <?= $money($booking['total_amount']) ?>? You can review and edit it before sending.">
            <?= csrf_field() ?>
            <button class="btn btn--primary btn--block" type="submit"><?= icon('receipt') ?> Raise invoice</button>
          </form>
          <div class="text-xs text-muted mt-8">
            Creates an invoice for the total above, which you then review and send.
          </div>
        <?php else: ?>
          <p class="text-sm text-muted" style="margin:0">
            <?php if ($booking['status'] === 'cancelled'): ?>
              This booking is cancelled.
            <?php elseif ((float) $booking['total_amount'] <= 0): ?>
              Set a total price to raise an invoice.
            <?php else: ?>
              No invoice raised yet.
            <?php endif; ?>
          </p>
        <?php endif; ?>
      </div>
    </div>

    <?php if ($client): ?>
      <div class="card">
        <div class="card__head"><div class="card__title">Client</div></div>
        <div class="card__body">
          <a class="fw-600" href="<?= url('/clients/' . $client['id']) ?>"><?= e($client['name']) ?></a>
          <?php if ($client['email']): ?>
            <div class="text-sm mt-4"><a href="mailto:<?= e($client['email']) ?>"><?= e($client['email']) ?></a></div>
          <?php endif; ?>
          <?php if ($client['phone']): ?>
            <div class="text-sm"><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $client['phone'])) ?>"><?= e($client['phone']) ?></a></div>
          <?php endif; ?>
        </div>
      </div>
    <?php endif; ?>
  </aside>
</div>
