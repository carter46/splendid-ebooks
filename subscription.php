<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$token = (string)($_GET['token'] ?? '');
$sub = $token !== '' ? subscription_find_by_token($pdo, $token) : null;
if (!$sub) {
    http_response_code(404);
    echo 'Subscription not found';
    exit;
}

$pendingNotice = isset($_GET['pending']);
$hasAccess = subscription_has_access($sub);
$ebookStmt = $pdo->prepare('SELECT * FROM ebooks WHERE id = ? LIMIT 1');
$ebookStmt->execute([(int)$sub['ebook_id']]);
$ebook = $ebookStmt->fetch() ?: [];

require __DIR__ . '/includes/header.php';
?>
<section class="pt-32 pb-section-gap min-h-screen">
  <div class="max-w-[720px] mx-auto px-gutter text-center">
    <h1 class="font-display text-display text-on-surface mb-2">
      <?= $hasAccess ? 'Subscription active' : 'Subscription status' ?>
    </h1>
    <p class="text-on-surface-variant mb-2"><?= h((string)$sub['title_snapshot']) ?></p>
    <p class="text-sm text-on-surface-variant mb-8">Status: <strong class="text-on-surface"><?= h((string)$sub['status']) ?></strong>
      · Renews every <?= (int)$sub['interval_days'] ?> days
      <?php if (!empty($sub['current_period_end'])): ?>
        · Access until <?= h((string)$sub['current_period_end']) ?>
      <?php endif; ?>
    </p>

    <?php if ($pendingNotice && !$hasAccess): ?>
      <div class="mb-6 p-4 rounded-lg border border-outline-variant/30 bg-surface-container-low text-left text-sm text-on-surface-variant">
        First Remita debit was submitted. Access unlocks when Remita confirms the debit (webhook). Refresh this page shortly.
      </div>
    <?php endif; ?>

    <div class="elevation-1 rounded-xl p-8 border border-outline-variant/30 bg-surface-container-lowest text-left space-y-4">
      <?php if ($hasAccess && !empty($ebook['file_path'])): ?>
        <p class="text-on-surface-variant text-sm">Your subscription download (local file while the period is valid):</p>
        <a class="inline-flex bg-[#635BFF] text-white px-6 py-3 rounded font-semibold"
           href="/subscription-download?token=<?= h(urlencode($token)) ?>">Download ebook</a>
      <?php elseif (in_array((string)$sub['status'], ['pending_mandate', 'mandate_created', 'otp_pending'], true)): ?>
        <p class="text-on-surface-variant">Complete mandate setup to continue.</p>
        <a class="text-primary font-semibold hover:underline" href="/subscribe/mandate?token=<?= h(urlencode($token)) ?>">Continue mandate</a>
      <?php else: ?>
        <p class="text-on-surface-variant">No download access right now. If you just paid, wait for Remita confirmation or contact support with your email.</p>
      <?php endif; ?>
      <p class="text-xs text-on-surface-variant pt-4">Account on file: <?= h((string)$sub['account_masked']) ?> · <?= h((string)$sub['bank_name']) ?></p>
    </div>
    <a class="inline-block mt-8 text-secondary hover:text-primary" href="/">Return to Library</a>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
