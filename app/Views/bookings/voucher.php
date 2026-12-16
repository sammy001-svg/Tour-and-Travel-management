<?php
require_once APP_PATH . '/Views/partials/icons.php';

$logoPath = $company['logo'] ? url('files/' . $company['logo']) : null;
$fmt = static fn($a): string => e($booking['currency']) . ' ' . number_format((float) $a, 2);

$adults   = (int) $booking['pax_adults'];
$children = (int) $booking['pax_children'];
$paxText  = $adults . ' adult' . ($adults === 1 ? '' : 's')
    . ($children > 0 ? ', ' . $children . ' child' . ($children === 1 ? '' : 'ren') : '');

$datesText = 'To be confirmed';
if ($booking['start_date']) {
    $datesText = fdate($booking['start_date']);
    if ($booking['end_date']) {
        $datesText .= ' – ' . fdate($booking['end_date']);
        $nights = (int) floor((strtotime($booking['end_date']) - strtotime($booking['start_date'])) / 86400);
        if ($nights > 0) {
            $datesText .= ' (' . $nights . ' night' . ($nights === 1 ? '' : 's') . ')';
        }
    }
}

/** Split a package's inclusion/exclusion block into lines. */
$lines = static function (?string $text): array {
    if ($text === null || trim($text) === '') return [];
    return array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $text)), static fn($l) => $l !== ''));
};
$included = $package ? $lines($package['inclusions'] ?? null) : [];
$excluded = $package ? $lines($package['exclusions'] ?? null) : [];
?>

<div class="print-bar no-print">
  <a class="btn btn--outline btn--sm" href="<?= url('/bookings/' . $booking['id']) ?>">
    <?= icon('arrow-left') ?> Back
  </a>
  <a class="btn btn--primary btn--sm" href="<?= url('/bookings/' . $booking['id'] . '/voucher?auto=1') ?>">
    <?= icon('printer') ?> Print
  </a>
  <span class="text-sm text-muted">
    Use your browser's “Save as PDF” option in the print dialog to produce a PDF.
  </span>
</div>

<div class="doc-sheet">

  <header class="doc-head">
    <div>
      <?php if ($logoPath): ?>
        <img class="doc-head__logo" src="<?= e($logoPath) ?>" alt="<?= e($company['name']) ?>">
      <?php endif; ?>
      <div class="doc-head__company"><?= e($company['name']) ?></div>
      <?php if ($company['tagline']): ?>
        <div class="doc-head__tag"><?= e($company['tagline']) ?></div>
      <?php endif; ?>
      <div class="doc-head__lines">
        <?php if ($company['address']): ?><?= e($company['address']) ?><br><?php endif; ?>
        <?php if ($company['phone']): ?><?= e($company['phone']) ?><br><?php endif; ?>
        <?php if ($company['email']): ?><?= e($company['email']) ?><br><?php endif; ?>
        <?php if ($company['website']): ?><?= e($company['website']) ?><?php endif; ?>
      </div>
    </div>

    <div class="doc-head__right">
      <div class="doc-head__type">Booking Voucher</div>
      <div class="doc-head__no"><?= e($booking['reference']) ?></div>
      <div class="doc-head__dates">
        <strong>Issued:</strong> <?= e(fdate(date('Y-m-d'))) ?><br>
        <strong>Status:</strong> <?= e($statuses[$booking['status']] ?? $booking['status']) ?>
      </div>
    </div>
  </header>

  <section class="doc-parties">
    <div class="doc-party">
      <div class="doc-party__label">Prepared for</div>
      <div class="doc-party__name"><?= e($client['name'] ?? '') ?></div>
      <div class="doc-party__lines">
        <?php if (!empty($client['contact_person'])): ?>Attn: <?= e($client['contact_person']) ?><br><?php endif; ?>
        <?php if (!empty($client['address'])): ?><?= e($client['address']) ?><br><?php endif; ?>
        <?php if (!empty($client['city'])): ?><?= e($client['city']) ?><br><?php endif; ?>
        <?php if (!empty($client['phone'])): ?><?= e($client['phone']) ?><br><?php endif; ?>
        <?php if (!empty($client['email'])): ?><?= e($client['email']) ?><?php endif; ?>
      </div>
    </div>

    <div class="doc-party">
      <div class="doc-party__label">Your trip</div>
      <div class="doc-party__name"><?= e($booking['title']) ?></div>
      <div class="doc-party__lines">
        <?php if ($package): ?><?= e($package['name']) ?> (<?= e($package['code']) ?>)<br><?php endif; ?>
        <?php if ($booking['destination']): ?><strong>Destination:</strong> <?= e($booking['destination']) ?><br><?php endif; ?>
        <strong>Travel:</strong> <?= e($datesText) ?><br>
        <strong>Travellers:</strong> <?= e($paxText) ?>
      </div>
    </div>
  </section>

  <?php if ($package && $package['summary']): ?>
    <section class="doc-section">
      <div class="doc-section__label">About your trip</div>
      <div class="doc-section__body"><?= e($package['summary']) ?></div>
    </section>
  <?php endif; ?>

  <?php if ($itinerary): ?>
    <section class="doc-section">
      <div class="doc-section__label">Day by day</div>
      <?php foreach ($itinerary as $it): ?>
        <div style="margin:0 0 10px">
          <div style="font-weight:700;font-size:12.5px">Day <?= (int) $it['day_number'] ?> — <?= e($it['title']) ?></div>
          <?php if ($it['description']): ?>
            <div class="doc-section__body" style="margin-top:2px"><?= e($it['description']) ?></div>
          <?php endif; ?>
          <?php if ($it['overnight'] || $it['meals']): ?>
            <div style="font-size:11px;color:var(--slate-500);margin-top:2px">
              <?php if ($it['overnight']): ?>Overnight: <?= e($it['overnight']) ?><?php endif; ?>
              <?php if ($it['meals']): ?><?= $it['overnight'] ? ' · ' : '' ?>Meals: <?= e($it['meals']) ?><?php endif; ?>
            </div>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </section>
  <?php endif; ?>

  <?php if ($travellers): ?>
    <section class="doc-section">
      <div class="doc-section__label">Travellers</div>
      <table class="doc-table">
        <thead>
          <tr><th>Name</th><th>Type</th><th>Passport</th><th>Nationality</th></tr>
        </thead>
        <tbody>
          <?php foreach ($travellers as $t): ?>
            <tr>
              <td>
                <?= e($t['full_name']) ?>
                <?php if ((int) $t['is_lead'] === 1): ?> <strong>(lead)</strong><?php endif; ?>
              </td>
              <td><?= e($travellerTypes[$t['traveller_type']] ?? $t['traveller_type']) ?></td>
              <td><?= e($t['passport_number'] ?: '—') ?></td>
              <td><?= e($t['nationality'] ?: '—') ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </section>
  <?php endif; ?>

  <?php if ($included || $excluded): ?>
    <section class="doc-section">
      <?php if ($included): ?>
        <div class="doc-section__label">What's included</div>
        <div class="doc-section__body"><?= e(implode("\n", array_map(static fn($i) => '• ' . $i, $included))) ?></div>
      <?php endif; ?>
      <?php if ($excluded): ?>
        <div class="doc-section__label" style="margin-top:14px">Not included</div>
        <div class="doc-section__body"><?= e(implode("\n", array_map(static fn($i) => '• ' . $i, $excluded))) ?></div>
      <?php endif; ?>
    </section>
  <?php endif; ?>

  <?php if ((float) $booking['total_amount'] > 0): ?>
    <div class="doc-totals">
      <div class="doc-totals__inner">
        <div class="doc-totals__row"><span>Trip price</span><span><?= $fmt($booking['total_amount']) ?></span></div>
        <?php if ((float) $booking['deposit_amount'] > 0): ?>
          <div class="doc-totals__row"><span>Deposit to confirm</span><span><?= $fmt($booking['deposit_amount']) ?></span></div>
        <?php endif; ?>
        <?php if ($invoice): ?>
          <div class="doc-totals__row doc-totals__row--paid"><span>Paid (<?= e($invoice['doc_number']) ?>)</span><span><?= $fmt($invoice['amount_paid']) ?></span></div>
          <?php if ((float) $invoice['balance'] > 0.009): ?>
            <div class="doc-totals__row doc-totals__row--due"><span>Balance due</span><span><?= $fmt($invoice['balance']) ?></span></div>
          <?php endif; ?>
        <?php endif; ?>
        <div class="doc-totals__row--grand" style="display:flex;justify-content:space-between">
          <span>Total</span><span><?= $fmt($booking['total_amount']) ?></span>
        </div>
      </div>
    </div>
  <?php endif; ?>

  <?php if ($booking['notes']): ?>
    <section class="doc-section">
      <div class="doc-section__label">Notes</div>
      <div class="doc-section__body"><?= e($booking['notes']) ?></div>
    </section>
  <?php endif; ?>

  <footer class="doc-foot">
    <strong>Thank you for travelling with <?= e($company['name']) ?>.</strong><br>
    Please carry this voucher with you. Any questions, reach us
    <?php if ($company['phone']): ?>on <?= e($company['phone']) ?><?php endif; ?>
    <?php if ($company['email']): ?> or at <?= e($company['email']) ?><?php endif; ?>.
  </footer>

</div>
