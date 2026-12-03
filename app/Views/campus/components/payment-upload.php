<?php
use App\Models\PaymentReceipts;

$row = (new PaymentReceipts())->registration(session()->get('campus_account'), $eventId, true);
$status = $row['receipt_status'] ?? 'unpaid';
?>
<section class="receipt-upload" aria-labelledby="receipt-upload-title">
  <h3 id="receipt-upload-title">Payment receipt</h3>
  <?php if ($message = session()->getFlashdata('receipt_success')): ?><p class="receipt-success" role="status"><?= esc($message) ?></p><?php endif ?>
  <?php if ($error = session()->getFlashdata('receipt_error')): ?><p class="receipt-error" role="alert"><?= esc($error) ?></p><?php endif ?>
  <?php if ($row === null): ?>
    <p>Register for this event to submit a payment receipt.</p>
  <?php else: ?>
    <p>Payment status <span class="receipt-status is-<?= esc($status, 'attr') ?>"><?= esc(PaymentReceipts::LABELS[$status]) ?></span></p>
    <?php if ($status === 'rejected'): ?>
      <p class="receipt-error"><strong>Rejection reason</strong> <?= esc($row['payment_rejection_reason'] ?? 'Please submit a new receipt.') ?></p>
    <?php endif ?>
    <?php if (! empty($row['receipt_path'])): ?>
      <p><a class="button" href="<?= site_url('student/payments/' . (int) $row['id'] . '/receipt') ?>" target="_blank" rel="noopener">View submitted receipt</a></p>
    <?php endif ?>
    <?php if (in_array($status, ['unpaid', 'rejected'], true)): ?>
      <form method="post" enctype="multipart/form-data" action="<?= site_url('student/events/' . $eventId . '/receipt') ?>" data-receipt-upload>
        <?= csrf_field() ?>
        <label class="receipt-drop" data-receipt-drop>
          <strong><?= $status === 'rejected' ? 'Choose a replacement receipt' : 'Choose or drop a receipt' ?></strong>
          <small>JPG, JPEG, PNG, WebP, or PDF up to 5 MB.</small>
          <input name="receipt" type="file" accept=".jpg,.jpeg,.png,.webp,.pdf" required>
        </label>
        <p data-receipt-name role="status"></p>
        <img class="receipt-preview" data-receipt-preview hidden alt="Selected receipt preview">
        <button type="submit" class="button primary">Submit receipt</button>
      </form>
    <?php endif ?>
  <?php endif ?>
</section>
