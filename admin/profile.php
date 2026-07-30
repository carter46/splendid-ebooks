<?php
declare(strict_types=1);

require_once __DIR__ . '/_auth.php';
admin_require_login();

$adminId = (int)($_SESSION['admin_id'] ?? 0);
$stmt = $pdo->prepare("SELECT id, email FROM admins WHERE id = ? LIMIT 1");
$stmt->execute([$adminId]);
$admin = $stmt->fetch();
if (!$admin) {
    unset($_SESSION['admin_id'], $_SESSION['admin_email']);
    header('Location: /admin/login.php');
    exit;
}

$msg = '';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $newEmail = trim((string)($_POST['email'] ?? ''));
    $newPass = (string)($_POST['new_password'] ?? '');

    if ($newEmail === '' || !filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email.';
    } else {
        $pdo->beginTransaction();
        $pdo->prepare("UPDATE admins SET email = ? WHERE id = ?")->execute([$newEmail, $adminId]);
        if ($newPass !== '') {
            if (strlen($newPass) < 8) {
                $pdo->rollBack();
                $error = 'New password must be at least 8 characters.';
            } else {
                $hash = password_hash($newPass, PASSWORD_DEFAULT);
                $pdo->prepare("UPDATE admins SET password_hash = ? WHERE id = ?")->execute([$hash, $adminId]);
            }
        }
        if ($error === '') {
            $pdo->commit();
            $_SESSION['admin_email'] = $newEmail;
            $msg = 'Profile updated.';
        }
    }
}

ob_start();
?>
<div class="bg-white border border-gray-200 rounded-xl p-6">
  <div class="text-xl font-bold mb-1">Profile</div>
  <div class="text-sm text-gray-600 mb-6">Update your email and password.</div>

  <?php if ($msg !== ''): ?>
    <div class="p-3 rounded bg-green-50 border border-green-200 text-green-700 mb-4"><?= h($msg) ?></div>
  <?php endif; ?>
  <?php if ($error !== ''): ?>
    <div class="p-3 rounded bg-red-50 border border-red-200 text-red-700 mb-4"><?= h($error) ?></div>
  <?php endif; ?>

  <form method="post" class="space-y-4 max-w-lg">
    <div>
      <label class="block text-xs font-bold tracking-widest text-gray-600 mb-1">EMAIL</label>
      <input name="email" type="email" required value="<?= h((string)$admin['email']) ?>" class="w-full h-11 rounded border-gray-300 focus:ring-2 focus:ring-[#493ee5]/20 focus:border-[#493ee5]" />
    </div>
    <div>
      <label class="block text-xs font-bold tracking-widest text-gray-600 mb-1">NEW PASSWORD (optional)</label>
      <input name="new_password" type="password" class="w-full h-11 rounded border-gray-300 focus:ring-2 focus:ring-[#493ee5]/20 focus:border-[#493ee5]" />
    </div>
    <button class="h-11 px-5 rounded bg-[#493ee5] text-white font-semibold hover:brightness-110 transition-all">Save</button>
  </form>
</div>
<?php
$content = ob_get_clean();
$title = 'Profile';
require __DIR__ . '/_layout.php';

