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

$error = '';
$msg = '';
$banks = remita_bank_list();

// Resume mid-flow without re-creating mandate
$status = (string)$sub['status'];
if (in_array($status, ['cancelled', 'suspended', 'expired'], true)) {
    $error = 'This subscription is ' . $status . ' and cannot be set up again.';
} elseif (in_array($status, ['renewal_pending', 'active', 'grace_period'], true)
    || ($status === 'past_due' && !empty($sub['current_period_end']))) {
    $qs = ($status === 'renewal_pending' && empty($sub['current_period_end'])) ? '?pending=1' : '';
    header('Location: /subscription/' . urlencode($token) . $qs);
    exit;
} elseif ($status === 'past_due' && empty($sub['current_period_end']) && !empty($sub['remita_mandate_id'])) {
    // First debit failed after OTP — wait for cron/admin retry, not a new mandate form
    header('Location: /subscription/' . urlencode($token) . '?pending=1');
    exit;
} elseif (!empty($sub['remita_mandate_id']) && in_array($status, ['otp_pending', 'mandate_created', 'failed'], true)
    && empty($sub['current_period_end'])) {
    if ($status === 'otp_pending' && !empty($sub['remita_trans_ref'])) {
        header('Location: /subscribe/otp?token=' . urlencode($token));
        exit;
    }
    try {
        subscription_request_otp($pdo, $config, (int)$sub['id']);
        header('Location: /subscribe/otp?token=' . urlencode($token));
        exit;
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $error === '') {
    $bankCode = trim((string)($_POST['bank_code'] ?? ''));
    $account = preg_replace('/\D+/', '', (string)($_POST['account_number'] ?? '')) ?? '';
    if ($bankCode === '' || !isset($banks[$bankCode])) {
        $error = 'Select a valid bank.';
    } elseif (strlen($account) < 10) {
        $error = 'Enter a valid account number.';
    } elseif (!payments_remita_enabled($config)) {
        $error = 'Remita is not enabled.';
    } else {
        try {
            subscription_save_bank($pdo, $config, (int)$sub['id'], $bankCode, $account, $banks[$bankCode]);
            subscription_setup_mandate($pdo, $config, (int)$sub['id']);
            subscription_request_otp($pdo, $config, (int)$sub['id']);
            header('Location: /subscribe/otp?token=' . urlencode($token));
            exit;
        } catch (Throwable $e) {
            $error = $e->getMessage();
        }
    }
    $sub = subscription_find_by_token($pdo, $token) ?? $sub;
}

$printUrl = '';
if (!empty($sub['remita_mandate_id']) && !empty($sub['remita_request_id'])) {
    $printUrl = remita_print_mandate_url($config, (string)$sub['remita_mandate_id'], (string)$sub['remita_request_id']);
}

require __DIR__ . '/includes/header.php';
?>
<section class="pt-32 pb-section-gap min-h-screen">
  <div class="max-w-[560px] mx-auto px-gutter">
    <h1 class="font-display text-display text-on-surface mb-2">Set up Remita mandate</h1>
    <p class="text-on-surface-variant mb-6">Authorize Direct Debit for <strong class="text-on-surface"><?= h((string)$sub['title_snapshot']) ?></strong> (renews every <?= (int)$sub['interval_days'] ?> days).</p>
    <?php if ($error !== ''): ?>
      <div class="p-4 mb-4 rounded-lg bg-error-container text-on-error-container"><?= h($error) ?></div>
    <?php endif; ?>
    <form method="post" class="space-y-4 bg-surface-container-lowest p-6 rounded-xl border border-outline-variant/30">
      <div>
        <label class="block text-xs font-bold tracking-widest text-on-surface-variant mb-1">BANK</label>
        <select name="bank_code" required class="w-full h-12 rounded border border-outline-variant px-3">
          <option value="">Select bank</option>
          <?php foreach ($banks as $code => $label): ?>
            <option value="<?= h($code) ?>" <?= ((string)$sub['bank_code'] === $code) ? 'selected' : '' ?>><?= h($label) ?> (<?= h($code) ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label class="block text-xs font-bold tracking-widest text-on-surface-variant mb-1">ACCOUNT NUMBER</label>
        <input name="account_number" required class="w-full h-12 rounded border border-outline-variant px-3" placeholder="0123456789" autocomplete="off"/>
        <p class="text-xs text-on-surface-variant mt-1">Stored masked<?= !empty($config['remita']['debit_include_account']) ? ' and encrypted for renewals' : ' (cleared after mandate if Remita debit is mandate-only)' ?>.</p>
      </div>
      <button class="w-full bg-primary text-on-primary py-4 rounded-lg font-semibold" type="submit">Create mandate &amp; send OTP</button>
    </form>
    <?php if ($printUrl !== ''): ?>
      <p class="mt-4 text-sm"><a class="text-primary font-semibold hover:underline" href="<?= h($printUrl) ?>" target="_blank" rel="noopener">Print / view mandate form</a></p>
    <?php endif; ?>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
