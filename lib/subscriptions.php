<?php
declare(strict_types=1);

require_once __DIR__ . '/remita.php';

function subscription_statuses(): array
{
    return [
        'pending_mandate',
        'mandate_created',
        'otp_pending',
        'renewal_pending',
        'active',
        'past_due',
        'grace_period',
        'suspended',
        'failed',
        'cancelled',
        'expired',
    ];
}

function ebook_purchase_type(array $ebook): string
{
    $t = strtolower(trim((string)($ebook['purchase_type'] ?? 'one_time')));
    return in_array($t, ['one_time', 'subscription', 'both'], true) ? $t : 'one_time';
}

function ebook_allows_dodo(array $ebook): bool
{
    return in_array(ebook_purchase_type($ebook), ['one_time', 'both'], true);
}

function ebook_allows_remita(array $ebook): bool
{
    $type = ebook_purchase_type($ebook);
    if (!in_array($type, ['subscription', 'both'], true)) {
        return false;
    }
    $days = (int)($ebook['subscription_interval_days'] ?? 0);
    return $days >= 1;
}

function ebook_subscription_amount_kobo(array $ebook): int
{
    $custom = $ebook['subscription_price_kobo'] ?? null;
    if ($custom !== null && $custom !== '' && (int)$custom > 0) {
        return (int)$custom;
    }
    return (int)($ebook['price_cents'] ?? 0);
}

/**
 * Methods available for a cart given gateway flags.
 * @return array{dodo:bool,remita:bool,methods:list<string>,error:?string}
 */
function cart_available_payment_methods(PDO $pdo, array $config, array $cart): array
{
    $dodoOn = payments_dodo_enabled($config);
    $remitaOn = payments_remita_enabled($config);
    $items = $cart['items'] ?? [];
    if (count($items) === 0) {
        return ['dodo' => false, 'remita' => false, 'methods' => [], 'error' => 'Cart is empty.'];
    }

    // Reload purchase_type fields if missing
    $ids = array_map(static fn($it) => (int)$it['id'], $items);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    try {
        $stmt = $pdo->prepare("SELECT id, purchase_type, subscription_interval_days, subscription_price_kobo, mandate_duration_days, file_path, dodo_product_id, dodo_sync_status FROM ebooks WHERE id IN ($placeholders)");
        $stmt->execute($ids);
        $rows = $stmt->fetchAll();
    } catch (Throwable $e) {
        // Migration not applied yet — Remita columns missing; Dodo-only fallback
        $stmt = $pdo->prepare("SELECT id, file_path, dodo_product_id, dodo_sync_status FROM ebooks WHERE id IN ($placeholders)");
        $stmt->execute($ids);
        $rows = $stmt->fetchAll();
        foreach ($rows as &$r) {
            $r['purchase_type'] = 'one_time';
            $r['subscription_interval_days'] = null;
        }
        unset($r);
    }
    $byId = [];
    foreach ($rows as $row) {
        $byId[(int)$row['id']] = $row;
    }

    $dodoOk = $dodoOn;
    $remitaOk = $remitaOn;
    $lineCount = 0;
    $remitaQtyOk = true;
    foreach ($items as $it) {
        $row = $byId[(int)$it['id']] ?? null;
        if (!$row) {
            return ['dodo' => false, 'remita' => false, 'methods' => [], 'error' => 'An item in your cart is no longer available.'];
        }
        $qty = max(1, (int)($it['qty'] ?? 1));
        $lineCount++;
        if ($qty > 1) {
            $remitaQtyOk = false;
        }
        if ($dodoOk && (!ebook_allows_dodo($row) || !dodo_ebook_is_purchasable($row))) {
            $dodoOk = false;
        }
        if ($remitaOk) {
            if (!ebook_allows_remita($row)) {
                $remitaOk = false;
            } elseif (trim((string)($row['file_path'] ?? '')) === '') {
                $remitaOk = false;
            }
        }
    }

    // Remita mandate flow is one subscription at a time (bank → OTP → debit)
    if ($remitaOk && ($lineCount > 1 || !$remitaQtyOk)) {
        $remitaOk = false;
    }

    $methods = [];
    if ($dodoOk) {
        $methods[] = 'dodo';
    }
    if ($remitaOk) {
        $methods[] = 'remita';
    }

    $error = null;
    if (count($methods) === 0) {
        if (!$dodoOn && !$remitaOn) {
            $error = 'Payments are temporarily unavailable.';
        } elseif ($remitaOn && !$remitaOk && !$dodoOk && ($lineCount > 1 || !$remitaQtyOk)) {
            $error = 'Remita Subscribe works for one title at quantity 1. Remove extra items or pay once with Dodo if available.';
        } else {
            $error = 'No payment method works for every item in your cart. Remove conflicting items or contact support.';
        }
    }

    return ['dodo' => $dodoOk, 'remita' => $remitaOk, 'methods' => $methods, 'error' => $error];
}

function subscription_has_access(array $sub): bool
{
    $status = (string)($sub['status'] ?? '');
    if (in_array($status, ['suspended', 'failed', 'cancelled', 'expired'], true)) {
        return false;
    }
    // Grace: access until grace_ends_at (not current_period_end)
    if ($status === 'grace_period') {
        $grace = (string)($sub['grace_ends_at'] ?? '');
        return $grace !== '' && strtotime($grace) >= time();
    }
    // Paid period only after webhook (or poll fallback) set current_period_end
    if (!in_array($status, ['active', 'renewal_pending', 'past_due'], true)) {
        return false;
    }
    $end = (string)($sub['current_period_end'] ?? '');
    if ($end === '') {
        return false;
    }
    return strtotime($end) >= time();
}

function subscription_find_by_token(PDO $pdo, string $token): ?array
{
    $stmt = $pdo->prepare('SELECT * FROM subscriptions WHERE access_token = ? LIMIT 1');
    $stmt->execute([$token]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function subscription_find(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare('SELECT * FROM subscriptions WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

/**
 * Create one subscription per ebook in cart for Remita path.
 * @return list<array>
 */
function subscription_create_from_cart(PDO $pdo, array $config, array $cart, string $name, string $email, string $phone): array
{
    $items = $cart['items'] ?? [];
    if (count($items) !== 1 || max(1, (int)($items[0]['qty'] ?? 1)) !== 1) {
        throw new RuntimeException('Remita Subscribe supports one title at quantity 1. Remove other cart items first.');
    }

    $created = [];
    foreach ($items as $it) {
        $ebookId = (int)$it['id'];
        $ebookStmt = $pdo->prepare('SELECT * FROM ebooks WHERE id = ? AND active = 1 LIMIT 1');
        $ebookStmt->execute([$ebookId]);
        $ebook = $ebookStmt->fetch();
        if (!$ebook || !ebook_allows_remita($ebook)) {
            throw new RuntimeException('Item not available for Remita subscription: ' . (string)($it['title'] ?? $ebookId));
        }
        if (trim((string)($ebook['file_path'] ?? '')) === '') {
            throw new RuntimeException('Subscription item is missing a downloadable file.');
        }

        $token = bin2hex(random_bytes(32));
        $interval = max(1, (int)$ebook['subscription_interval_days']);
        $amount = ebook_subscription_amount_kobo($ebook);
        if ($amount <= 0) {
            throw new RuntimeException('Invalid subscription price for ' . (string)$ebook['title']);
        }

        $stmt = $pdo->prepare(
            "INSERT INTO subscriptions
            (access_token, ebook_id, customer_name, customer_email, customer_phone, status, interval_days, amount_kobo, currency, title_snapshot)
            VALUES (?, ?, ?, ?, ?, 'pending_mandate', ?, ?, 'NGN', ?)"
        );
        $stmt->execute([
            $token,
            $ebookId,
            $name,
            $email,
            $phone,
            $interval,
            $amount,
            (string)$ebook['title'],
        ]);
        $id = (int)$pdo->lastInsertId();
        $created[] = subscription_find($pdo, $id);
    }
    return array_values(array_filter($created));
}

/** True when no successful debit has ever activated this subscription. */
function subscription_needs_first_debit(array $sub): bool
{
    return empty($sub['current_period_end']) && empty($sub['next_billing_at']);
}

function subscription_save_bank(
    PDO $pdo,
    array $config,
    int $subscriptionId,
    string $bankCode,
    string $accountNumber,
    string $bankName = ''
): void {
    $banks = remita_bank_list();
    if ($bankName === '' && isset($banks[$bankCode])) {
        $bankName = $banks[$bankCode];
    }
    $masked = remita_mask_account($accountNumber);
    $encrypted = remita_encrypt_account($config, preg_replace('/\D+/', '', $accountNumber) ?? $accountNumber);
    $pdo->prepare(
        'UPDATE subscriptions SET bank_code = ?, bank_name = ?, account_masked = ?, account_encrypted = ? WHERE id = ?'
    )->execute([$bankCode, $bankName, $masked, $encrypted, $subscriptionId]);
}

function subscription_setup_mandate(PDO $pdo, array $config, int $subscriptionId): array
{
    $sub = subscription_find($pdo, $subscriptionId);
    if (!$sub) {
        throw new RuntimeException('Subscription not found.');
    }
    if (!empty($sub['remita_mandate_id']) && in_array((string)$sub['status'], ['mandate_created', 'otp_pending', 'renewal_pending', 'active', 'past_due', 'grace_period'], true)) {
        return $sub;
    }
    // Re-setup allowed for pending_mandate or failed without usable mandate session
    if (!in_array((string)$sub['status'], ['pending_mandate', 'failed'], true)) {
        throw new RuntimeException('Subscription is not ready for mandate setup (status: ' . (string)$sub['status'] . ').');
    }
    $account = remita_decrypt_account($config, (string)($sub['account_encrypted'] ?? ''));
    if ($account === '' || (string)$sub['bank_code'] === '') {
        throw new RuntimeException('Bank details are required before creating a mandate.');
    }

    $ebook = $pdo->prepare('SELECT * FROM ebooks WHERE id = ? LIMIT 1');
    $ebook->execute([(int)$sub['ebook_id']]);
    $ebookRow = $ebook->fetch() ?: [];
    $duration = max((int)$sub['interval_days'], (int)($ebookRow['mandate_duration_days'] ?? 365));
    $maxDebits = max(1, (int)ceil($duration / max(1, (int)$sub['interval_days'])));
    $maxDebits = min(365, $maxDebits);

    $start = date('d/m/Y');
    $end = date('d/m/Y', strtotime('+' . $duration . ' days'));
    $amountNaira = remita_kobo_to_naira_string((int)$sub['amount_kobo']);

    $result = remita_generate_mandate($config, [
        'payer_name' => (string)$sub['customer_name'],
        'payer_email' => (string)$sub['customer_email'],
        'payer_phone' => (string)$sub['customer_phone'],
        'bank_code' => (string)$sub['bank_code'],
        'account_number' => $account,
        'amount' => $amountNaira,
        'start_date' => $start,
        'end_date' => $end,
        'max_no_of_debits' => (string)$maxDebits,
        'frequency' => '1',
    ]);

    $pdo->prepare(
        "UPDATE subscriptions SET remita_mandate_id = ?, remita_request_id = ?, status = 'mandate_created' WHERE id = ?"
    )->execute([$result['mandate_id'], $result['request_id'], $subscriptionId]);

    // Prefer not retaining plaintext long-term if debit does not need account
    if (empty($config['remita']['debit_include_account'])) {
        $pdo->prepare('UPDATE subscriptions SET account_encrypted = NULL WHERE id = ?')->execute([$subscriptionId]);
    }

    return subscription_find($pdo, $subscriptionId) ?? $sub;
}

function subscription_request_otp(PDO $pdo, array $config, int $subscriptionId): array
{
    $sub = subscription_find($pdo, $subscriptionId);
    if (!$sub || empty($sub['remita_mandate_id']) || empty($sub['remita_request_id'])) {
        throw new RuntimeException('Mandate not ready for OTP.');
    }
    if (!empty($sub['remita_trans_ref']) && (string)$sub['status'] === 'otp_pending') {
        return $sub;
    }
    // Allow re-request after failed activation attempts
    if (!in_array((string)$sub['status'], ['mandate_created', 'otp_pending', 'failed', 'past_due'], true)
        && !subscription_needs_first_debit($sub)) {
        throw new RuntimeException('OTP cannot be requested in status: ' . (string)$sub['status']);
    }
    $otp = remita_request_otp($config, (string)$sub['remita_mandate_id'], (string)$sub['remita_request_id']);
    $pdo->prepare(
        "UPDATE subscriptions SET remita_trans_ref = ?, status = 'otp_pending' WHERE id = ?"
    )->execute([$otp['remita_trans_ref'], $subscriptionId]);
    return subscription_find($pdo, $subscriptionId) ?? $sub;
}

function subscription_validate_otp(PDO $pdo, array $config, int $subscriptionId, string $otp, string $card): array
{
    $sub = subscription_find($pdo, $subscriptionId);
    if (!$sub || empty($sub['remita_trans_ref'])) {
        throw new RuntimeException('OTP session not found.');
    }
    if (!in_array((string)$sub['status'], ['otp_pending', 'mandate_created'], true)) {
        throw new RuntimeException('OTP was already used or subscription is not awaiting OTP.');
    }
    remita_validate_otp($config, (string)$sub['remita_trans_ref'], $otp, $card);
    $pdo->prepare("UPDATE subscriptions SET status = 'renewal_pending' WHERE id = ?")->execute([$subscriptionId]);
    // Kick first debit (pending until webhook)
    subscription_send_debit($pdo, $config, $subscriptionId, true);
    return subscription_find($pdo, $subscriptionId) ?? $sub;
}

/**
 * Insert pending debit with idempotency then call Remita. Does NOT grant access.
 */
function subscription_send_debit(PDO $pdo, array $config, int $subscriptionId, ?bool $isFirst = null): ?array
{
    $sub = subscription_find($pdo, $subscriptionId);
    if (!$sub || empty($sub['remita_mandate_id'])) {
        throw new RuntimeException('Cannot debit: mandate missing.');
    }
    if (in_array((string)$sub['status'], ['cancelled', 'suspended', 'expired'], true)) {
        throw new RuntimeException('Cannot debit a ' . (string)$sub['status'] . ' subscription.');
    }

    // Block while another debit is still awaiting webhook/poll confirmation
    $pendingChk = $pdo->prepare(
        "SELECT id FROM subscription_debits WHERE subscription_id = ? AND status = 'pending' LIMIT 1"
    );
    $pendingChk->execute([$subscriptionId]);
    if ($pendingChk->fetch()) {
        remita_log($config, 'debit blocked: pending debit exists sub=' . $subscriptionId);
        return null;
    }

    if ($isFirst === null) {
        $isFirst = subscription_needs_first_debit($sub);
    }

    $periodKey = $isFirst
        ? 'first'
        : date('Ymd', strtotime((string)($sub['next_billing_at'] ?? 'now')));
    $attempt = (int)$sub['retry_count'] + 1;
    $idempotency = 'sub_' . $subscriptionId . '_period_' . $periodKey . '_attempt_' . $attempt;
    $requestId = 'DB' . $subscriptionId . 'A' . $attempt . bin2hex(random_bytes(4));

    try {
        $ins = $pdo->prepare(
            "INSERT INTO subscription_debits
            (subscription_id, idempotency_key, request_id, amount_kobo, attempt_no, status, period_key, sent_at)
            VALUES (?, ?, ?, ?, ?, 'pending', ?, NOW())"
        );
        $ins->execute([$subscriptionId, $idempotency, $requestId, (int)$sub['amount_kobo'], $attempt, $periodKey]);
    } catch (PDOException $e) {
        // Duplicate idempotency — already sent
        remita_log($config, 'debit idempotency skip key=' . $idempotency);
        return null;
    }

    $fundingAccount = '';
    $fundingBank = (string)$sub['bank_code'];
    if (!empty($config['remita']['debit_include_account'])) {
        $fundingAccount = remita_decrypt_account($config, (string)($sub['account_encrypted'] ?? ''));
        if ($fundingAccount === '') {
            $pdo->prepare("UPDATE subscription_debits SET status = 'failed', response_snippet = ? WHERE request_id = ?")
                ->execute(['Missing encrypted funding account for debit', $requestId]);
            throw new RuntimeException('Funding account is required for debit but is not stored. Re-collect bank details or disable “include account”.');
        }
    }

    $amountNaira = remita_kobo_to_naira_string((int)$sub['amount_kobo']);
    try {
        $result = remita_send_debit(
            $config,
            (string)$sub['remita_mandate_id'],
            $amountNaira,
            $requestId,
            $fundingAccount,
            $fundingBank
        );
        $snippet = substr(json_encode($result['raw']) ?: '', 0, 1000);
        $pdo->prepare('UPDATE subscription_debits SET response_snippet = ? WHERE request_id = ?')
            ->execute([$snippet, $requestId]);
    } catch (Throwable $e) {
        $pdo->prepare("UPDATE subscription_debits SET status = 'failed', response_snippet = ? WHERE request_id = ?")
            ->execute([substr($e->getMessage(), 0, 1000), $requestId]);
        $pdo->prepare("UPDATE subscriptions SET status = 'past_due', retry_count = ? WHERE id = ?")
            ->execute([$attempt, $subscriptionId]);
        throw $e;
    }

    $pdo->prepare("UPDATE subscriptions SET status = 'renewal_pending', retry_count = ? WHERE id = ?")
        ->execute([$attempt, $subscriptionId]);

    return ['request_id' => $requestId, 'idempotency_key' => $idempotency];
}

/** Apply successful debit (webhook source of truth). */
function subscription_apply_debit_success(PDO $pdo, string $requestId, ?string $transactionRef = null): bool
{
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('SELECT * FROM subscription_debits WHERE request_id = ? LIMIT 1 FOR UPDATE');
        $stmt->execute([$requestId]);
        $debit = $stmt->fetch();
        if (!$debit) {
            $pdo->rollBack();
            return false;
        }
        if ((string)$debit['status'] === 'succeeded') {
            $pdo->commit();
            return true;
        }

        $subId = (int)$debit['subscription_id'];
        $subStmt = $pdo->prepare('SELECT * FROM subscriptions WHERE id = ? LIMIT 1 FOR UPDATE');
        $subStmt->execute([$subId]);
        $sub = $subStmt->fetch();
        if (!$sub) {
            $pdo->rollBack();
            return false;
        }

        $pdo->prepare(
            "UPDATE subscription_debits SET status = 'succeeded', remita_transaction_ref = ?, confirmed_at = NOW()
             WHERE id = ? AND status <> 'succeeded'"
        )->execute([$transactionRef, (int)$debit['id']]);

        $interval = max(1, (int)$sub['interval_days']);
        $baseTs = time();
        $prevEnd = (string)($sub['current_period_end'] ?? '');
        if ($prevEnd !== '') {
            $prevTs = strtotime($prevEnd);
            if ($prevTs !== false && $prevTs > $baseTs) {
                $baseTs = $prevTs;
            }
        }
        $periodEnd = date('Y-m-d H:i:s', $baseTs + ($interval * 86400));
        $nextBilling = $periodEnd;

        $pdo->prepare(
            "UPDATE subscriptions SET status = 'active', current_period_end = ?, next_billing_at = ?, retry_count = 0, grace_ends_at = NULL WHERE id = ?"
        )->execute([$periodEnd, $nextBilling, $subId]);

        $pdo->commit();
        return true;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function subscription_apply_debit_failure(PDO $pdo, string $requestId, string $reason = ''): void
{
    $stmt = $pdo->prepare('SELECT * FROM subscription_debits WHERE request_id = ? LIMIT 1');
    $stmt->execute([$requestId]);
    $debit = $stmt->fetch();
    if (!$debit || (string)$debit['status'] === 'succeeded') {
        return;
    }
    $pdo->prepare("UPDATE subscription_debits SET status = 'failed', response_snippet = ? WHERE id = ? AND status = 'pending'")
        ->execute([substr($reason, 0, 1000), (int)$debit['id']]);
    $pdo->prepare("UPDATE subscriptions SET status = 'past_due' WHERE id = ? AND status NOT IN ('cancelled','suspended','expired')")
        ->execute([(int)$debit['subscription_id']]);
}

/**
 * Cron: renewals, retries, grace, suspend; Debit Status fallback after webhook wait.
 */
function subscription_run_billing_cron(PDO $pdo, array $config): array
{
    $stats = ['due_sent' => 0, 'retries' => 0, 'polled' => 0, 'timed_out' => 0, 'suspended' => 0, 'errors' => 0];
    if (!payments_remita_enabled($config)) {
        return $stats;
    }

    $waitMinutes = max(5, (int)($config['remita']['webhook_wait_minutes'] ?? 20));
    $pendingTimeoutHours = max(6, (int)ceil($waitMinutes / 60) * 6);

    // Fallback poll for pending debits older than wait window
    $pending = $pdo->query(
        "SELECT * FROM subscription_debits WHERE status = 'pending' AND sent_at IS NOT NULL
         AND sent_at <= DATE_SUB(NOW(), INTERVAL " . (int)$waitMinutes . ' MINUTE) LIMIT 50'
    )->fetchAll();
    foreach ($pending as $debit) {
        $sub = subscription_find($pdo, (int)$debit['subscription_id']);
        if (!$sub || empty($sub['remita_mandate_id'])) {
            continue;
        }
        try {
            $status = remita_debit_status($config, (string)$sub['remita_mandate_id'], (string)$debit['request_id']);
            $stats['polled']++;
            if (!empty($status['succeeded'])) {
                subscription_apply_debit_success($pdo, (string)$debit['request_id']);
                continue;
            }
            // Explicit failure from Remita
            if (is_array($status['data'] ?? null) && remita_response_looks_failed($status['data'])) {
                subscription_apply_debit_failure($pdo, (string)$debit['request_id'], 'poll failed status');
                continue;
            }
            // Stale pending with no confirmation — free the slot for retry
            $sentAt = strtotime((string)$debit['sent_at']);
            if ($sentAt !== false && $sentAt <= strtotime('-' . $pendingTimeoutHours . ' hours')) {
                subscription_apply_debit_failure(
                    $pdo,
                    (string)$debit['request_id'],
                    'timed out waiting for webhook/status after ' . $pendingTimeoutHours . 'h'
                );
                $stats['timed_out']++;
            }
        } catch (Throwable $e) {
            $stats['errors']++;
            remita_log($config, 'poll error: ' . $e->getMessage());
        }
    }

    // Due renewals + first-debit retries (past_due / renewal_pending with no next_billing yet)
    $due = $pdo->query(
        "SELECT s.* FROM subscriptions s
         WHERE s.status IN ('active','past_due','renewal_pending')
         AND s.remita_mandate_id IS NOT NULL AND s.remita_mandate_id <> ''
         AND (
           (s.next_billing_at IS NOT NULL AND s.next_billing_at <= NOW())
           OR (s.next_billing_at IS NULL AND s.status IN ('past_due','renewal_pending')
               AND EXISTS (
                 SELECT 1 FROM subscription_debits d
                 WHERE d.subscription_id = s.id AND d.period_key = 'first' AND d.status = 'failed'
               ))
         )
         AND NOT EXISTS (
           SELECT 1 FROM subscription_debits d
           WHERE d.subscription_id = s.id AND d.status = 'pending'
         )
         LIMIT 40"
    )->fetchAll();

    foreach ($due as $sub) {
        $retry = (int)$sub['retry_count'];
        if ($retry >= 3) {
            // Enter / finish grace
            if ((string)$sub['status'] !== 'grace_period' && empty($sub['grace_ends_at'])) {
                $graceEnd = date('Y-m-d H:i:s', strtotime('+3 days'));
                $pdo->prepare("UPDATE subscriptions SET status = 'grace_period', grace_ends_at = ? WHERE id = ?")
                    ->execute([$graceEnd, (int)$sub['id']]);
                continue;
            }
            if (!empty($sub['grace_ends_at']) && strtotime((string)$sub['grace_ends_at']) < time()) {
                subscription_suspend($pdo, $config, (int)$sub['id']);
                $stats['suspended']++;
            }
            continue;
        }

        // Retry schedule: attempt 1 at due, 2 after 24h, 3 after +48h from last send
        if ($retry === 1) {
            $last = $pdo->prepare(
                "SELECT sent_at FROM subscription_debits WHERE subscription_id = ? ORDER BY id DESC LIMIT 1"
            );
            $last->execute([(int)$sub['id']]);
            $lastSent = $last->fetchColumn();
            if ($lastSent && strtotime((string)$lastSent) > strtotime('-24 hours')) {
                continue;
            }
        } elseif ($retry === 2) {
            $last = $pdo->prepare(
                "SELECT sent_at FROM subscription_debits WHERE subscription_id = ? ORDER BY id DESC LIMIT 1"
            );
            $last->execute([(int)$sub['id']]);
            $lastSent = $last->fetchColumn();
            if ($lastSent && strtotime((string)$lastSent) > strtotime('-48 hours')) {
                continue;
            }
        }

        try {
            $isFirst = subscription_needs_first_debit($sub);
            subscription_send_debit($pdo, $config, (int)$sub['id'], $isFirst);
            if ($retry === 0) {
                $stats['due_sent']++;
            } else {
                $stats['retries']++;
            }
        } catch (Throwable $e) {
            $stats['errors']++;
            remita_log($config, 'cron debit error sub=' . (int)$sub['id'] . ' ' . $e->getMessage());
        }
    }

    // Suspend expired grace
    $grace = $pdo->query(
        "SELECT id FROM subscriptions WHERE status = 'grace_period' AND grace_ends_at IS NOT NULL AND grace_ends_at < NOW() LIMIT 40"
    )->fetchAll();
    foreach ($grace as $g) {
        subscription_suspend($pdo, $config, (int)$g['id']);
        $stats['suspended']++;
    }

    return $stats;
}

function subscription_suspend(PDO $pdo, array $config, int $subscriptionId): void
{
    $sub = subscription_find($pdo, $subscriptionId);
    if (!$sub) {
        return;
    }
    if (!empty($sub['remita_mandate_id']) && !empty($sub['remita_request_id'])) {
        try {
            remita_stop_mandate($config, (string)$sub['remita_mandate_id'], (string)$sub['remita_request_id']);
        } catch (Throwable $e) {
            remita_log($config, 'stop mandate failed sub=' . $subscriptionId . ' ' . $e->getMessage());
        }
    }
    $pdo->prepare("UPDATE subscriptions SET status = 'suspended' WHERE id = ?")->execute([$subscriptionId]);
}

function subscription_cancel(PDO $pdo, array $config, int $subscriptionId): void
{
    $sub = subscription_find($pdo, $subscriptionId);
    if (!$sub) {
        return;
    }
    if (!empty($sub['remita_mandate_id']) && !empty($sub['remita_request_id'])) {
        try {
            remita_stop_mandate($config, (string)$sub['remita_mandate_id'], (string)$sub['remita_request_id']);
        } catch (Throwable $e) {
            remita_log($config, 'cancel stop mandate failed: ' . $e->getMessage());
        }
    }
    $pdo->prepare("UPDATE subscriptions SET status = 'cancelled' WHERE id = ?")->execute([$subscriptionId]);
}
