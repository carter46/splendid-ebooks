<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$token = (string)($_GET['token'] ?? '');
if ($token === '' || strlen($token) < 20) {
    http_response_code(404);
    echo 'Not found';
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM orders WHERE order_token = ? LIMIT 1");
$stmt->execute([$token]);
$order = $stmt->fetch();
if (!$order) {
    http_response_code(404);
    echo 'Not found';
    exit;
}

// Dodo redirects here with ?payment_id=...&status=succeeded — confirm even if webhook is delayed
$order = dodo_confirm_order_from_return($pdo, $config, $order);

$itemStmt = $pdo->prepare(
    "SELECT oi.*, e.slug, e.cover_url, e.cover_path, e.dodo_entitlement_id
     FROM order_items oi
     JOIN ebooks e ON e.id = oi.ebook_id
     WHERE oi.order_id = ?
     ORDER BY oi.id ASC"
);
$itemStmt->execute([(int)$order['id']]);
$items = $itemStmt->fetchAll();

$status = (string)$order['status'];
$isPaid = ($status === 'paid');
$isRefunded = ($status === 'refunded');
$isPending = ($status === 'pending_payment');
$customerId = trim((string)($order['dodo_customer_id'] ?? ''));
$checkoutUrl = trim((string)($order['dodo_checkout_url'] ?? ''));
$portalUrl = dodo_customer_portal_url($config);

require __DIR__ . '/includes/header.php';
?>

<section class="pt-32 pb-section-gap min-h-screen flex flex-col items-center">
  <div class="max-w-[720px] w-full px-gutter text-center">
    <div class="mb-8 flex justify-center">
      <div class="w-20 h-20 rounded-full bg-primary-container/10 flex items-center justify-center text-primary">
        <span class="material-symbols-outlined !text-[48px]" style="font-variation-settings: 'FILL' 1;">
          <?= $isPaid ? 'check_circle' : ($isRefunded ? 'block' : 'hourglass_top') ?>
        </span>
      </div>
    </div>

    <h1 class="font-display text-display text-on-surface mb-4">
      <?php if ($isPaid): ?>
        Payment confirmed!
      <?php elseif ($isRefunded): ?>
        Order refunded
      <?php else: ?>
        Complete your payment
      <?php endif; ?>
    </h1>
    <p class="font-body-lg text-body-lg text-on-surface-variant mb-8">
      Order Code: <span class="font-semibold text-on-surface"><?= h((string)$order['order_code']) ?></span>
    </p>

    <div class="elevation-1 rounded-xl p-8 mb-12 flex flex-col items-center border border-outline-variant/30 bg-surface-container-lowest">
      <?php if ($isPending): ?>
        <div class="w-full text-left space-y-4">
          <p class="text-on-surface-variant">Your order is waiting for payment. Complete checkout to receive your digital downloads by email and on this page.</p>
          <?php if ($checkoutUrl !== ''): ?>
            <a class="inline-flex items-center justify-center w-full bg-primary text-on-primary px-6 py-4 rounded-lg font-label-caps text-label-caps hover:brightness-110 transition-all"
               href="<?= h($checkoutUrl) ?>">Continue to secure payment</a>
          <?php endif; ?>
          <p class="text-sm text-on-surface-variant">If you already paid, refresh this page in a moment while we confirm your payment.</p>
        </div>
      <?php elseif ($isRefunded): ?>
        <div class="w-full text-left space-y-4">
          <p class="text-on-surface-variant">This order was refunded and digital access has been revoked. If you believe this is an error, please <a class="text-primary font-semibold hover:underline" href="/contact">contact us</a>.</p>
        </div>
      <?php else: ?>
        <div class="w-full space-y-4">
          <p class="text-on-surface-variant text-sm mb-4">Your downloads are provided securely via Dodo Payments. Links expire after a short time — refresh this page anytime for new links.</p>
          <?php foreach ($items as $it): ?>
            <?php
              $entitlementId = trim((string)($it['dodo_entitlement_id'] ?? ''));
              $downloads = [];
              if ($customerId !== '' && $entitlementId !== '') {
                  $downloads = dodo_list_download_files($config, $entitlementId, $customerId);
              }
            ?>
            <div class="flex flex-col gap-3 p-4 rounded-xl border border-outline-variant/30 bg-surface-container-low text-left">
              <div class="flex items-center gap-4">
                <div class="w-14 aspect-[2/3] rounded-lg overflow-hidden bg-surface-container-high shrink-0">
                  <?php
                    $coverSrc = !empty($it['cover_path']) ? ('/cover.php?ebook=' . (int)$it['ebook_id']) : (string)($it['cover_url'] ?? '');
                  ?>
                  <?php if ($coverSrc !== ''): ?>
                    <img class="w-full h-full object-cover" alt="" src="<?= h($coverSrc) ?>"/>
                  <?php endif; ?>
                </div>
                <div class="flex-1">
                  <div class="font-headline-md text-on-surface"><?= h((string)$it['title_snapshot']) ?></div>
                  <div class="text-sm text-on-surface-variant">Qty: <?= (int)$it['qty'] ?></div>
                </div>
              </div>
              <?php if (count($downloads) > 0): ?>
                <div class="flex flex-wrap gap-2">
                  <?php foreach ($downloads as $dl): ?>
                    <a class="bg-[#635BFF] text-white px-6 py-3 rounded font-body-md font-semibold hover:brightness-95 transition-all shadow-sm"
                       href="<?= h($dl['download_url']) ?>" target="_blank" rel="noopener noreferrer">
                      Download <?= h($dl['filename']) ?>
                    </a>
                  <?php endforeach; ?>
                </div>
              <?php else: ?>
                <p class="text-sm text-on-surface-variant">Download links are being prepared. Check your email from Dodo Payments or refresh this page shortly.</p>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
          <p class="text-sm text-on-surface-variant pt-2">
            You can also access purchases anytime in the
            <a class="text-primary font-semibold hover:underline" href="<?= h($portalUrl) ?>" target="_blank" rel="noopener noreferrer">Dodo customer portal</a>.
          </p>
        </div>
      <?php endif; ?>

      <div class="w-full mt-8">
        <a class="block w-full py-3 text-secondary hover:bg-surface-container-low transition-colors rounded font-body-md text-body-md border border-outline-variant/30" href="/">
          Return to Library
        </a>
      </div>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
