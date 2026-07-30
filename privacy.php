<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$siteName = (string)($config['site']['name'] ?? 'Site');
$contactEmail = defined('CONTACT_INBOX_EMAIL') ? (string)CONTACT_INBOX_EMAIL : '';

require __DIR__ . '/includes/header.php';
?>

<section class="py-section-gap px-margin-desktop max-w-container-max mx-auto animate-on-scroll">
  <div class="max-w-4xl">
    <span class="font-label-caps text-label-caps text-primary mb-2 uppercase tracking-widest">Legal</span>
    <h1 class="font-headline-lg text-headline-lg text-on-surface mb-4">Privacy Policy</h1>
    <p class="font-body-md text-body-md text-on-surface-variant mb-12">Effective date: <?= h(date('F j, Y')) ?>. This policy explains how <?= h($siteName) ?> (“we”, “us”) collects, uses, stores, and shares personal information when you visit our website, contact us, or purchase digital products. We take privacy seriously and aim to be transparent.</p>

    <div class="font-body-md text-body-md text-on-surface-variant leading-relaxed space-y-12">

      <div>
        <h2 class="font-headline-md text-headline-md text-on-surface mb-4">1. Who this policy covers</h2>
        <p class="mb-3">This policy applies to visitors, prospective customers, and anyone who places an order or communicates with us through the channels listed on our <a class="text-primary font-semibold hover:underline" href="/contact">Contact Us</a> page.</p>
        <p>Our website is not directed at children under 16; we do not knowingly collect data from children. If you believe we have, contact us and we will delete it promptly where required.</p>
      </div>

      <div>
        <h2 class="font-headline-md text-headline-md text-on-surface mb-4">2. Data controller</h2>
        <p>For the purposes described here, <?= h($siteName) ?> is responsible for deciding how certain personal information is handled. Operational hosting, email sending, or payment-processing partners may process data strictly on our instructions or their own lawful bases as described below.</p>
      </div>

      <div>
        <h2 class="font-headline-md text-headline-md text-on-surface mb-4">3. Information we collect</h2>
        <p class="mb-4">Depending on how you interact with us, categories may include:</p>
        <ul class="list-disc list-inside space-y-2">
          <li><strong class="text-on-surface">Identity &amp; contact:</strong> name; email address; phone number when you voluntarily provide it; country or timezone if inferred from communication.</li>
          <li><strong class="text-on-surface">Order &amp; transaction data:</strong> items purchased, quantities, prices, currencies, timestamps, payment status references, and identifiers from our payment processors (Dodo Payments for one-time purchases; Remita for Direct Debit subscriptions) required to correlate orders/subscriptions and deliver digital products.</li>
          <li><strong class="text-on-surface">Bank details for Remita mandates:</strong> when you subscribe via Remita, we collect account name, account number, and bank code to set up the Direct Debit mandate. Account numbers are stored masked for display and encrypted at rest when needed for renewals; we do not log full account numbers in application logs.</li>
          <li><strong class="text-on-surface">Communications:</strong> messages submitted through forms, replies, attachments you send, troubleshooting notes maintained by staff.</li>
          <li><strong class="text-on-surface">Technical &amp; usage data:</strong> IP address, browser type/version, approximate device/OS, referrer URL, timestamps, coarse geolocation inferred from IP, pages viewed or actions taken (analytics if enabled), session identifiers needed for carts or authenticated admin areas.</li>
          <li><strong class="text-on-surface">Cookies &amp; similar technologies:</strong> small files or storage keys that keep sessions coherent, remember preferences, or measure aggregated traffic (details in Section 6).</li>
          <li>We generally <strong class="text-on-surface">do not</strong> request sensitive categories (such as medical data); please do not send them unnecessarily.</li>
        </ul>
      </div>

      <div>
        <h2 class="font-headline-md text-headline-md text-on-surface mb-4">4. Why we process data</h2>
        <ul class="list-disc list-inside space-y-2">
          <li><strong class="text-on-surface">Contractual necessity:</strong> to take steps at your request prior to ordering, fulfil digital purchases after payment verification, communicate order confirmations, issue secure links, administer downloads, investigate payment matching.</li>
          <li><strong class="text-on-surface">Legitimate interests:</strong> secure the site against abuse, analyse aggregated usage to improve UX, administer internal records, handle disputes.</li>
          <li><strong class="text-on-surface">Legal obligations:</strong> retain records required for tax/accounting/compliance where applicable.</li>
          <li><strong class="text-on-surface">Consent:</strong> where mandatory for specific marketing emails or optional cookies not strictly necessary — you may withdraw anytime via unsubscribe or browser controls.</li>
        </ul>
      </div>

      <div>
        <h2 class="font-headline-md text-headline-md text-on-surface mb-4">5. Lawful retention</h2>
        <p class="mb-3">We retain data only as long as needed:</p>
        <ul class="list-disc list-inside space-y-2">
          <li>Order logs and invoicing artefacts: typically retained for statutory accounting periods relevant to operations (often multi-year horizons tied to audits/tax).</li>
          <li>Support correspondence: until issues resolve plus a reasonable period for follow-up.</li>
          <li>Security logs &amp; technical diagnostics: shortened rolling retention unless investigation requires longer.</li>
          <li>You may ask for deletion where lawful; fulfilment artefacts may persist if overriding legal duties require retention.</li>
        </ul>
      </div>

      <div>
        <h2 class="font-headline-md text-headline-md text-on-surface mb-4">6. Cookies &amp; trackers</h2>
        <p class="mb-3">Necessary cookies/session storage help operate shopping carts and prevent CSRF or session spoofing basics. Preference cookies remember UI choices sparingly.</p>
        <p class="mb-3">Analytics or marketing trackers (if any) will be disclosed in layering notices or banners where required.</p>
        <p>You can block cookies via browser settings; critical site functions such as checkout may degrade if strictly necessary cookies are disabled.</p>
      </div>

      <div>
        <h2 class="font-headline-md text-headline-md text-on-surface mb-4">7. Sharing &amp; recipients</h2>
        <p class="mb-3">We <strong class="text-on-surface">do not sell</strong> mailing lists or personal data to data brokers.</p>
        <p class="mb-3">Processors / categories we may rely on:</p>
        <ul class="list-disc list-inside space-y-2">
          <li>Hosting/CDN/infrastructure vendors storing site files.</li>
          <li>Email delivery providers for transactional notices (orders, confirmations, receipts).</li>
          <li>Dodo Payments for one-time payment processing and digital product delivery (hosted checkout, download links, customer portal).</li>
          <li>Remita for Direct Debit mandate setup, OTP validation, recurring debits, and related webhook notifications when you choose Subscribe.</li>
        </ul>
        <p>Each processor is expected to obey confidentiality commitments and comply with GDPR-style or equivalent safeguards where transfers cross borders (see Section 8).</p>
      </div>

      <div>
        <h2 class="font-headline-md text-headline-md text-on-surface mb-4">8. International transfers</h2>
        <p>Infrastructure providers may reside outside your country. Where required we implement appropriate safeguards (standard contractual clauses, adequacy findings, supplementary measures).</p>
      </div>

      <div>
        <h2 class="font-headline-md text-headline-md text-on-surface mb-4">9. Security</h2>
        <p class="mb-3">We employ administrative, technical, and organisational measures appropriate to risk: hashed passwords on admin consoles, HTTPS where configured, restrictive file access paths for downloads, least-privilege server accounts where practicable.</p>
        <p>No online system is risk-free — report suspected compromises immediately.</p>
      </div>

      <div>
        <h2 class="font-headline-md text-headline-md text-on-surface mb-4">10. Your choices &amp; rights</h2>
        <p class="mb-4">Depending on geography (for example GDPR in the EU/UK, analogous laws elsewhere), you may have rights including:</p>
        <ul class="list-disc list-inside space-y-2">
          <li>Access copies of personal information we maintain.</li>
          <li>Rectify inaccurate entries.</li>
          <li>Request erasure (“right to be forgotten”) subject to exemptions.</li>
          <li>Restrict or object to certain processing paths.</li>
          <li>Data portability where processing is automated and based on contract/consent.</li>
          <li>Lodge complaints with supervisory authorities.</li>
        </ul>
        <p class="mt-4">Submit requests via <a class="text-primary font-semibold hover:underline" href="/contact">Contact Us</a><?php if ($contactEmail !== ''): ?> or email <?= h($contactEmail) ?><?php endif; ?>. Verification may require proof of identity to prevent unauthorised disclosure.</p>
      </div>

      <div>
        <h2 class="font-headline-md text-headline-md text-on-surface mb-4">11. Automated decision-making</h2>
        <p>Order screening may involve rules-based automation (risk flags); no solely automated profiling that produces legally significant outcomes without human review is intended.</p>
      </div>

      <div>
        <h2 class="font-headline-md text-headline-md text-on-surface mb-4">12. Links to third parties</h2>
        <p>Outbound links operate under third-party policies; review them independently before submitting data.</p>
      </div>

      <div>
        <h2 class="font-headline-md text-headline-md text-on-surface mb-4">13. Changes</h2>
        <p>If we materially alter this policy we will revise the effective date (and optionally notify recurring customers by email).</p>
      </div>

      <div>
        <h2 class="font-headline-md text-headline-md text-on-surface mb-4">14. Contact — privacy enquiries</h2>
        <p>Privacy questions go through our <a class="text-primary font-semibold hover:underline" href="/contact">Contact Us</a> page<?php if ($contactEmail !== ''): ?> (<?= h($contactEmail) ?>)<?php endif; ?> with subject line “Privacy request” plus enough context to locate your interactions.</p>
      </div>

      <p class="text-sm text-on-surface-variant border-t border-outline-variant/30 pt-8">This policy is illustrative and jurisdictional laws vary. Obtain legal counsel to ensure compliance across every region where you genuinely market or ship digital services.</p>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
