<?php
/**
 * Which door.
 *
 * Staff and clients sign in to this system at different doors, and
 * neither account works in the other's form. Asking once, here, is kinder
 * than letting somebody
 * find out by being refused — and the refusal has to stay vague, because
 * a form that says "no such customer" tells a stranger who our customers
 * are.
 */
require_once APP_PATH . '/Views/partials/icons.php';
?>

<h1 class="login__title">Sign in</h1>
<p class="login__intro">Which of these are you?</p>

<div class="choose">
  <a class="choose__row" href="<?= url('/login') ?>">
    <span class="choose__icon choose__icon--staff"><?= icon('briefcase') ?></span>
    <span class="choose__body">
      <strong>Staff</strong>
      <em>You work here. Clients, quotations, invoices and the rest of the system.</em>
    </span>
    <span class="choose__go"><?= icon('chevron-right') ?></span>
  </a>

  <?php if ($portalOn): ?>
    <a class="choose__row" href="<?= url('/portal/login') ?>">
      <span class="choose__icon choose__icon--client"><?= icon('user') ?></span>
      <span class="choose__body">
        <strong>Customer</strong>
        <em>Your quotations, invoices and statements, and paying what you owe.</em>
      </span>
      <span class="choose__go"><?= icon('chevron-right') ?></span>
    </a>
  <?php endif; ?>
</div>
