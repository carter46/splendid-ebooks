<?php
declare(strict_types=1);

require_once __DIR__ . '/_auth.php';
admin_require_login();

$msg = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $to = trim((string)($_POST['to_email'] ?? ''));
    if ($to === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
        $error = 'Enter a valid email address.';
    } else {
        try {
            send_test_email($config, $to);
            $msg = 'Test email sent successfully to ' . $to;
        } catch (Throwable $e) {
            $error = 'Email failed: ' . $e->getMessage();
        }
    }
}

ob_start();
?>
<div class="bg-white border border-gray-200 rounded-xl p-6">
  <div class="text-xl font-bold mb-1">Email test</div>
  <div class="text-sm text-gray-600 mb-6">Send a test message using your SMTP settings in <code>config.php</code>.</div>

  <?php if ($msg !== ''): ?>
    <div class="p-3 rounded bg-green-50 border border-green-200 text-green-700 mb-4"><?= h($msg) ?></div>
  <?php endif; ?>
  <?php if ($error !== ''): ?>
    <div class="p-3 rounded bg-red-50 border border-red-200 text-red-700 mb-4"><?= h($error) ?></div>
  <?php endif; ?>

  <form method="post" class="space-y-4 max-w-lg">
    <div>
      <label class="block text-xs font-bold tracking-widest text-gray-600 mb-1">TO EMAIL</label>
      <input name="to_email" type="email" required class="w-full h-11 rounded border-gray-300 focus:ring-2 focus:ring-[#493ee5]/20 focus:border-[#493ee5]" />
    </div>
    <button class="h-11 px-5 rounded bg-[#493ee5] text-white font-semibold hover:brightness-110 transition-all">Send test email</button>
  </form>
</div>
<?php
$content = ob_get_clean();
$title = 'Email test';
require __DIR__ . '/_layout.php';

