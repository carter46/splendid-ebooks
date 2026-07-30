<?php
declare(strict_types=1);
/** @var string $title */
/** @var string $content */
/** @var array $config */
$siteName = (string)($config['site']['name'] ?? 'Site');
?>
<!doctype html>
<html lang="en"><head>
  <meta charset="utf-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title><?= h($title) ?> | Admin</title>
  <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
  <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;600;700&amp;display=swap" rel="stylesheet"/>
</head>
<body class="bg-[#f7fafd] text-[#181c1e] font-[Manrope] min-h-screen">
  <header class="w-full border-b border-gray-200 bg-white">
    <div class="max-w-6xl mx-auto px-6 h-16 flex items-center justify-between">
      <div class="font-bold text-[#493ee5]"><?= h($siteName) ?> Admin</div>
      <div class="flex items-center gap-3 text-sm">
        <a class="text-gray-600 hover:text-[#493ee5]" href="/index.php">View site</a>
        <a class="text-gray-600 hover:text-[#493ee5]" href="/admin/profile.php"><?= h((string)($_SESSION['admin_email'] ?? 'Profile')) ?></a>
        <a class="px-3 py-1.5 rounded bg-gray-100 hover:bg-gray-200 text-gray-700" href="/admin/logout.php">Logout</a>
      </div>
    </div>
  </header>

  <div class="max-w-6xl mx-auto px-6 py-8 grid grid-cols-1 md:grid-cols-12 gap-6">
    <aside class="md:col-span-3">
      <nav class="bg-white border border-gray-200 rounded-xl p-4 space-y-2">
        <a class="block px-3 py-2 rounded hover:bg-gray-50" href="/admin/index.php">Dashboard</a>
        <a class="block px-3 py-2 rounded hover:bg-gray-50" href="/admin/ebooks.php">eBooks</a>
        <a class="block px-3 py-2 rounded hover:bg-gray-50" href="/admin/subscriptions.php">Subscriptions</a>
        <a class="block px-3 py-2 rounded hover:bg-gray-50" href="/admin/orders.php">Orders</a>
        <a class="block px-3 py-2 rounded hover:bg-gray-50" href="/admin/payments.php">Payments</a>
        <a class="block px-3 py-2 rounded hover:bg-gray-50" href="/admin/dodo_status.php">Dodo status</a>
        <a class="block px-3 py-2 rounded hover:bg-gray-50" href="/admin/settings.php">Site settings</a>
        <a class="block px-3 py-2 rounded hover:bg-gray-50" href="/admin/email_test.php">Email test</a>
      </nav>
    </aside>

    <main class="md:col-span-9">
      <?= $content ?>
    </main>
  </div>
</body></html>

