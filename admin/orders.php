<?php
declare(strict_types=1);

require_once __DIR__ . '/_auth.php';
admin_require_login();

/** @var PDO $pdo */
/** @var array $config */

$msg = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $orderId = (int)($_POST['order_id'] ?? 0);
    $action = (string)($_POST['action'] ?? '');

    if ($orderId > 0 && $action === 'mark_paid') {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ? LIMIT 1 FOR UPDATE");
        $stmt->execute([$orderId]);
        $order = $stmt->fetch();
        if (!$order) {
            $pdo->rollBack();
            $error = 'Order not found.';
        } elseif ((string)($order['payment_provider'] ?? '') === 'dodo') {
            $pdo->rollBack();
            $error = 'Dodo orders are marked paid automatically via webhook.';
        } else {
            $pdo->prepare("UPDATE orders SET status = 'paid', paid_at = NOW() WHERE id = ?")->execute([$orderId]);
            $pdo->commit();

            try {
                send_payment_confirmed_email(
                    $config,
                    (string)$order['customer_email'],
                    (string)$order['customer_name'],
                    (string)$order['order_code'],
                    (string)$order['order_token']
                );
            } catch (Throwable $e) {
                // non-blocking
            }

            $msg = 'Order marked as paid.';
        }
    }
}

$orders = $pdo->query("SELECT * FROM orders ORDER BY created_at DESC LIMIT 200")->fetchAll();

ob_start();
?>
<div class="bg-white border border-gray-200 rounded-xl p-6 mb-6">
  <div class="text-xl font-bold mb-1">Orders</div>
  <div class="text-sm text-gray-600">Dodo checkout orders are confirmed automatically when payment succeeds. Legacy orders can still be marked paid manually.</div>
</div>

<?php if ($msg !== ''): ?>
  <div class="p-3 rounded bg-green-50 border border-green-200 text-green-700 mb-4"><?= h($msg) ?></div>
<?php endif; ?>
<?php if ($error !== ''): ?>
  <div class="p-3 rounded bg-red-50 border border-red-200 text-red-700 mb-4"><?= h($error) ?></div>
<?php endif; ?>

<div class="bg-white border border-gray-200 rounded-xl overflow-hidden">
  <div class="overflow-auto">
    <table class="min-w-full text-sm">
      <thead class="bg-gray-50 text-gray-600">
        <tr>
          <th class="text-left p-3">Order</th>
          <th class="text-left p-3">Customer</th>
          <th class="text-left p-3">Total</th>
          <th class="text-left p-3">Status</th>
          <th class="text-left p-3">Provider</th>
          <th class="text-left p-3">Dodo</th>
          <th class="text-left p-3">Created</th>
          <th class="text-left p-3">Action</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($orders as $o): ?>
          <tr class="border-t border-gray-100">
            <td class="p-3">
              <div class="font-semibold"><?= h((string)$o['order_code']) ?></div>
              <div class="text-xs text-gray-500">Token: <?= h(substr((string)$o['order_token'], 0, 10)) ?>…</div>
            </td>
            <td class="p-3">
              <div class="font-semibold"><?= h((string)$o['customer_name']) ?></div>
              <div class="text-xs text-gray-500"><?= h((string)$o['customer_email']) ?></div>
            </td>
            <td class="p-3"><?= h(money_format_cents((int)$o['total_cents'], 'USD')) ?></td>
            <td class="p-3">
              <?php
                $st = (string)$o['status'];
                if ($st === 'paid') {
                    echo '<span class="px-2 py-1 rounded bg-green-50 border border-green-200 text-green-700 text-xs font-bold">PAID</span>';
                } elseif ($st === 'refunded') {
                    echo '<span class="px-2 py-1 rounded bg-red-50 border border-red-200 text-red-700 text-xs font-bold">REFUNDED</span>';
                } else {
                    echo '<span class="px-2 py-1 rounded bg-yellow-50 border border-yellow-200 text-yellow-700 text-xs font-bold">PENDING</span>';
                }
              ?>
            </td>
            <td class="p-3 text-xs"><?= h((string)($o['payment_provider'] ?? 'dodo')) ?></td>
            <td class="p-3 text-xs text-gray-500">
              <?php if (!empty($o['dodo_payment_id'])): ?>
                <div title="<?= h((string)$o['dodo_payment_id']) ?>">pay: <?= h(substr((string)$o['dodo_payment_id'], 0, 12)) ?>…</div>
              <?php endif; ?>
              <?php if (!empty($o['dodo_customer_id'])): ?>
                <div title="<?= h((string)$o['dodo_customer_id']) ?>">cus: <?= h(substr((string)$o['dodo_customer_id'], 0, 12)) ?>…</div>
              <?php endif; ?>
            </td>
            <td class="p-3"><?= h((string)$o['created_at']) ?></td>
            <td class="p-3">
              <a class="text-[#493ee5] hover:underline" href="/order/<?= urlencode((string)$o['order_token']) ?>" target="_blank">View</a>
              <?php if ((string)$o['status'] !== 'paid' && (string)($o['payment_provider'] ?? '') !== 'dodo'): ?>
                <form method="post" class="inline">
                  <input type="hidden" name="order_id" value="<?= (int)$o['id'] ?>"/>
                  <input type="hidden" name="action" value="mark_paid"/>
                  <button class="ml-3 px-3 py-1.5 rounded bg-[#493ee5] text-white text-xs font-semibold hover:brightness-110 transition-all" onclick="return confirm('Mark this order as paid?')">Mark paid</button>
                </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php
$content = ob_get_clean();
$title = 'Orders';
require __DIR__ . '/_layout.php';

