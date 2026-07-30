<?php
/**
 * TEMPORARY — admin bootstrap registration.
 *
 * Delete this file after creating your admin account.
 */
declare(strict_types=1);

// Set to false (or delete this file) when finished.
const TEMP_ADMIN_REGISTER_ENABLED = true;

// Change this code before deploying this file to production.
// You must enter it once to unlock the form.
const TEMP_ADMIN_REGISTER_CODE = '221495';
const TEMP_ADMIN_REGISTER_SESSION_KEY = 'temp_admin_register_unlocked';

require_once __DIR__ . '/../includes/bootstrap.php';

if (!TEMP_ADMIN_REGISTER_ENABLED) {
    http_response_code(410);
    header('Content-Type: text/plain; charset=UTF-8');
    echo "Temporary registration is disabled.\n";
    exit;
}

$adminCount = (int)$pdo->query("SELECT COUNT(*) AS c FROM admins")->fetch()['c'];
if ($adminCount > 0) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=UTF-8');
    echo "An admin already exists. This page is only for first-time setup.\n";
    exit;
}

$gateError = '';
$error = '';
$success = '';

$gateUnlocked = !empty($_SESSION[TEMP_ADMIN_REGISTER_SESSION_KEY]);

if (!$gateUnlocked && $_SERVER['REQUEST_METHOD'] === 'POST' && (($_POST['action'] ?? '') === 'unlock')) {
    $code = trim((string)($_POST['code'] ?? ''));
    if ($code === '' || !hash_equals(TEMP_ADMIN_REGISTER_CODE, $code)) {
        $gateError = 'Access code is incorrect.';
    } else {
        session_regenerate_id(true);
        $_SESSION[TEMP_ADMIN_REGISTER_SESSION_KEY] = 1;
        $gateUnlocked = true;
    }
}

if ($gateUnlocked && $_SERVER['REQUEST_METHOD'] === 'POST' && (($_POST['action'] ?? '') === 'create')) {
    $email = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $password2 = (string)($_POST['password_confirm'] ?? '');

    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters.';
    } elseif ($password !== $password2) {
        $error = 'Passwords do not match.';
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO admins (email, password_hash) VALUES (?, ?)");
        $stmt->execute([$email, $hash]);
        $success = 'Admin created. You can now log in. Delete `admin/register-temp.php` from the server.';
    }
}
?>
<!doctype html>
<html lang="en"><head>
  <meta charset="utf-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Bootstrap Admin Registration</title>
  <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
  <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;600;700&amp;display=swap" rel="stylesheet"/>
</head>
<body class="bg-[#f7fafd] text-[#181c1e] font-[Manrope] min-h-screen flex items-center justify-center px-6">
  <div class="w-full max-w-md bg-white border border-gray-200 rounded-xl shadow-sm p-8">
    <div class="text-2xl font-bold text-[#493ee5] mb-2">Bootstrap admin</div>
    <div class="text-sm text-gray-600 mb-6">Temporary page. Delete after use.</div>

    <?php if (!$gateUnlocked): ?>
      <?php if ($gateError !== ''): ?>
        <div class="p-3 rounded bg-red-50 border border-red-200 text-red-700 mb-4"><?= h($gateError) ?></div>
      <?php endif; ?>
      <form method="post" class="space-y-4">
        <input type="hidden" name="action" value="unlock"/>
        <div>
          <label class="block text-xs font-bold tracking-widest text-gray-600 mb-1">ACCESS CODE</label>
          <input name="code" type="password" required class="w-full h-11 rounded border-gray-300 focus:ring-2 focus:ring-[#493ee5]/20 focus:border-[#493ee5]" />
        </div>
        <button class="w-full h-11 rounded bg-[#493ee5] text-white font-semibold hover:brightness-110 transition-all">Unlock</button>
      </form>
    <?php else: ?>
      <?php if ($success !== ''): ?>
        <div class="p-3 rounded bg-green-50 border border-green-200 text-green-700 mb-4"><?= h($success) ?></div>
        <a class="block w-full text-center h-11 leading-[44px] rounded bg-[#493ee5] text-white font-semibold hover:brightness-110 transition-all" href="/admin/login.php">Go to login</a>
      <?php else: ?>
        <?php if ($error !== ''): ?>
          <div class="p-3 rounded bg-red-50 border border-red-200 text-red-700 mb-4"><?= h($error) ?></div>
        <?php endif; ?>
        <form method="post" class="space-y-4" autocomplete="off">
          <input type="hidden" name="action" value="create"/>
          <div>
            <label class="block text-xs font-bold tracking-widest text-gray-600 mb-1">EMAIL</label>
            <input name="email" type="email" required class="w-full h-11 rounded border-gray-300 focus:ring-2 focus:ring-[#493ee5]/20 focus:border-[#493ee5]" />
          </div>
          <div>
            <label class="block text-xs font-bold tracking-widest text-gray-600 mb-1">PASSWORD</label>
            <input name="password" type="password" required minlength="8" class="w-full h-11 rounded border-gray-300 focus:ring-2 focus:ring-[#493ee5]/20 focus:border-[#493ee5]" />
          </div>
          <div>
            <label class="block text-xs font-bold tracking-widest text-gray-600 mb-1">CONFIRM PASSWORD</label>
            <input name="password_confirm" type="password" required minlength="8" class="w-full h-11 rounded border-gray-300 focus:ring-2 focus:ring-[#493ee5]/20 focus:border-[#493ee5]" />
          </div>
          <button class="w-full h-11 rounded bg-[#493ee5] text-white font-semibold hover:brightness-110 transition-all">Create admin</button>
        </form>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</body></html>

