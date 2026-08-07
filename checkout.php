<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$cart = cart_details($pdo);
if (count($cart['items']) === 0) {
    header('Location: /');
    exit;
}

$methodsInfo = cart_available_payment_methods($pdo, $config, $cart);
$availableMethods = $methodsInfo['methods'];
$showMethodPicker = count($availableMethods) > 1;

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim((string)($_POST['customer_name'] ?? ''));
    $email = trim((string)($_POST['customer_email'] ?? ''));
    $phone = trim((string)($_POST['customer_phone'] ?? ''));
    $paymentMethod = strtolower(trim((string)($_POST['payment_method'] ?? '')));

    if (count($availableMethods) === 1) {
        $paymentMethod = $availableMethods[0];
    }

    if ($name === '' || $email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please provide a valid name and email.';
    } elseif ($methodsInfo['error']) {
        $error = (string)$methodsInfo['error'];
    } elseif (!in_array($paymentMethod, $availableMethods, true)) {
        $error = 'Please select a valid payment method.';
    } elseif ($paymentMethod === 'remita' && $phone === '') {
        $error = 'Phone number is required for Remita subscription.';
    } else {
        if ($paymentMethod === 'dodo') {
            // One-time Dodo path (unchanged product expectation)
            $orderCode = strtoupper(bin2hex(random_bytes(4)));
            $token = bin2hex(random_bytes(32));
            $orderId = 0;

            $pdo->beginTransaction();
            try {
                $stmt = $pdo->prepare(
                    "INSERT INTO orders (order_code, order_token, customer_name, customer_email, status, payment_provider, subtotal_cents, total_cents)
                     VALUES (?, ?, ?, ?, 'pending_payment', 'dodo', ?, ?)"
                );
                $stmt->execute([$orderCode, $token, $name, $email, (int)$cart['subtotal_cents'], (int)$cart['subtotal_cents']]);
                $orderId = (int)$pdo->lastInsertId();

                $itemStmt = $pdo->prepare(
                    "INSERT INTO order_items (order_id, ebook_id, title_snapshot, price_cents_snapshot, qty) VALUES (?, ?, ?, ?, ?)"
                );
                $productCart = [];
                foreach ($cart['items'] as $it) {
                    $itemStmt->execute([$orderId, (int)$it['id'], (string)$it['title'], (int)$it['price_cents'], (int)$it['qty']]);
                    $productCart[] = [
                        'product_id' => (string)$it['dodo_product_id'],
                        'quantity' => (int)$it['qty'],
                    ];
                }
                $pdo->commit();
            } catch (Throwable $e) {
                $pdo->rollBack();
                $error = 'Could not create your order. Please try again.';
            }

            if ($error === '') {
                try {
                    $base = dodo_return_base($config);
                    $returnUrl = $base . '/order/' . urlencode($token);
                    $cancelUrl = $base . '/checkout';

                    $session = dodo_create_checkout_session(
                        $config,
                        $productCart,
                        $name,
                        $email,
                        $returnUrl,
                        $cancelUrl,
                        [
                            'order_token' => $token,
                            'order_id' => (string)$orderId,
                            'order_code' => $orderCode,
                        ]
                    );

                    $checkoutUrl = $session['checkout_url'] ?? '';
                    $sessionId = $session['session_id'] ?? '';
                    if ($checkoutUrl === '') {
                        throw new RuntimeException('No checkout URL returned from Dodo');
                    }

                    $pdo->prepare(
                        'UPDATE orders SET dodo_checkout_session_id = ?, dodo_checkout_url = ? WHERE id = ?'
                    )->execute([$sessionId, $checkoutUrl, $orderId]);

                    cart_clear();
                    header('Location: ' . $checkoutUrl);
                    exit;
                } catch (Throwable $e) {
                    $errMsg = $e->getMessage();
                    if (stripos($errMsg, 'Live payments not enabled') !== false) {
                        $error = 'Checkout is temporarily unavailable while Dodo completes merchant activation.';
                    } elseif (stripos($errMsg, 'Unauthorized') !== false) {
                        $error = 'Dodo rejected the API key (Unauthorized). In Admin → Payments, confirm the API key matches the selected environment (test vs live).';
                    } elseif (stripos($errMsg, 'does not exist') !== false) {
                        $error = 'A product in your cart is missing from Dodo. Open Admin → eBooks for each title and click Sync to Dodo, then try checkout again.';
                    } else {
                        $error = 'Unable to start secure checkout. Please try again or contact support.';
                    }
                    dodo_log_webhook($config, 'checkout error order=' . $orderId . ' ' . $errMsg);
                }
            }
        } else {
            // Remita subscription path — full DD, no Dodo installment
            try {
                $created = subscription_create_from_cart($pdo, $config, $cart, $name, $email, $phone);
                if (count($created) === 0) {
                    throw new RuntimeException('Could not start subscription.');
                }
                $first = $created[0];
                $_SESSION['remita_subscribe_ids'] = array_map(static fn($s) => (int)$s['id'], $created);
                cart_clear();
                header('Location: /subscribe/mandate?token=' . urlencode((string)$first['access_token']));
                exit;
            } catch (Throwable $e) {
                $error = $e->getMessage();
                remita_log($config, 'checkout remita error: ' . $e->getMessage());
            }
        }
    }
}

$siteName = (string)($config['site']['name'] ?? 'Site');
$defaultMethod = $availableMethods[0] ?? '';
?>
<!DOCTYPE html>
<html class="light" lang="en"><head>
<meta charset="utf-8"/>
<meta content="width=device-width, initial-scale=1.0" name="viewport"/>
<link rel="icon" href="/favicon.php"/>
<link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;600;700&amp;display=swap" rel="stylesheet"/>
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet"/>
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<script id="tailwind-config">
      tailwind.config = {
        darkMode: "class",
        theme: {
          extend: {
            "colors": {
                    "error": "#ba1a1a",
                    "surface-container-high": "#e5e8eb",
                    "surface-dim": "#d7dadd",
                    "tertiary-fixed": "#d4e4f4",
                    "outline-variant": "#c7c4d8",
                    "surface-bright": "#f7fafd",
                    "surface": "#f7fafd",
                    "on-primary-fixed-variant": "#321ed2",
                    "on-error": "#ffffff",
                    "secondary-fixed": "#d2e4ff",
                    "on-tertiary-fixed-variant": "#394955",
                    "secondary": "#49607e",
                    "tertiary-container": "#667683",
                    "on-surface-variant": "#464555",
                    "tertiary": "#4e5d6a",
                    "on-surface": "#181c1e",
                    "error-container": "#ffdad6",
                    "on-tertiary": "#ffffff",
                    "primary-fixed": "#e2dfff",
                    "inverse-primary": "#c3c0ff",
                    "secondary-fixed-dim": "#b0c8eb",
                    "secondary-container": "#c4dcff",
                    "primary-container": "#635bff",
                    "surface-variant": "#e0e3e6",
                    "on-tertiary-fixed": "#0d1d28",
                    "on-secondary-container": "#49617f",
                    "outline": "#777587",
                    "surface-container-low": "#f1f4f7",
                    "on-tertiary-container": "#fbfbff",
                    "on-secondary-fixed-variant": "#314865",
                    "background": "#f7fafd",
                    "on-primary": "#ffffff",
                    "surface-container-highest": "#e0e3e6",
                    "on-primary-container": "#fefaff",
                    "inverse-surface": "#2d3133",
                    "on-background": "#181c1e",
                    "on-error-container": "#93000a",
                    "on-secondary-fixed": "#001c37",
                    "surface-container": "#ebeef1",
                    "on-secondary": "#ffffff",
                    "surface-container-lowest": "#ffffff",
                    "primary": "#493ee5",
                    "inverse-on-surface": "#eef1f4",
                    "surface-tint": "#4c42e9",
                    "tertiary-fixed-dim": "#b8c8d8",
                    "primary-fixed-dim": "#c3c0ff",
                    "on-primary-fixed": "#0f0069"
            },
            "borderRadius": {
                    "DEFAULT": "0.125rem",
                    "lg": "0.25rem",
                    "xl": "0.5rem",
                    "full": "0.75rem"
            },
            "spacing": {
                    "unit": "8px",
                    "section-gap": "80px",
                    "gutter": "24px",
                    "margin-desktop": "48px",
                    "container-max": "1280px"
            },
            "fontFamily": {
                    "label-caps": ["Manrope"],
                    "body-md": ["Manrope"],
                    "headline-lg": ["Manrope"],
                    "display": ["Manrope"],
                    "headline-md": ["Manrope"],
                    "body-lg": ["Manrope"]
            },
            "fontSize": {
                    "label-caps": ["12px", {"lineHeight": "1", "letterSpacing": "0.05em", "fontWeight": "700"}],
                    "body-md": ["16px", {"lineHeight": "1.5", "fontWeight": "400"}],
                    "headline-lg": ["32px", {"lineHeight": "1.2", "letterSpacing": "-0.01em", "fontWeight": "600"}],
                    "display": ["48px", {"lineHeight": "1.1", "letterSpacing": "-0.02em", "fontWeight": "700"}],
                    "headline-md": ["24px", {"lineHeight": "1.3", "fontWeight": "600"}],
                    "body-lg": ["18px", {"lineHeight": "1.6", "fontWeight": "400"}]
            }
          },
        },
      }
    </script>
<style>
        .material-symbols-outlined { font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24; }
        .tonal-layer { background-color: #F6F9FC; border: 1px solid rgba(173, 189, 204, 0.3); }
        .ambient-shadow { box-shadow: 0 4px 12px rgba(10, 37, 64, 0.05); }
    </style>
</head>
<body class="bg-background text-on-surface font-body-md antialiased min-h-screen flex flex-col">
<header class="fixed top-0 w-full z-50 flex justify-center items-center px-margin-desktop h-20 bg-surface border-b border-surface-variant">
  <div class="w-full max-w-container-max flex justify-between items-center">
    <span class="text-headline-md font-headline-md font-bold text-primary"><?= h($siteName) ?></span>
    <a class="flex items-center gap-2 text-secondary hover:text-primary transition-colors" href="/">
      <span class="material-symbols-outlined">arrow_back</span>
      <span class="font-label-caps text-label-caps">Back to Library</span>
    </a>
  </div>
</header>

<main class="flex-grow pt-32 pb-section-gap px-margin-desktop">
  <div class="max-w-[1000px] mx-auto grid grid-cols-1 lg:grid-cols-12 gap-gutter">
    <div class="lg:col-span-7 flex flex-col gap-8">
      <div>
        <h1 class="font-headline-lg text-headline-lg text-on-surface mb-2">Secure Checkout</h1>
        <p class="font-body-md text-on-surface-variant">Pay once with Dodo for a single purchase, or subscribe with Remita Direct Debit for automatic renewals — depending on which methods are available for your cart.</p>
      </div>

      <?php if ($error !== ''): ?>
        <div class="p-4 rounded-lg bg-error-container text-on-error-container border border-error/20"><?= h($error) ?></div>
      <?php endif; ?>

      <?php if (count($availableMethods) === 0): ?>
        <div class="p-4 rounded-lg bg-error-container/50 text-on-error-container border border-error/20 text-sm">
          <?= h((string)($methodsInfo['error'] ?? 'Payments are temporarily unavailable.')) ?>
        </div>
      <?php endif; ?>

      <form method="post" class="flex flex-col gap-6">
        <div class="flex flex-col gap-4 p-8 bg-surface-container-lowest rounded-xl ambient-shadow border border-surface-variant/30">
          <h2 class="font-headline-md text-headline-md mb-2">Customer Details</h2>
          <div class="flex flex-col gap-1.5">
            <label class="font-label-caps text-label-caps text-on-surface-variant">FULL NAME</label>
            <input name="customer_name" class="w-full h-12 px-4 rounded border border-outline-variant focus:ring-2 focus:ring-primary/20 focus:border-primary outline-none transition-all" placeholder="Johnathan Doe" type="text" required/>
          </div>
          <div class="flex flex-col gap-1.5">
            <label class="font-label-caps text-label-caps text-on-surface-variant">EMAIL</label>
            <input name="customer_email" class="w-full h-12 px-4 rounded border border-outline-variant focus:ring-2 focus:ring-primary/20 focus:border-primary outline-none transition-all" placeholder="you@example.com" type="email" required/>
          </div>
          <div class="flex flex-col gap-1.5">
            <label class="font-label-caps text-label-caps text-on-surface-variant">PHONE (required for Remita subscribe)</label>
            <input name="customer_phone" class="w-full h-12 px-4 rounded border border-outline-variant focus:ring-2 focus:ring-primary/20 focus:border-primary outline-none transition-all" placeholder="08012345678" type="tel"/>
          </div>
        </div>

        <div class="flex flex-col gap-4 p-8 bg-surface-container-lowest rounded-xl ambient-shadow border border-surface-variant/30">
          <h2 class="font-headline-md text-headline-md mb-2">Payment method</h2>
          <?php if ($showMethodPicker): ?>
            <label class="flex gap-3 p-4 rounded-lg border border-outline-variant cursor-pointer hover:bg-surface-container-low">
              <input type="radio" name="payment_method" value="dodo" <?= $defaultMethod === 'dodo' ? 'checked' : '' ?> required/>
              <span>
                <span class="font-semibold block">Pay once — Dodo Payments</span>
                <span class="text-sm text-on-surface-variant">One-time purchase. Digital delivery via Dodo. Buy again anytime.</span>
              </span>
            </label>
            <label class="flex gap-3 p-4 rounded-lg border border-outline-variant cursor-pointer hover:bg-surface-container-low">
              <input type="radio" name="payment_method" value="remita" <?= $defaultMethod === 'remita' ? 'checked' : '' ?>/>
              <span>
                <span class="font-semibold block">Subscribe — Remita Direct Debit</span>
                <span class="text-sm text-on-surface-variant">Bank mandate + auto-renewal on the admin-set interval. First charge via Remita.</span>
              </span>
            </label>
          <?php elseif (in_array('dodo', $availableMethods, true)): ?>
            <input type="hidden" name="payment_method" value="dodo"/>
            <div class="tonal-layer p-4 rounded-lg">
              <div class="font-label-caps text-label-caps text-primary mb-2">SECURE CARD &amp; WALLET CHECKOUT</div>
              <p class="text-on-surface-variant text-sm">Powered by Dodo Payments. One-time purchase — you will be redirected to complete payment securely.</p>
            </div>
          <?php elseif (in_array('remita', $availableMethods, true)): ?>
            <input type="hidden" name="payment_method" value="remita"/>
            <div class="tonal-layer p-4 rounded-lg">
              <div class="font-label-caps text-label-caps text-primary mb-2">REMITA DIRECT DEBIT SUBSCRIPTION</div>
              <p class="text-on-surface-variant text-sm">You will set up a bank mandate and OTP. Remita charges the first period and renews automatically.</p>
            </div>
          <?php endif; ?>
        </div>

        <button class="w-full bg-primary-container text-on-primary py-5 rounded-lg font-headline-md hover:bg-primary hover:text-on-primary transition-all flex items-center justify-center gap-3 disabled:opacity-50" type="submit" <?= count($availableMethods) === 0 ? 'disabled' : '' ?>>
          <span class="material-symbols-outlined">lock</span>
          Continue — <?= h(money_format_cents((int)$cart['subtotal_cents'], (string)$cart['currency'])) ?>
        </button>
      </form>
    </div>

    <div class="lg:col-span-5">
      <div class="sticky top-32 flex flex-col gap-6 p-8 bg-surface-container-low rounded-xl border border-surface-variant/30">
        <h2 class="font-headline-md text-headline-md border-b border-surface-variant pb-4">Order Summary</h2>
        <div class="space-y-4">
          <?php foreach ($cart['items'] as $it): ?>
            <div class="flex gap-4">
              <div class="w-16 aspect-[2/3] rounded-lg overflow-hidden shadow-md bg-surface-container-high shrink-0">
                <?php if (!empty($it['cover_src'])): ?>
                  <img class="w-full h-full object-cover" alt="" src="<?= h((string)$it['cover_src']) ?>"/>
                <?php endif; ?>
              </div>
              <div class="flex flex-col justify-center flex-1">
                <h3 class="font-headline-md text-on-surface"><?= h((string)$it['title']) ?></h3>
                <p class="font-body-md text-on-surface-variant">Qty: <?= (int)$it['qty'] ?> · <?= h(strtoupper((string)($it['purchase_type'] ?? 'one_time'))) ?></p>
                <?php if (empty($it['purchasable'])): ?>
                  <p class="text-xs text-error mt-1">Not available for checkout</p>
                <?php endif; ?>
              </div>
              <div class="flex items-center font-body-md text-on-surface"><?= h(money_format_cents((int)$it['line_total_cents'], (string)$it['currency'])) ?></div>
            </div>
          <?php endforeach; ?>
        </div>
        <div class="flex flex-col gap-3 py-6 border-y border-surface-variant">
          <div class="flex justify-between items-center">
            <span class="font-body-md text-on-surface-variant">Subtotal</span>
            <span class="font-body-md text-on-surface"><?= h(money_format_cents((int)$cart['subtotal_cents'], (string)$cart['currency'])) ?></span>
          </div>
        </div>
        <div class="flex justify-between items-center">
          <span class="font-headline-md text-on-surface">Total Amount</span>
          <span class="font-headline-md text-primary"><?= h(money_format_cents((int)$cart['subtotal_cents'], (string)$cart['currency'])) ?></span>
        </div>
      </div>
    </div>
  </div>
</main>
</body></html>
