<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

// If no admin exists yet, allow setup.
$adminCount = (int)$pdo->query("SELECT COUNT(*) AS c FROM admins")->fetch()['c'];
if ($adminCount === 0) {
    header('Location: /admin/setup.php');
    exit;
}

if (!empty($_SESSION['admin_id'])) {
    header('Location: /admin/index.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    $stmt = $pdo->prepare("SELECT id, email, password_hash FROM admins WHERE email = ? LIMIT 1");
    $stmt->execute([$email]);
    $admin = $stmt->fetch();
    if ($admin && password_verify($password, (string)$admin['password_hash'])) {
        $_SESSION['admin_id'] = (int)$admin['id'];
        $_SESSION['admin_email'] = (string)$admin['email'];
        header('Location: /admin/index.php');
        exit;
    }
    $error = 'Invalid login.';
}

?>
<!doctype html>
<html lang="en"><head>
  <meta charset="utf-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Admin Login</title>
  <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
  <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;600;700&amp;display=swap" rel="stylesheet"/>
</head>
<body class="bg-[#f7fafd] text-[#181c1e] font-[Manrope] min-h-screen flex items-center justify-center px-6">
  <div class="w-full max-w-md bg-white border border-gray-200 rounded-xl shadow-sm p-8">
    <div class="text-2xl font-bold text-[#493ee5] mb-2">Admin</div>
    <div class="text-sm text-gray-600 mb-6">Sign in to manage ebooks, orders and settings.</div>

    <?php if ($error !== ''): ?>
      <div class="p-3 rounded bg-red-50 border border-red-200 text-red-700 mb-4"><?= h($error) ?></div>
    <?php endif; ?>

    <form method="post" class="space-y-4">
      <div>
        <label class="block text-xs font-bold tracking-widest text-gray-600 mb-1">EMAIL</label>
        <input name="email" type="email" required class="w-full h-11 rounded border-gray-300 focus:ring-2 focus:ring-[#493ee5]/20 focus:border-[#493ee5]" />
      </div>
      <div>
        <label class="block text-xs font-bold tracking-widest text-gray-600 mb-1">PASSWORD</label>
        <input name="password" type="password" required class="w-full h-11 rounded border-gray-300 focus:ring-2 focus:ring-[#493ee5]/20 focus:border-[#493ee5]" />
      </div>
      <button class="w-full h-11 rounded bg-[#493ee5] text-white font-semibold hover:brightness-110 transition-all">Sign in</button>
    </form>
  </div>
</body></html>

