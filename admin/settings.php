<?php
declare(strict_types=1);

require_once __DIR__ . '/_auth.php';
admin_require_login();

/** @var PDO $pdo */
/** @var array $config */

function setting_get(PDO $pdo, string $key, string $default = ''): string
{
    $stmt = $pdo->prepare("SELECT value FROM settings WHERE `key` = ? LIMIT 1");
    $stmt->execute([$key]);
    $row = $stmt->fetch();
    return $row ? (string)($row['value'] ?? $default) : $default;
}

function setting_set(PDO $pdo, string $key, ?string $value): void
{
    $stmt = $pdo->prepare("INSERT INTO settings (`key`, `value`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)");
    $stmt->execute([$key, $value]);
}

$msg = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $siteName = trim((string)($_POST['site_name'] ?? ''));
    if ($siteName === '') $siteName = (string)($config['site']['name'] ?? 'Site');

    // Upload logo/favicon (optional)
    $brandingDir = (string)($config['uploads']['branding_dir'] ?? (__DIR__ . '/../storage/branding'));
    @mkdir($brandingDir, 0775, true);

    $logoPath = setting_get($pdo, 'logo_path', '');
    if (!empty($_FILES['logo']['name'] ?? '') && is_uploaded_file($_FILES['logo']['tmp_name'] ?? '')) {
        $ext = strtolower(pathinfo((string)$_FILES['logo']['name'], PATHINFO_EXTENSION));
        $dest = $brandingDir . DIRECTORY_SEPARATOR . 'logo.' . ($ext ?: 'png');
        if (move_uploaded_file((string)$_FILES['logo']['tmp_name'], $dest)) {
            $logoPath = 'storage/branding/' . basename($dest);
        }
    }

    $faviconPath = setting_get($pdo, 'favicon_path', '');
    if (!empty($_FILES['favicon']['name'] ?? '') && is_uploaded_file($_FILES['favicon']['tmp_name'] ?? '')) {
        $ext = strtolower(pathinfo((string)$_FILES['favicon']['name'], PATHINFO_EXTENSION));
        $dest = $brandingDir . DIRECTORY_SEPARATOR . 'favicon.' . ($ext ?: 'ico');
        if (move_uploaded_file((string)$_FILES['favicon']['tmp_name'], $dest)) {
            $faviconPath = 'storage/branding/' . basename($dest);
        }
    }

    $heroImagePath = setting_get($pdo, 'hero_image_path', '');
    if (!empty($_FILES['hero_image']['name'] ?? '') && is_uploaded_file($_FILES['hero_image']['tmp_name'] ?? '')) {
        $ext = strtolower(pathinfo((string)$_FILES['hero_image']['name'], PATHINFO_EXTENSION));
        $dest = $brandingDir . DIRECTORY_SEPARATOR . 'hero.' . ($ext ?: 'jpg');
        if (move_uploaded_file((string)$_FILES['hero_image']['tmp_name'], $dest)) {
            $heroImagePath = 'storage/branding/' . basename($dest);
        }
    }

    setting_set($pdo, 'site_name', $siteName);
    setting_set($pdo, 'logo_path', $logoPath);
    setting_set($pdo, 'favicon_path', $faviconPath);
    setting_set($pdo, 'hero_image_path', $heroImagePath);
    $msg = 'Settings saved.';
}

$siteNameValue = setting_get($pdo, 'site_name', (string)($config['site']['name'] ?? 'Site'));
$heroImageValue = setting_get($pdo, 'hero_image_path', '');

ob_start();
?>
<div class="bg-white border border-gray-200 rounded-xl p-6">
  <div class="text-xl font-bold mb-1">Site settings</div>
  <div class="text-sm text-gray-600 mb-6">Update site name and branding.</div>

  <?php if ($msg !== ''): ?>
    <div class="p-3 rounded bg-green-50 border border-green-200 text-green-700 mb-4"><?= h($msg) ?></div>
  <?php endif; ?>
  <?php if ($error !== ''): ?>
    <div class="p-3 rounded bg-red-50 border border-red-200 text-red-700 mb-4"><?= h($error) ?></div>
  <?php endif; ?>

  <form method="post" enctype="multipart/form-data" class="space-y-4 max-w-xl">
    <div>
      <label class="block text-xs font-bold tracking-widest text-gray-600 mb-1">SITE NAME</label>
      <input name="site_name" value="<?= h($siteNameValue) ?>" class="w-full h-11 rounded border-gray-300 focus:ring-2 focus:ring-[#493ee5]/20 focus:border-[#493ee5]" />
    </div>
    <div>
      <label class="block text-xs font-bold tracking-widest text-gray-600 mb-1">LOGO (optional)</label>
      <input name="logo" type="file" class="w-full" />
    </div>
    <div>
      <label class="block text-xs font-bold tracking-widest text-gray-600 mb-1">FAVICON (optional)</label>
      <input name="favicon" type="file" class="w-full" />
    </div>
    <div>
      <label class="block text-xs font-bold tracking-widest text-gray-600 mb-1">HERO IMAGE (Homepage)</label>
      <input name="hero_image" type="file" accept="image/*" class="w-full" />
      <div class="text-xs text-gray-500 mt-1">Replaces the image in the “Illuminate Your Mind…” hero section.</div>
      <?php if ($heroImageValue !== ''): ?>
        <div class="mt-3">
          <img src="/hero.php" alt="" class="w-full max-w-[420px] rounded-lg border border-gray-200 object-cover"/>
        </div>
      <?php endif; ?>
    </div>
    <button class="h-11 px-5 rounded bg-[#493ee5] text-white font-semibold hover:brightness-110 transition-all">Save</button>
  </form>
</div>
<?php
$content = ob_get_clean();
$title = 'Site settings';
require __DIR__ . '/_layout.php';

