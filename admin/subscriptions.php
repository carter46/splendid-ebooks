<?php
declare(strict_types=1);

require_once __DIR__ . '/_auth.php';
admin_require_login();

/** @var PDO $pdo */
/** @var array $config */

$msg = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['action'] ?? '');
    $subId = (int)($_POST['subscription_id'] ?? 0);
    if ($subId > 0 && $action === 'cancel') {
        try {
            subscription_cancel($pdo, $config, $subId);
            $msg = 'Subscription cancelled and Remita mandate stop requested.';
        } catch (Throwable $e) {
            $error = $e->getMessage();
        }
    }
    if ($subId > 0 && $action === 'retry_debit') {
        try {
            $sub = subscription_find($pdo, $subId);
            if (!$sub) {
                throw new RuntimeException('Not found');
            }
            if ((int)$sub['retry_count'] >= 3) {
                throw new RuntimeException('Retry cap reached for this period.');
            }
            $result = subscription_send_debit($pdo, $config, $subId, null);
            if ($result === null) {
                $msg = 'Debit skipped (already pending or already sent for this attempt). Wait for webhook or cron poll.';
            } else {
                $msg = 'Debit instruction sent (pending webhook confirmation).';
            }
        } catch (Throwable $e) {
            $error = $e->getMessage();
        }
    }
}

$rows = [];
$tableMissing = false;
try {
    $rows = $pdo->query(
        "SELECT s.*, e.title AS ebook_title FROM subscriptions s
         LEFT JOIN ebooks e ON e.id = s.ebook_id
         ORDER BY s.created_at DESC LIMIT 200"
    )->fetchAll();
} catch (Throwable $e) {
    $tableMissing = true;
    $error = 'Subscriptions table is missing. Run database/migrations/remita_subscriptions.sql in phpMyAdmin, then reload. (' . $e->getMessage() . ')';
}

ob_start();
?>
<div class="bg-white border border-gray-200 rounded-xl p-6 mb-6">
  <div class="text-xl font-bold mb-1">Subscriptions</div>
  <div class="text-sm text-gray-600">Remita Direct Debit subscribers. Debits confirm via webhook (status poll only after wait window).</div>
</div>
<?php if ($msg !== ''): ?>
  <div class="p-3 rounded bg-green-50 border border-green-200 text-green-700 mb-4"><?= h($msg) ?></div>
<?php endif; ?>
<?php if ($error !== ''): ?>
  <div class="p-3 rounded bg-red-50 border border-red-200 text-red-700 mb-4"><?= h($error) ?></div>
<?php endif; ?>

<?php if ($tableMissing): ?>
<div class="bg-white border border-gray-200 rounded-xl p-6 text-sm text-gray-600">
  No subscriptions data yet — finish the Remita SQL migration first.
</div>
<?php else: ?>
<div class="bg-white border border-gray-200 rounded-xl overflow-hidden">
  <div class="overflow-auto">
    <table class="min-w-full text-sm">
      <thead class="bg-gray-50 text-gray-600">
        <tr>
          <th class="text-left p-3">Customer</th>
          <th class="text-left p-3">Product</th>
          <th class="text-left p-3">Status</th>
          <th class="text-left p-3">Interval</th>
          <th class="text-left p-3">Next bill</th>
          <th class="text-left p-3">Period end</th>
          <th class="text-left p-3">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($rows as $s): ?>
          <tr class="border-t border-gray-100">
            <td class="p-3">
              <div class="font-semibold"><?= h((string)$s['customer_name']) ?></div>
              <div class="text-xs text-gray-500"><?= h((string)$s['customer_email']) ?></div>
              <div class="text-[10px] text-gray-400"><?= h((string)$s['account_masked']) ?> · <?= h((string)$s['bank_code']) ?></div>
            </td>
            <td class="p-3"><?= h((string)($s['ebook_title'] ?? $s['title_snapshot'])) ?></td>
            <td class="p-3"><span class="text-xs font-semibold"><?= h((string)$s['status']) ?></span></td>
            <td class="p-3"><?= (int)$s['interval_days'] ?>d</td>
            <td class="p-3 text-xs"><?= h((string)($s['next_billing_at'] ?? '—')) ?></td>
            <td class="p-3 text-xs"><?= h((string)($s['current_period_end'] ?? '—')) ?></td>
            <td class="p-3 space-y-1">
              <a class="text-[#493ee5] hover:underline text-xs block" href="/subscription/<?= h((string)$s['access_token']) ?>" target="_blank">Open</a>
              <?php if (!in_array((string)$s['status'], ['cancelled', 'suspended', 'expired'], true)): ?>
                <form method="post" class="inline" onsubmit="return confirm('Cancel this subscription?')">
                  <input type="hidden" name="subscription_id" value="<?= (int)$s['id'] ?>"/>
                  <button name="action" value="cancel" class="text-red-600 text-xs hover:underline">Cancel</button>
                </form>
                <form method="post" class="inline">
                  <input type="hidden" name="subscription_id" value="<?= (int)$s['id'] ?>"/>
                  <button name="action" value="retry_debit" class="text-gray-700 text-xs hover:underline">Retry debit</button>
                </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (count($rows) === 0): ?>
          <tr><td colspan="7" class="p-6 text-gray-500">No subscriptions yet.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>
<?php
$content = ob_get_clean();
$title = 'Subscriptions';
require __DIR__ . '/_layout.php';
