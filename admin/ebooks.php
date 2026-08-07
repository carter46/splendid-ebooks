<?php
declare(strict_types=1);

require_once __DIR__ . '/_auth.php';
admin_require_login();

/** @var PDO $pdo */
/** @var array $config */

function slugify(string $s): string
{
    $s = strtolower(trim($s));
    $s = preg_replace('/[^a-z0-9]+/i', '-', $s) ?? '';
    $s = trim($s, '-');
    return $s !== '' ? $s : bin2hex(random_bytes(4));
}

function admin_unlink_storage_file(?string $relPath): void
{
    $rel = trim((string)$relPath);
    if ($rel === '') {
        return;
    }
    $full = BASE_PATH . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, ltrim($rel, '/'));
    if (is_file($full)) {
        @unlink($full);
    }
}

/** Remove ebook, its order line items, empty orders, and recalculate mixed-order totals. */
function admin_delete_ebook_with_history(PDO $pdo, int $ebookId): array
{
    $check = $pdo->prepare('SELECT id, file_path, cover_path FROM ebooks WHERE id = ? LIMIT 1');
    $check->execute([$ebookId]);
    $row = $check->fetch();
    if (!$row) {
        return ['ok' => false, 'message' => 'eBook not found.'];
    }

    $orderIdsStmt = $pdo->prepare('SELECT DISTINCT order_id FROM order_items WHERE ebook_id = ?');
    $orderIdsStmt->execute([$ebookId]);
    $orderIds = array_map('intval', $orderIdsStmt->fetchAll(PDO::FETCH_COLUMN));

    $lineCountStmt = $pdo->prepare('SELECT COUNT(*) FROM order_items WHERE ebook_id = ?');
    $lineCountStmt->execute([$ebookId]);
    $linesRemoved = (int)$lineCountStmt->fetchColumn();

    $pdo->beginTransaction();
    try {
        $pdo->prepare('DELETE FROM order_items WHERE ebook_id = ?')->execute([$ebookId]);

        $ordersRemoved = 0;
        $ordersUpdated = 0;

        foreach ($orderIds as $orderId) {
            $remainingStmt = $pdo->prepare('SELECT COUNT(*) FROM order_items WHERE order_id = ?');
            $remainingStmt->execute([$orderId]);
            if ((int)$remainingStmt->fetchColumn() === 0) {
                $pdo->prepare('DELETE FROM orders WHERE id = ?')->execute([$orderId]);
                $ordersRemoved++;
                continue;
            }

            $sumStmt = $pdo->prepare('SELECT COALESCE(SUM(price_cents_snapshot * qty), 0) FROM order_items WHERE order_id = ?');
            $sumStmt->execute([$orderId]);
            $newTotal = (int)$sumStmt->fetchColumn();
            $pdo->prepare('UPDATE orders SET subtotal_cents = ?, total_cents = ? WHERE id = ?')
                ->execute([$newTotal, $newTotal, $orderId]);
            $ordersUpdated++;
        }

        $pdo->prepare('DELETE FROM ebooks WHERE id = ?')->execute([$ebookId]);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['ok' => false, 'message' => 'Could not delete e-book: ' . $e->getMessage()];
    }

    admin_unlink_storage_file((string)($row['file_path'] ?? ''));
    admin_unlink_storage_file((string)($row['cover_path'] ?? ''));

    $parts = ['eBook deleted permanently.'];
    if ($linesRemoved > 0) {
        $parts[] = $ordersRemoved . ' order(s) removed';
        if ($ordersUpdated > 0) {
            $parts[] = $ordersUpdated . ' other order(s) updated (this title removed from them)';
        }
    }

    return ['ok' => true, 'message' => implode('. ', $parts) . '.'];
}

$action = (string)($_GET['action'] ?? '');
$id = (int)($_GET['id'] ?? 0);
$msg = '';
$error = '';

// Delete ebook and all local order history for that title
if ($action === 'delete' && $id > 0) {
    $result = admin_delete_ebook_with_history($pdo, $id);
    $param = $result['ok'] ? 'msg' : 'error';
    header('Location: /admin/ebooks.php?' . $param . '=' . urlencode((string)$result['message']));
    exit;
}

// Dodo sync actions (explicit only — never on Save)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postAction = (string)($_POST['form_action'] ?? 'save');
    $syncEbookId = (int)($_POST['id'] ?? 0);

    if ($postAction === 'sync_dodo' && $syncEbookId > 0) {
        $result = dodo_sync_ebook($pdo, $config, $syncEbookId, false);
        if ($result['success']) {
            $msg = (string)$result['message'];
        } else {
            $error = (string)$result['message'];
        }
        header('Location: /admin/ebooks.php?action=edit&id=' . $syncEbookId . ($msg !== '' ? '&msg=' . urlencode($msg) : '') . ($error !== '' ? '&error=' . urlencode($error) : ''));
        exit;
    }

    if ($postAction === 'resync_file' && $syncEbookId > 0) {
        $result = dodo_sync_ebook($pdo, $config, $syncEbookId, true);
        if ($result['success']) {
            $msg = (string)$result['message'];
        } else {
            $error = (string)$result['message'];
        }
        header('Location: /admin/ebooks.php?action=edit&id=' . $syncEbookId . ($msg !== '' ? '&msg=' . urlencode($msg) : '') . ($error !== '' ? '&error=' . urlencode($error) : ''));
        exit;
    }
}

if (isset($_GET['msg'])) {
    $msg = (string)$_GET['msg'];
}
if (isset($_GET['error'])) {
    $error = (string)$_GET['error'];
}

// Create / Update (local only)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (string)($_POST['form_action'] ?? 'save') === 'save') {
    $ebookId = (int)($_POST['id'] ?? 0);
    $title = trim((string)($_POST['title'] ?? ''));
    $dodoProductId = trim((string)($_POST['dodo_product_id'] ?? ''));
    $dodoEntitlementId = trim((string)($_POST['dodo_entitlement_id'] ?? ''));
    $description = trim((string)($_POST['description'] ?? ''));
    $price = trim((string)($_POST['price'] ?? '0'));
    $currency = strtoupper(trim((string)($_POST['currency'] ?? 'USD')));
    $coverUrl = trim((string)($_POST['cover_url'] ?? ''));
    $active = isset($_POST['active']) ? 1 : 0;
    $purchaseType = strtolower(trim((string)($_POST['purchase_type'] ?? 'one_time')));
    if (!in_array($purchaseType, ['one_time', 'subscription', 'both'], true)) {
        $purchaseType = 'one_time';
    }
    $intervalDays = (int)($_POST['subscription_interval_days'] ?? 0);
    $subPrice = trim((string)($_POST['subscription_price'] ?? ''));
    $subPriceKobo = $subPrice !== '' ? (int)round(((float)$subPrice) * 100) : null;
    $mandateDays = max(1, (int)($_POST['mandate_duration_days'] ?? 365));
    if (in_array($purchaseType, ['subscription', 'both'], true) && $intervalDays < 1) {
        $error = 'Subscription / BOTH products require renewal interval (days) ≥ 1.';
    }

    if ($title === '' && $error === '') {
        $error = 'Title is required.';
    } elseif ($error === '') {
        $priceCents = (int)round(((float)$price) * 100);
        $slug = slugify($title);

        // cover image upload (separate from ebook file)
        $coverPath = null;
        if (!empty($_FILES['cover_image']['name'] ?? '') && is_uploaded_file($_FILES['cover_image']['tmp_name'] ?? '')) {
            $coversDir = (string)($config['uploads']['covers_dir'] ?? (__DIR__ . '/../storage/covers'));
            @mkdir($coversDir, 0775, true);
            $orig = (string)$_FILES['cover_image']['name'];
            $ext = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
            $safeName = preg_replace('/[^a-zA-Z0-9._-]+/', '_', pathinfo($orig, PATHINFO_FILENAME)) ?? 'cover';
            $dest = $coversDir . DIRECTORY_SEPARATOR . $safeName . '_' . bin2hex(random_bytes(4)) . ($ext ? '.' . $ext : '');
            if (move_uploaded_file((string)$_FILES['cover_image']['tmp_name'], $dest)) {
                $coverPath = 'storage/covers/' . basename($dest);
            }
        }

        // file upload
        $filePath = null;
        if (!empty($_FILES['ebook_file']['name'] ?? '') && is_uploaded_file($_FILES['ebook_file']['tmp_name'] ?? '')) {
            $ebooksDir = (string)($config['uploads']['ebooks_dir'] ?? (__DIR__ . '/../storage/ebooks'));
            @mkdir($ebooksDir, 0775, true);
            $orig = (string)$_FILES['ebook_file']['name'];
            $ext = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
            $safeName = preg_replace('/[^a-zA-Z0-9._-]+/', '_', pathinfo($orig, PATHINFO_FILENAME)) ?? 'ebook';
            $dest = $ebooksDir . DIRECTORY_SEPARATOR . $safeName . '_' . bin2hex(random_bytes(4)) . ($ext ? '.' . $ext : '');
            if (move_uploaded_file((string)$_FILES['ebook_file']['tmp_name'], $dest)) {
                $filePath = 'storage/ebooks/' . basename($dest);
            }
        }

        if ($ebookId > 0) {
            // keep existing slug/file_path if already set
            $cur = $pdo->prepare("SELECT slug, file_path, cover_path FROM ebooks WHERE id = ? LIMIT 1");
            $cur->execute([$ebookId]);
            $row = $cur->fetch();
            if ($row) {
                $slug = (string)($row['slug'] ?? $slug);
                $existingPath = (string)($row['file_path'] ?? '');
                if ($filePath === null && $existingPath !== '') $filePath = $existingPath;
                $existingCover = (string)($row['cover_path'] ?? '');
                if ($coverPath === null && $existingCover !== '') $coverPath = $existingCover;
            }

            try {
                $stmt = $pdo->prepare("UPDATE ebooks SET title = ?, description = ?, price_cents = ?, currency = ?, cover_url = ?, cover_path = ?, file_path = ?, active = ?, purchase_type = ?, subscription_interval_days = ?, subscription_price_kobo = ?, mandate_duration_days = ?, dodo_product_id = ?, dodo_entitlement_id = ? WHERE id = ?");
                $stmt->execute([
                    $title, $description, $priceCents, $currency, $coverUrl, $coverPath, $filePath, $active,
                    $purchaseType,
                    $intervalDays > 0 ? $intervalDays : null,
                    $subPriceKobo,
                    $mandateDays,
                    $dodoProductId !== '' ? $dodoProductId : null,
                    $dodoEntitlementId !== '' ? $dodoEntitlementId : null,
                    $ebookId,
                ]);
            } catch (Throwable $e) {
                // Pre-migration DB without Remita columns
                $stmt = $pdo->prepare("UPDATE ebooks SET title = ?, description = ?, price_cents = ?, currency = ?, cover_url = ?, cover_path = ?, file_path = ?, active = ?, dodo_product_id = ?, dodo_entitlement_id = ? WHERE id = ?");
                $stmt->execute([
                    $title, $description, $priceCents, $currency, $coverUrl, $coverPath, $filePath, $active,
                    $dodoProductId !== '' ? $dodoProductId : null,
                    $dodoEntitlementId !== '' ? $dodoEntitlementId : null,
                    $ebookId,
                ]);
                $error = 'Saved base fields only. Run remita_subscriptions.sql so purchase_type / interval columns exist.';
            }
            if ($dodoProductId !== '' && $dodoEntitlementId !== '') {
                dodo_save_manual_ids($pdo, $ebookId, $dodoProductId, $dodoEntitlementId);
            }
            if ($msg === '' && $error === '') {
                $msg = 'eBook updated (saved locally). Use Sync to Dodo when ready.';
            } elseif ($msg === '' && str_starts_with($error, 'Saved base')) {
                $msg = $error;
                $error = '';
            }
        } else {
            // Ensure slug uniqueness
            $slugTry = $slug;
            for ($i = 0; $i < 10; $i++) {
                $check = $pdo->prepare("SELECT id FROM ebooks WHERE slug = ? LIMIT 1");
                $check->execute([$slugTry]);
                if (!$check->fetch()) break;
                $slugTry = $slug . '-' . ($i + 2);
            }
            $slug = $slugTry;

            try {
                $stmt = $pdo->prepare("INSERT INTO ebooks (title, slug, description, price_cents, currency, cover_url, cover_path, file_path, active, purchase_type, subscription_interval_days, subscription_price_kobo, mandate_duration_days, dodo_product_id, dodo_entitlement_id, dodo_sync_status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'not_synced')");
                $stmt->execute([
                    $title, $slug, $description, $priceCents, $currency, $coverUrl, $coverPath, $filePath, $active,
                    $purchaseType,
                    $intervalDays > 0 ? $intervalDays : null,
                    $subPriceKobo,
                    $mandateDays,
                    $dodoProductId !== '' ? $dodoProductId : null,
                    $dodoEntitlementId !== '' ? $dodoEntitlementId : null,
                ]);
            } catch (Throwable $e) {
                $stmt = $pdo->prepare("INSERT INTO ebooks (title, slug, description, price_cents, currency, cover_url, cover_path, file_path, active, dodo_product_id, dodo_entitlement_id, dodo_sync_status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'not_synced')");
                $stmt->execute([
                    $title, $slug, $description, $priceCents, $currency, $coverUrl, $coverPath, $filePath, $active,
                    $dodoProductId !== '' ? $dodoProductId : null,
                    $dodoEntitlementId !== '' ? $dodoEntitlementId : null,
                ]);
                $msg = 'eBook created (base fields). Run remita_subscriptions.sql for Remita columns.';
            }
            $newId = (int)$pdo->lastInsertId();
            if ($dodoProductId !== '' && $dodoEntitlementId !== '') {
                dodo_save_manual_ids($pdo, $newId, $dodoProductId, $dodoEntitlementId);
            }
            if ($msg === '') {
                $msg = 'eBook created (saved locally). Use Sync to Dodo when ready.';
            }
        }
    }
}

// Edit load
$edit = null;
if ($action === 'edit' && $id > 0) {
    $stmt = $pdo->prepare("SELECT * FROM ebooks WHERE id = ? LIMIT 1");
    $stmt->execute([$id]);
    $edit = $stmt->fetch();
}

$ebooks = [];
$listError = '';
try {
    $ebooks = $pdo->query("
        SELECT
          e.id, e.title, e.slug, e.price_cents, e.currency, e.active,
          e.purchase_type, e.dodo_product_id, e.dodo_entitlement_id,
          e.dodo_sync_status, e.dodo_sync_error, e.dodo_synced_at, e.created_at,
          COALESCE(oc.linked_order_count, 0) AS linked_order_count
        FROM ebooks e
        LEFT JOIN (
          SELECT ebook_id, COUNT(DISTINCT order_id) AS linked_order_count
          FROM order_items
          GROUP BY ebook_id
        ) oc ON oc.ebook_id = e.id
        ORDER BY e.created_at DESC
    ")->fetchAll();
} catch (Throwable $e) {
    // Fallback if Remita columns (purchase_type, etc.) are not migrated yet
    try {
        $ebooks = $pdo->query("
            SELECT
              e.id, e.title, e.slug, e.price_cents, e.currency, e.active,
              e.dodo_product_id, e.dodo_entitlement_id,
              e.dodo_sync_status, e.dodo_sync_error, e.dodo_synced_at, e.created_at,
              COALESCE(oc.linked_order_count, 0) AS linked_order_count
            FROM ebooks e
            LEFT JOIN (
              SELECT ebook_id, COUNT(DISTINCT order_id) AS linked_order_count
              FROM order_items
              GROUP BY ebook_id
            ) oc ON oc.ebook_id = e.id
            ORDER BY e.created_at DESC
        ")->fetchAll();
        foreach ($ebooks as &$row) {
            $row['purchase_type'] = $row['purchase_type'] ?? 'one_time';
        }
        unset($row);
        $listError = 'Remita DB columns are missing. Run database/migrations/remita_subscriptions.sql in phpMyAdmin, then reload.';
    } catch (Throwable $e2) {
        try {
            $ebooks = $pdo->query('SELECT * FROM ebooks ORDER BY created_at DESC')->fetchAll();
            foreach ($ebooks as &$row) {
                $row['purchase_type'] = $row['purchase_type'] ?? 'one_time';
                $row['linked_order_count'] = $row['linked_order_count'] ?? 0;
            }
            unset($row);
            $listError = 'eBooks list loaded in safe mode. DB error: ' . $e2->getMessage();
        } catch (Throwable $e3) {
            $listError = 'Could not load eBooks: ' . $e3->getMessage();
        }
    }
}

ob_start();
?>
<div class="bg-white border border-gray-200 rounded-xl p-6 mb-6">
  <div class="text-xl font-bold mb-1">eBooks</div>
  <div class="text-sm text-gray-600">Save ebooks locally first, then use <strong>Sync to Dodo</strong> for payments and delivery. Dodo env: <strong><?= h((string)($config['dodo']['env'] ?? 'test')) ?></strong>. If you changed API key or test/live, Sync again — stale product IDs cause “product does not exist” at checkout.</div>
</div>

<?php if ($listError !== ''): ?>
  <div class="p-3 rounded bg-amber-50 border border-amber-200 text-amber-800 mb-4"><?= h($listError) ?></div>
<?php endif; ?>
<?php if ($msg !== ''): ?>
  <div class="p-3 rounded bg-green-50 border border-green-200 text-green-700 mb-4"><?= h($msg) ?></div>
<?php endif; ?>
<?php if ($error !== ''): ?>
  <div class="p-3 rounded bg-red-50 border border-red-200 text-red-700 mb-4"><?= h($error) ?></div>
<?php endif; ?>

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
  <div class="lg:col-span-5">
    <div class="bg-white border border-gray-200 rounded-xl p-6">
      <div class="font-bold mb-4"><?= $edit ? 'Edit eBook' : 'Add eBook' ?></div>
      <form method="post" enctype="multipart/form-data" class="space-y-4">
        <input type="hidden" name="form_action" value="save"/>
        <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>"/>
        <div>
          <label class="block text-xs font-bold tracking-widest text-gray-600 mb-1">TITLE</label>
          <input name="title" required value="<?= h((string)($edit['title'] ?? '')) ?>" class="w-full h-11 rounded border-gray-300 focus:ring-2 focus:ring-[#493ee5]/20 focus:border-[#493ee5]" />
        </div>
        <div>
          <label class="block text-xs font-bold tracking-widest text-gray-600 mb-1">DESCRIPTION</label>
          <textarea name="description" rows="4" class="w-full rounded border-gray-300 focus:ring-2 focus:ring-[#493ee5]/20 focus:border-[#493ee5]"><?= h((string)($edit['description'] ?? '')) ?></textarea>
        </div>
        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="block text-xs font-bold tracking-widest text-gray-600 mb-1">PRICE</label>
            <input name="price" value="<?= h(number_format(((int)($edit['price_cents'] ?? 0))/100, 2, '.', '')) ?>" class="w-full h-11 rounded border-gray-300 focus:ring-2 focus:ring-[#493ee5]/20 focus:border-[#493ee5]" />
          </div>
          <div>
            <label class="block text-xs font-bold tracking-widest text-gray-600 mb-1">CURRENCY</label>
            <input name="currency" value="<?= h((string)($edit['currency'] ?? 'USD')) ?>" class="w-full h-11 rounded border-gray-300 focus:ring-2 focus:ring-[#493ee5]/20 focus:border-[#493ee5]" />
          </div>
        </div>
        <div>
          <label class="block text-xs font-bold tracking-widest text-gray-600 mb-1">COVER URL (optional)</label>
          <input name="cover_url" value="<?= h((string)($edit['cover_url'] ?? '')) ?>" class="w-full h-11 rounded border-gray-300 focus:ring-2 focus:ring-[#493ee5]/20 focus:border-[#493ee5]" />
        </div>
        <div>
          <label class="block text-xs font-bold tracking-widest text-gray-600 mb-1">UPLOAD COVER IMAGE</label>
          <input id="coverImageInput" name="cover_image" type="file" accept="image/*" class="w-full" />
          <div class="text-xs text-gray-500 mt-1">This is the product cover shown on the site (separate from the ebook file).</div>
          <?php
            $existingCover = '';
            if (!empty($edit['cover_path'])) {
              $existingCover = '/cover.php?ebook=' . (int)$edit['id'];
            } elseif (!empty($edit['cover_url'])) {
              $existingCover = (string)$edit['cover_url'];
            }
          ?>
          <div class="mt-3">
            <img id="coverPreview" src="<?= h($existingCover) ?>" alt="" class="w-24 h-24 rounded-lg object-cover border border-gray-200 <?= $existingCover ? '' : 'hidden' ?>"/>
          </div>
        </div>
        <div>
          <label class="block text-xs font-bold tracking-widest text-gray-600 mb-1">UPLOAD EBOOK FILE</label>
          <input name="ebook_file" type="file" class="w-full" />
          <div class="text-xs text-gray-500 mt-1">Supports ZIP and other types.</div>
        </div>
        <div class="flex items-center gap-2">
          <input id="active" name="active" type="checkbox" <?= ((int)($edit['active'] ?? 1) === 1) ? 'checked' : '' ?> />
          <label for="active" class="text-sm text-gray-700">Active</label>
        </div>

        <div class="border-t border-gray-200 pt-4 mt-2 space-y-3">
          <div class="text-xs font-bold tracking-widest text-gray-600">PURCHASE TYPE</div>
          <?php $pt = (string)($edit['purchase_type'] ?? 'one_time'); ?>
          <select name="purchase_type" class="w-full h-11 rounded border-gray-300 text-sm">
            <option value="one_time" <?= $pt === 'one_time' ? 'selected' : '' ?>>ONE_TIME (Dodo only)</option>
            <option value="subscription" <?= $pt === 'subscription' ? 'selected' : '' ?>>SUBSCRIPTION (Remita DD only)</option>
            <option value="both" <?= $pt === 'both' ? 'selected' : '' ?>>BOTH (customer chooses)</option>
          </select>
          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block text-xs font-bold tracking-widest text-gray-600 mb-1">RENEWAL DAYS</label>
              <input name="subscription_interval_days" type="number" min="0" value="<?= h((string)($edit['subscription_interval_days'] ?? '')) ?>" class="w-full h-11 rounded border-gray-300 text-sm" placeholder="e.g. 30"/>
            </div>
            <div>
              <label class="block text-xs font-bold tracking-widest text-gray-600 mb-1">MANDATE DURATION DAYS</label>
              <input name="mandate_duration_days" type="number" min="1" value="<?= h((string)($edit['mandate_duration_days'] ?? '365')) ?>" class="w-full h-11 rounded border-gray-300 text-sm"/>
            </div>
          </div>
          <div>
            <label class="block text-xs font-bold tracking-widest text-gray-600 mb-1">SUBSCRIPTION PRICE (NGN, optional)</label>
            <input name="subscription_price" value="<?= h($edit && isset($edit['subscription_price_kobo']) && $edit['subscription_price_kobo'] !== null ? number_format(((int)$edit['subscription_price_kobo'])/100, 2, '.', '') : '') ?>" class="w-full h-11 rounded border-gray-300 text-sm" placeholder="Blank = use catalog price"/>
          </div>
        </div>

        <div class="border-t border-gray-200 pt-4 mt-2">
          <div class="text-xs font-bold tracking-widest text-gray-600 mb-2">DODO PAYMENTS</div>
          <?php
            $syncStatus = (string)($edit['dodo_sync_status'] ?? 'not_synced');
            $syncErr = (string)($edit['dodo_sync_error'] ?? '');
            $statusColors = [
              'synced' => 'bg-green-100 text-green-800',
              'manual' => 'bg-blue-100 text-blue-800',
              'error' => 'bg-red-100 text-red-800',
              'not_synced' => 'bg-gray-100 text-gray-700',
            ];
            $badgeClass = $statusColors[$syncStatus] ?? $statusColors['not_synced'];
          ?>
          <div class="mb-3">
            <span class="inline-block px-2 py-1 rounded text-xs font-semibold <?= $badgeClass ?>"><?= h($syncStatus) ?></span>
            <?php if ($syncErr !== ''): ?>
              <p class="text-xs text-red-600 mt-2"><?= h($syncErr) ?></p>
            <?php endif; ?>
            <?php if (!empty($edit['dodo_synced_at'])): ?>
              <p class="text-xs text-gray-500 mt-1">Last synced: <?= h((string)$edit['dodo_synced_at']) ?></p>
            <?php endif; ?>
          </div>
          <div class="space-y-3">
            <div>
              <label class="block text-xs font-bold tracking-widest text-gray-600 mb-1">DODO PRODUCT ID</label>
              <input name="dodo_product_id" value="<?= h((string)($edit['dodo_product_id'] ?? '')) ?>" class="w-full h-11 rounded border-gray-300 text-sm" placeholder="Optional — auto-filled on sync"/>
            </div>
            <div>
              <label class="block text-xs font-bold tracking-widest text-gray-600 mb-1">DODO ENTITLEMENT ID</label>
              <input name="dodo_entitlement_id" value="<?= h((string)($edit['dodo_entitlement_id'] ?? '')) ?>" class="w-full h-11 rounded border-gray-300 text-sm" placeholder="Optional — auto-filled on sync"/>
            </div>
          </div>
        </div>

        <button class="h-11 px-5 rounded bg-[#493ee5] text-white font-semibold hover:brightness-110 transition-all" type="submit">Save locally</button>
        <?php if ($edit): ?>
          <a class="ml-3 text-sm text-gray-600 hover:text-[#493ee5]" href="/admin/ebooks.php">Cancel</a>
        <?php endif; ?>
      </form>

      <?php if ($edit): ?>
      <form method="post" class="mt-4 flex flex-wrap gap-2">
        <input type="hidden" name="id" value="<?= (int)$edit['id'] ?>"/>
        <button type="submit" name="form_action" value="sync_dodo" class="h-10 px-4 rounded border border-[#493ee5] text-[#493ee5] font-semibold text-sm hover:bg-[#493ee5]/5">Sync to Dodo</button>
        <button type="submit" name="form_action" value="resync_file" class="h-10 px-4 rounded border border-gray-300 text-gray-700 font-semibold text-sm hover:bg-gray-50">Re-sync file only</button>
      </form>
      <?php endif; ?>
    </div>
  </div>

  <div class="lg:col-span-7">
    <div class="bg-white border border-gray-200 rounded-xl overflow-hidden">
      <div class="p-4 border-b border-gray-200 font-bold">All eBooks</div>
      <div class="overflow-auto">
        <table class="min-w-full text-sm">
          <thead class="bg-gray-50 text-gray-600">
            <tr>
              <th class="text-left p-3">Cover</th>
              <th class="text-left p-3">Title</th>
              <th class="text-left p-3">Price</th>
              <th class="text-left p-3">Type</th>
              <th class="text-left p-3">Dodo</th>
              <th class="text-left p-3">Active</th>
              <th class="text-left p-3">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($ebooks as $e): ?>
              <tr class="border-t border-gray-100">
                <td class="p-3">
                  <?php
                    $thumb = '';
                    if (!empty($e['cover_path'])) {
                      $thumb = '/cover.php?ebook=' . (int)$e['id'];
                    } elseif (!empty($e['cover_url'])) {
                      $thumb = (string)$e['cover_url'];
                    }
                  ?>
                  <?php if ($thumb !== ''): ?>
                    <img src="<?= h($thumb) ?>" alt="" class="w-12 h-12 rounded-lg object-cover border border-gray-200"/>
                  <?php else: ?>
                    <div class="w-12 h-12 rounded-lg border border-gray-200 bg-gray-50"></div>
                  <?php endif; ?>
                </td>
                <td class="p-3">
                  <div class="font-semibold"><?= h((string)$e['title']) ?></div>
                  <div class="text-xs text-gray-500"><?= h((string)$e['slug']) ?></div>
                </td>
                <td class="p-3"><?= h(money_format_cents((int)$e['price_cents'], (string)$e['currency'])) ?></td>
                <td class="p-3 text-xs font-semibold uppercase"><?= h((string)($e['purchase_type'] ?? 'one_time')) ?></td>
                <td class="p-3">
                  <div class="text-xs font-semibold"><?= h((string)($e['dodo_sync_status'] ?? 'not_synced')) ?></div>
                  <?php if (!empty($e['dodo_product_id'])): ?>
                    <div class="text-[10px] text-gray-500 truncate max-w-[120px]" title="<?= h((string)$e['dodo_product_id']) ?>"><?= h(substr((string)$e['dodo_product_id'], 0, 14)) ?>…</div>
                  <?php endif; ?>
                </td>
                <td class="p-3"><?= ((int)$e['active'] === 1) ? 'Yes' : 'No' ?></td>
                <td class="p-3 space-x-3">
                  <a class="text-[#493ee5] hover:underline" href="/admin/ebooks.php?action=edit&id=<?= (int)$e['id'] ?>">Edit</a>
                  <a class="text-red-600 hover:underline" href="/admin/ebooks.php?action=delete&id=<?= (int)$e['id'] ?>" onclick="return confirm(<?= json_encode(
                      (int)($e['linked_order_count'] ?? 0) > 0
                          ? 'Permanently delete this e-book and remove ' . (int)$e['linked_order_count'] . ' linked order(s) / checkout attempt(s) from your site? This cannot be undone.'
                          : 'Delete this e-book permanently?'
                  ) ?>)">Delete</a>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<script>
  (function () {
    var input = document.getElementById('coverImageInput');
    var img = document.getElementById('coverPreview');
    if (!input || !img) return;
    input.addEventListener('change', function () {
      var file = input.files && input.files[0];
      if (!file) return;
      var url = URL.createObjectURL(file);
      img.src = url;
      img.classList.remove('hidden');
    });
  })();
</script>
<?php
$content = ob_get_clean();
$title = 'eBooks';
require __DIR__ . '/_layout.php';

