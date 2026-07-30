<?php
declare(strict_types=1);

require_once __DIR__ . '/_auth.php';
admin_require_login();

/** @var PDO $pdo */
/** @var array $config */

$msg = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $dodoEnabled = isset($_POST['payments_dodo_enabled']) ? '1' : '0';
    $remitaEnabled = isset($_POST['payments_remita_enabled']) ? '1' : '0';
    settings_set($pdo, 'payments_dodo_enabled', $dodoEnabled);
    settings_set($pdo, 'payments_remita_enabled', $remitaEnabled);

    $dodoEnv = (string)($_POST['dodo_env'] ?? 'test');
    if (!in_array($dodoEnv, ['test', 'live'], true)) {
        $dodoEnv = 'test';
    }
    settings_set($pdo, 'dodo_env', $dodoEnv);

    $dodoKey = trim((string)($_POST['dodo_api_key'] ?? ''));
    if ($dodoKey !== '') {
        settings_set($pdo, 'dodo_api_key', $dodoKey);
    }
    $dodoWh = trim((string)($_POST['dodo_webhook_secret'] ?? ''));
    if ($dodoWh !== '') {
        settings_set($pdo, 'dodo_webhook_secret', $dodoWh);
    }
    settings_set($pdo, 'dodo_return_url_base', trim((string)($_POST['dodo_return_url_base'] ?? '')));

    $remitaEnv = (string)($_POST['remita_env'] ?? 'demo');
    if (!in_array($remitaEnv, ['demo', 'live'], true)) {
        $remitaEnv = 'demo';
    }
    settings_set($pdo, 'remita_env', $remitaEnv);

    foreach (['remita_merchant_id', 'remita_service_type_id', 'remita_api_key', 'remita_api_token', 'remita_webhook_secret', 'remita_cron_key', 'remita_pii_key'] as $k) {
        $v = trim((string)($_POST[$k] ?? ''));
        if ($v !== '') {
            settings_set($pdo, $k, $v);
        }
    }

    settings_set($pdo, 'remita_debit_include_account', isset($_POST['remita_debit_include_account']) ? '1' : '0');
    $wait = (int)($_POST['remita_webhook_wait_minutes'] ?? 20);
    settings_set($pdo, 'remita_webhook_wait_minutes', (string)max(5, min(120, $wait)));

    // Auto-generate PII key if Remita on and missing
    if ($remitaEnabled === '1' && settings_get($pdo, 'remita_pii_key', '') === '' && trim((string)($config['remita']['pii_key'] ?? '')) === '') {
        settings_set($pdo, 'remita_pii_key', bin2hex(random_bytes(24)));
        $msg = 'Payments saved. A Remita PII encryption key was auto-generated — back it up.';
    } else {
        $msg = 'Payment settings saved.';
    }

    settings_apply_to_config($pdo, $config);
}

$dodoEnabled = settings_get($pdo, 'payments_dodo_enabled', payments_dodo_enabled($config) ? '1' : '0') === '1';
$remitaEnabled = settings_get($pdo, 'payments_remita_enabled', !empty($config['remita']['enabled']) ? '1' : '0') === '1';
$dodoEnv = settings_get($pdo, 'dodo_env', (string)($config['dodo']['env'] ?? 'test'));
$remitaEnv = settings_get($pdo, 'remita_env', (string)($config['remita']['env'] ?? 'demo'));
$includeAccount = settings_get($pdo, 'remita_debit_include_account', !empty($config['remita']['debit_include_account']) ? '1' : '0') === '1';
$waitMinutes = settings_get($pdo, 'remita_webhook_wait_minutes', (string)($config['remita']['webhook_wait_minutes'] ?? 20));
$cronKey = settings_get($pdo, 'remita_cron_key', (string)($config['remita']['cron_key'] ?? ''));
$siteUrl = rtrim((string)(defined('SITE_URL') ? SITE_URL : ''), '/');

ob_start();
?>
<div class="bg-white border border-gray-200 rounded-xl p-6 mb-6">
  <div class="text-xl font-bold mb-1">Payments</div>
  <div class="text-sm text-gray-600">Enable and configure Dodo (one-time) and Remita Direct Debit (subscriptions) independently. Leave secret fields blank to keep existing values.</div>
</div>

<?php if ($msg !== ''): ?>
  <div class="p-3 rounded bg-green-50 border border-green-200 text-green-700 mb-4"><?= h($msg) ?></div>
<?php endif; ?>
<?php if ($error !== ''): ?>
  <div class="p-3 rounded bg-red-50 border border-red-200 text-red-700 mb-4"><?= h($error) ?></div>
<?php endif; ?>

<form method="post" class="space-y-6">
  <div class="bg-white border border-gray-200 rounded-xl p-6 space-y-4">
    <div class="font-bold text-lg">Dodo Payments (one-time)</div>
    <label class="flex items-center gap-2 text-sm">
      <input type="checkbox" name="payments_dodo_enabled" <?= $dodoEnabled ? 'checked' : '' ?> />
      Enable Dodo
    </label>
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
      <div>
        <label class="block text-xs font-bold tracking-widest text-gray-600 mb-1">ENVIRONMENT</label>
        <select name="dodo_env" class="w-full h-11 rounded border-gray-300">
          <option value="test" <?= $dodoEnv === 'test' ? 'selected' : '' ?>>test</option>
          <option value="live" <?= $dodoEnv === 'live' ? 'selected' : '' ?>>live</option>
        </select>
      </div>
      <div>
        <label class="block text-xs font-bold tracking-widest text-gray-600 mb-1">RETURN URL BASE</label>
        <input name="dodo_return_url_base" value="<?= h(settings_get($pdo, 'dodo_return_url_base', '')) ?>" class="w-full h-11 rounded border-gray-300" placeholder="Optional"/>
      </div>
      <div class="sm:col-span-2">
        <label class="block text-xs font-bold tracking-widest text-gray-600 mb-1">API KEY</label>
        <input name="dodo_api_key" type="password" autocomplete="new-password" class="w-full h-11 rounded border-gray-300" placeholder="<?= trim((string)($config['dodo']['api_key'] ?? '')) !== '' ? '•••• saved — enter to replace' : 'Paste API key' ?>"/>
      </div>
      <div class="sm:col-span-2">
        <label class="block text-xs font-bold tracking-widest text-gray-600 mb-1">WEBHOOK SECRET</label>
        <input name="dodo_webhook_secret" type="password" autocomplete="new-password" class="w-full h-11 rounded border-gray-300" placeholder="<?= trim((string)($config['dodo']['webhook_secret'] ?? '')) !== '' ? '•••• saved — enter to replace' : 'Paste webhook secret' ?>"/>
      </div>
    </div>
    <p class="text-xs text-gray-500">Webhook URL: <code><?= h($siteUrl) ?>/api/webhooks/dodo</code></p>
  </div>

  <div class="bg-white border border-gray-200 rounded-xl p-6 space-y-4">
    <div class="font-bold text-lg">Remita Direct Debit (subscriptions)</div>
    <label class="flex items-center gap-2 text-sm">
      <input type="checkbox" name="payments_remita_enabled" <?= $remitaEnabled ? 'checked' : '' ?> />
      Enable Remita
    </label>
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
      <div>
        <label class="block text-xs font-bold tracking-widest text-gray-600 mb-1">ENVIRONMENT</label>
        <select name="remita_env" class="w-full h-11 rounded border-gray-300">
          <option value="demo" <?= $remitaEnv === 'demo' ? 'selected' : '' ?>>demo</option>
          <option value="live" <?= $remitaEnv === 'live' ? 'selected' : '' ?>>live</option>
        </select>
      </div>
      <div>
        <label class="block text-xs font-bold tracking-widest text-gray-600 mb-1">WEBHOOK WAIT (MINUTES)</label>
        <input name="remita_webhook_wait_minutes" type="number" min="5" max="120" value="<?= h($waitMinutes) ?>" class="w-full h-11 rounded border-gray-300"/>
        <p class="text-xs text-gray-500 mt-1">Debit Status poll only after this wait if webhook missing.</p>
      </div>
      <div>
        <label class="block text-xs font-bold tracking-widest text-gray-600 mb-1">MERCHANT ID</label>
        <input name="remita_merchant_id" value="<?= h(settings_get($pdo, 'remita_merchant_id', (string)($config['remita']['merchant_id'] ?? ''))) ?>" class="w-full h-11 rounded border-gray-300"/>
      </div>
      <div>
        <label class="block text-xs font-bold tracking-widest text-gray-600 mb-1">SERVICE TYPE ID</label>
        <input name="remita_service_type_id" value="<?= h(settings_get($pdo, 'remita_service_type_id', (string)($config['remita']['service_type_id'] ?? ''))) ?>" class="w-full h-11 rounded border-gray-300"/>
      </div>
      <div>
        <label class="block text-xs font-bold tracking-widest text-gray-600 mb-1">API KEY</label>
        <input name="remita_api_key" type="password" autocomplete="new-password" class="w-full h-11 rounded border-gray-300" placeholder="Leave blank to keep"/>
      </div>
      <div>
        <label class="block text-xs font-bold tracking-widest text-gray-600 mb-1">API TOKEN</label>
        <input name="remita_api_token" type="password" autocomplete="new-password" class="w-full h-11 rounded border-gray-300" placeholder="Leave blank to keep"/>
      </div>
      <div>
        <label class="block text-xs font-bold tracking-widest text-gray-600 mb-1">WEBHOOK SECRET</label>
        <input name="remita_webhook_secret" type="password" autocomplete="new-password" class="w-full h-11 rounded border-gray-300" placeholder="Optional"/>
      </div>
      <div>
        <label class="block text-xs font-bold tracking-widest text-gray-600 mb-1">CRON KEY</label>
        <input name="remita_cron_key" value="<?= h($cronKey) ?>" class="w-full h-11 rounded border-gray-300" placeholder="Secret query key for cron URL"/>
      </div>
      <div class="sm:col-span-2">
        <label class="block text-xs font-bold tracking-widest text-gray-600 mb-1">PII ENCRYPTION KEY</label>
        <input name="remita_pii_key" type="password" autocomplete="new-password" class="w-full h-11 rounded border-gray-300" placeholder="Leave blank to keep / auto-generate when enabling"/>
      </div>
    </div>
    <label class="flex items-center gap-2 text-sm">
      <input type="checkbox" name="remita_debit_include_account" <?= $includeAccount ? 'checked' : '' ?> />
      Include funding account on Send Debit (disable only if Remita docs confirm mandateId-only debits)
    </label>
    <p class="text-xs text-gray-500">Webhook: <code><?= h($siteUrl) ?>/api/webhooks/remita</code></p>
    <p class="text-xs text-gray-500">Cron (daily): <code><?= h($siteUrl) ?>/cron/remita_renewals.php?key=YOUR_CRON_KEY</code></p>
  </div>

  <button type="submit" class="h-11 px-6 rounded bg-[#493ee5] text-white font-semibold hover:brightness-110">Save payment settings</button>
</form>
<?php
$content = ob_get_clean();
$title = 'Payments';
require __DIR__ . '/_layout.php';
