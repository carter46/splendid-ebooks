<?php
declare(strict_types=1);

/**
 * Cart stored in session:
 * $_SESSION['cart'] = [
 *   ebookId => ['qty' => int]
 * ]
 */

function cart_get(): array
{
    $cart = $_SESSION['cart'] ?? [];
    return is_array($cart) ? $cart : [];
}

function cart_set(array $cart): void
{
    $_SESSION['cart'] = $cart;
}

function cart_add(int $ebookId, int $qty = 1): void
{
    $qty = max(1, $qty);
    $cart = cart_get();
    if (!isset($cart[$ebookId])) {
        $cart[$ebookId] = ['qty' => 0];
    }
    $cart[$ebookId]['qty'] = (int)$cart[$ebookId]['qty'] + $qty;
    cart_set($cart);
}

function cart_update(int $ebookId, int $qty): void
{
    $cart = cart_get();
    if ($qty <= 0) {
        unset($cart[$ebookId]);
        cart_set($cart);
        return;
    }
    $cart[$ebookId] = ['qty' => $qty];
    cart_set($cart);
}

function cart_remove(int $ebookId): void
{
    $cart = cart_get();
    unset($cart[$ebookId]);
    cart_set($cart);
}

function cart_clear(): void
{
    unset($_SESSION['cart']);
}

/**
 * Returns cart line items joined with ebooks in DB.
 * Shape: ['items' => [...], 'subtotal_cents' => int, 'count' => int]
 */
function cart_details(PDO $pdo): array
{
    $cart = cart_get();
    $ebookIds = array_map('intval', array_keys($cart));

    if (count($ebookIds) === 0) {
        return ['items' => [], 'subtotal_cents' => 0, 'count' => 0, 'currency' => 'USD', 'unpurchasable' => false];
    }

    $placeholders = implode(',', array_fill(0, count($ebookIds), '?'));
    try {
        $stmt = $pdo->prepare("SELECT id, title, slug, price_cents, currency, cover_url, cover_path, file_path, purchase_type, subscription_interval_days, subscription_price_kobo, mandate_duration_days, dodo_product_id, dodo_entitlement_id, dodo_sync_status FROM ebooks WHERE active = 1 AND id IN ($placeholders)");
        $stmt->execute($ebookIds);
        $ebooks = $stmt->fetchAll();
    } catch (Throwable $e) {
        // Pre-migration DB without purchase_type columns
        $stmt = $pdo->prepare("SELECT id, title, slug, price_cents, currency, cover_url, cover_path, file_path, dodo_product_id, dodo_entitlement_id, dodo_sync_status FROM ebooks WHERE active = 1 AND id IN ($placeholders)");
        $stmt->execute($ebookIds);
        $ebooks = $stmt->fetchAll();
        foreach ($ebooks as &$e) {
            $e['purchase_type'] = 'one_time';
            $e['subscription_interval_days'] = null;
            $e['subscription_price_kobo'] = null;
            $e['mandate_duration_days'] = 365;
        }
        unset($e);
    }

    $byId = [];
    foreach ($ebooks as $e) {
        $byId[(int)$e['id']] = $e;
    }

    $items = [];
    $subtotal = 0;
    $count = 0;
    $currency = 'USD';
    $unpurchasable = false;

    foreach ($cart as $ebookId => $row) {
        $ebookId = (int)$ebookId;
        if (!isset($byId[$ebookId])) {
            continue;
        }
        $qty = max(1, (int)($row['qty'] ?? 1));
        $price = (int)$byId[$ebookId]['price_cents'];
        $line = $price * $qty;
        $subtotal += $line;
        $count += $qty;
        $currency = (string)($byId[$ebookId]['currency'] ?? $currency);

        $dodoOk = ebook_allows_dodo($byId[$ebookId]) && dodo_ebook_is_purchasable($byId[$ebookId]);
        $remitaOk = ebook_allows_remita($byId[$ebookId]) && trim((string)($byId[$ebookId]['file_path'] ?? '')) !== '';
        $purchasable = $dodoOk || $remitaOk;
        if (!$purchasable) {
            $unpurchasable = true;
        }

        $items[] = [
            'id' => $ebookId,
            'title' => (string)$byId[$ebookId]['title'],
            'slug' => (string)$byId[$ebookId]['slug'],
            'price_cents' => $price,
            'currency' => $currency,
            'cover_url' => (string)($byId[$ebookId]['cover_url'] ?? ''),
            'cover_path' => (string)($byId[$ebookId]['cover_path'] ?? ''),
            'cover_src' => (!empty($byId[$ebookId]['cover_path']) ? ('/cover.php?ebook=' . $ebookId) : (string)($byId[$ebookId]['cover_url'] ?? '')),
            'file_path' => (string)($byId[$ebookId]['file_path'] ?? ''),
            'purchase_type' => ebook_purchase_type($byId[$ebookId]),
            'subscription_interval_days' => (int)($byId[$ebookId]['subscription_interval_days'] ?? 0),
            'dodo_product_id' => (string)($byId[$ebookId]['dodo_product_id'] ?? ''),
            'dodo_entitlement_id' => (string)($byId[$ebookId]['dodo_entitlement_id'] ?? ''),
            'dodo_sync_status' => (string)($byId[$ebookId]['dodo_sync_status'] ?? 'not_synced'),
            'purchasable' => $purchasable,
            'dodo_ok' => $dodoOk,
            'remita_ok' => $remitaOk,
            'qty' => $qty,
            'line_total_cents' => $line,
        ];
    }

    return [
        'items' => $items,
        'subtotal_cents' => $subtotal,
        'count' => $count,
        'currency' => $currency,
        'unpurchasable' => $unpurchasable,
    ];
}

