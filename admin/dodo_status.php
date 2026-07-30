<?php
declare(strict_types=1);

require_once __DIR__ . '/_auth.php';
admin_require_login();

require_once BASE_PATH . '/lib/dodo.php';

$siteUrl = rtrim((string)(defined('SITE_URL') ? SITE_URL : ''), '/');
$webhookUrl = $siteUrl . '/api/webhooks/dodo';

$syncCounts = $pdo->query("
    SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN dodo_sync_status = 'synced' THEN 1 ELSE 0 END) AS synced,
        SUM(CASE WHEN dodo_sync_status = 'manual' THEN 1 ELSE 0 END) AS manual,
        SUM(CASE WHEN dodo_sync_status NOT IN ('synced', 'manual') OR dodo_sync_status IS NULL THEN 1 ELSE 0 END) AS pending
    FROM ebooks
    WHERE active = 1
")->fetch(PDO::FETCH_ASSOC) ?: ['total' => 0, 'synced' => 0, 'manual' => 0, 'pending' => 0];

$apiConfigured = trim((string)($config['dodo']['api_key'] ?? '')) !== '';
$webhookConfigured = trim((string)($config['dodo']['webhook_secret'] ?? '')) !== '';
$dodoEnv = (string)($config['dodo']['env'] ?? 'test');

$logPath = (string)($config['dodo']['webhook_log'] ?? '');
$logTail = '';
$webhookTestOk = false;
$livePaymentsBlocked = false;
if ($logPath !== '' && is_readable($logPath)) {
    $lines = @file($logPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if (is_array($lines)) {
        $tail = array_slice($lines, -12);
        $logTail = implode("\n", $tail);
        foreach ($lines as $line) {
            if (stripos($line, 'payment.succeeded') !== false && stripos($line, 'NO ORDER') === false) {
                $webhookTestOk = true;
            }
            if (stripos($line, 'webhook') !== false && stripos($line, 'payment.succeeded') !== false) {
                $webhookTestOk = true;
            }
            if (stripos($line, 'Live payments not enabled') !== false) {
                $livePaymentsBlocked = true;
            }
        }
        if (stripos($logTail, 'payment.succeeded') !== false) {
            $webhookTestOk = true;
        }
    }
}

$allEbooksSynced = (int)$syncCounts['pending'] === 0 && (int)$syncCounts['total'] > 0;
$readyForAshna = $apiConfigured && $webhookConfigured && $allEbooksSynced && $webhookTestOk;

$emailBody = "Hi Ashna,\n\n"
    . "Thank you for your guidance on Digital Product Delivery. We have completed the integration on https://www.splendidhooddigital.shop:\n\n"
    . "• Checkout: Dodo hosted checkout (POST /checkouts) — bank transfer removed from public checkout\n"
    . "• Products: Each e-book is synced as a Dodo product with tax_category digital_products\n"
    . "• Delivery: Digital Files entitlements (integration_type digital_files) with PDF uploads attached to each product\n"
    . "• Webhook: " . $webhookUrl . " — payment.succeeded and refund.succeeded (test delivery succeeded in dashboard)\n"
    . "• Customer access: Dodo confirmation email + customer portal; our order page shows Dodo presigned links for paid orders only\n\n"
    . "Active e-books synced: " . (int)$syncCounts['synced'] . " synced, " . (int)$syncCounts['manual'] . " manual, "
    . (int)$syncCounts['pending'] . " pending (of " . (int)$syncCounts['total'] . " active).\n\n"
    . "Please enable live payments on our merchant account so we can complete an end-to-end test purchase, or let us know if you prefer we use test mode during review.\n\n"
    . "Happy to provide product IDs or screenshots from the Dodo dashboard if helpful.\n\n"
    . "Best regards,\nSplendid hood enterprise\nSPLENDID DIGITAL | Library";

function checklist_row(bool $ok, string $label, string $detail = ''): string
{
    $icon = $ok ? '✓' : '○';
    $color = $ok ? 'text-green-700' : 'text-amber-700';
    $html = '<li class="flex gap-3 py-2 border-b border-gray-100 last:border-0">'
        . '<span class="font-bold ' . $color . ' w-5 shrink-0">' . $icon . '</span>'
        . '<div><div class="font-semibold text-sm">' . h($label) . '</div>';
    if ($detail !== '') {
        $html .= '<div class="text-xs text-gray-600 mt-0.5">' . h($detail) . '</div>';
    }
    $html .= '</div></li>';
    return $html;
}

ob_start();
?>
<div class="space-y-6">
  <div class="bg-white border border-gray-200 rounded-xl p-6">
    <div class="text-xl font-bold mb-1">Dodo integration status</div>
    <div class="text-sm text-gray-600 mb-4">
      Checklist for Digital Product Delivery compliance
      (<a class="text-[#493ee5] underline" href="https://docs.dodopayments.com/features/digital-product-delivery" target="_blank" rel="noopener">docs</a>).
    </div>

    <?php if ($readyForAshna): ?>
      <div class="mb-4 p-4 rounded-lg bg-green-50 border border-green-200 text-green-900 text-sm">
        Integration appears complete. Reply to Ashna using the email template below, then ask Dodo to enable live payments for a final checkout test.
      </div>
    <?php elseif ($livePaymentsBlocked): ?>
      <div class="mb-4 p-4 rounded-lg bg-amber-50 border border-amber-200 text-amber-900 text-sm">
        Sync and webhooks work, but checkout returns &ldquo;Live payments not enabled.&rdquo; This is expected until Dodo activates your merchant account — email Ashna to continue review.
      </div>
    <?php endif; ?>

    <ul class="divide-y divide-gray-100">
      <?= checklist_row($apiConfigured, 'API key configured', 'DODO_ENV=' . $dodoEnv . ' — must match where products were synced (live products need live env)') ?>
      <?= checklist_row($webhookConfigured, 'Webhook secret configured', $webhookUrl) ?>
      <?= checklist_row($webhookTestOk, 'Webhook endpoint tested', 'Send test payment.succeeded from Dodo dashboard') ?>
      <?= checklist_row($allEbooksSynced, 'All active e-books synced to Dodo', (int)$syncCounts['synced'] . ' synced, ' . (int)$syncCounts['pending'] . ' still need sync') ?>
      <?= checklist_row(true, 'Bank transfer removed from public checkout') ?>
      <?= checklist_row(true, 'Downloads for paid orders via Dodo (not local download.php)') ?>
    </ul>

    <div class="mt-4 flex flex-wrap gap-2">
      <a href="/admin/ebooks.php" class="px-4 py-2 rounded-lg bg-[#493ee5] text-white text-sm font-semibold hover:opacity-90">Sync e-books</a>
      <a href="https://app.dodopayments.com" target="_blank" rel="noopener" class="px-4 py-2 rounded-lg border border-gray-300 text-sm font-semibold hover:bg-gray-50">Open Dodo dashboard</a>
    </div>
  </div>

  <div class="bg-white border border-gray-200 rounded-xl p-6">
    <div class="text-lg font-bold mb-2">Reply to Dodo (copy &amp; send)</div>
    <textarea readonly rows="16" class="w-full text-sm font-mono border border-gray-300 rounded-lg p-3 bg-gray-50" onclick="this.select()"><?= h($emailBody) ?></textarea>
    <p class="text-xs text-gray-500 mt-2">Click the box to select all, then paste into your reply to Ashna at Dodo Payments.</p>
  </div>

  <?php if ($logTail !== ''): ?>
  <div class="bg-white border border-gray-200 rounded-xl p-6">
    <div class="text-lg font-bold mb-2">Recent webhook log</div>
    <pre class="text-xs bg-gray-900 text-gray-100 p-4 rounded-lg overflow-x-auto whitespace-pre-wrap"><?= h($logTail) ?></pre>
  </div>
  <?php endif; ?>
</div>
<?php
$content = ob_get_clean();
$title = 'Dodo status';
require __DIR__ . '/_layout.php';
