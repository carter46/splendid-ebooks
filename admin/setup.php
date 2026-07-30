<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

$adminCount = (int)$pdo->query("SELECT COUNT(*) AS c FROM admins")->fetch()['c'];
if ($adminCount > 0) {
    header('Location: /admin/login.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters.';
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO admins (email, password_hash) VALUES (?, ?)");
        $stmt->execute([$email, $hash]);
        header('Location: /admin/login.php');
        exit;
    }
}
?>
<!doctype html>
<html lang="en"><head>
  <meta charset="utf-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Admin Setup</title>
  <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
  <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;600;700&amp;display=swap" rel="stylesheet"/>
</head>
<body class="bg-[#f7fafd] text-[#181c1e] font-[Manrope] min-h-screen flex items-center justify-center px-6">
  <div class="w-full max-w-md bg-white border border-gray-200 rounded-xl shadow-sm p-8">
    <div class="text-2xl font-bold text-[#493ee5] mb-2">Create first admin</div>
    <div class="text-sm text-gray-600 mb-6">This page is only available until an admin account exists.</div>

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
      <button class="w-full h-11 rounded bg-[#493ee5] text-white font-semibold hover:brightness-110 transition-all">Create admin</button>
    </form>
  </div>
</body></html>

