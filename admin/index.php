<?php
declare(strict_types=1);

require_once __DIR__ . '/_auth.php';
admin_require_login();

$counts = [
    'ebooks' => (int)$pdo->query("SELECT COUNT(*) AS c FROM ebooks")->fetch()['c'],
    'pending' => (int)$pdo->query("SELECT COUNT(*) AS c FROM orders WHERE status = 'pending_payment'")->fetch()['c'],
    'paid' => (int)$pdo->query("SELECT COUNT(*) AS c FROM orders WHERE status = 'paid'")->fetch()['c'],
];

ob_start();
?>
<div class="bg-white border border-gray-200 rounded-xl p-6">
  <div class="text-xl font-bold mb-1">Dashboard</div>
  <div class="text-sm text-gray-600 mb-6">Quick overview.</div>

  <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
    <div class="p-4 rounded-lg border border-gray-200 bg-gray-50">
      <div class="text-xs font-bold tracking-widest text-gray-600">EBOOKS</div>
      <div class="text-3xl font-bold mt-1"><?= (int)$counts['ebooks'] ?></div>
    </div>
    <div class="p-4 rounded-lg border border-gray-200 bg-gray-50">
      <div class="text-xs font-bold tracking-widest text-gray-600">PENDING ORDERS</div>
      <div class="text-3xl font-bold mt-1"><?= (int)$counts['pending'] ?></div>
    </div>
    <div class="p-4 rounded-lg border border-gray-200 bg-gray-50">
      <div class="text-xs font-bold tracking-widest text-gray-600">PAID ORDERS</div>
      <div class="text-3xl font-bold mt-1"><?= (int)$counts['paid'] ?></div>
    </div>
  </div>
</div>
<?php
$content = ob_get_clean();
$title = 'Dashboard';
require __DIR__ . '/_layout.php';

