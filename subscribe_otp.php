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

$status = (string)$sub['status'];
if (in_array($status, ['renewal_pending', 'active', 'past_due', 'grace_period'], true)) {
    header('Location: /subscription/' . urlencode($token) . (isset($_GET['pending']) ? '?pending=1' : ''));
    exit;
}
if (in_array($status, ['pending_mandate'], true) || empty($sub['remita_mandate_id'])) {
    header('Location: /subscribe/mandate?token=' . urlencode($token));
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $otp = trim((string)($_POST['otp'] ?? ''));
    $card = trim((string)($_POST['card'] ?? ''));
    if ($otp === '' || $card === '') {
        $error = 'OTP and CARD values are required (Remita authorization).';
    } else {
        try {
            subscription_validate_otp($pdo, $config, (int)$sub['id'], $otp, $card);
            header('Location: /subscription/' . urlencode($token) . '?pending=1');
            exit;
        } catch (Throwable $e) {
            $error = $e->getMessage();
        }
    }
}

$printUrl = '';
if (!empty($sub['remita_mandate_id']) && !empty($sub['remita_request_id'])) {
    $printUrl = remita_print_mandate_url($config, (string)$sub['remita_mandate_id'], (string)$sub['remita_request_id']);
}

require __DIR__ . '/includes/header.php';
?>
<section class="pt-32 pb-section-gap min-h-screen">
  <div class="max-w-[560px] mx-auto px-gutter">
    <h1 class="font-display text-display text-on-surface mb-2">Confirm OTP</h1>
    <p class="text-on-surface-variant mb-6">Enter the Remita OTP and CARD parameter to activate your Direct Debit mandate. The first debit is sent after activation and unlocks when Remita confirms (webhook).</p>
    <?php if ($error !== ''): ?>
      <div class="p-4 mb-4 rounded-lg bg-error-container text-on-error-container"><?= h($error) ?></div>
    <?php endif; ?>
    <form method="post" class="space-y-4 bg-surface-container-lowest p-6 rounded-xl border border-outline-variant/30">
      <div>
        <label class="block text-xs font-bold tracking-widest text-on-surface-variant mb-1">OTP</label>
        <input name="otp" required class="w-full h-12 rounded border border-outline-variant px-3" autocomplete="one-time-code"/>
      </div>
      <div>
        <label class="block text-xs font-bold tracking-widest text-on-surface-variant mb-1">CARD</label>
        <input name="card" required class="w-full h-12 rounded border border-outline-variant px-3" placeholder="As required by Remita (e.g. card/last digits)"/>
      </div>
      <button class="w-full bg-primary text-on-primary py-4 rounded-lg font-semibold" type="submit">Activate &amp; start first debit</button>
    </form>
    <?php if ($printUrl !== ''): ?>
      <p class="mt-4 text-sm"><a class="text-primary font-semibold hover:underline" href="<?= h($printUrl) ?>" target="_blank" rel="noopener">Print mandate</a> if your bank requires form activation.</p>
    <?php endif; ?>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
