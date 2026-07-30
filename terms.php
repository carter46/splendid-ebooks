<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$siteName = (string)($config['site']['name'] ?? 'Site');

require __DIR__ . '/includes/header.php';
?>

<section class="py-section-gap px-margin-desktop max-w-container-max mx-auto animate-on-scroll">
  <div class="max-w-4xl">
    <span class="font-label-caps text-label-caps text-primary mb-2 uppercase tracking-widest">Legal</span>
    <h1 class="font-headline-lg text-headline-lg text-on-surface mb-4">Terms &amp; Conditions</h1>
    <p class="font-body-md text-body-md text-on-surface-variant mb-12">Effective date: <?= h(date('F j, Y')) ?>. Please read these terms carefully before using <?= h($siteName) ?> or purchasing digital products. By accessing the site or completing a purchase, you agree to these terms.</p>

    <div class="font-body-md text-body-md text-on-surface-variant leading-relaxed space-y-12">

      <div>
        <h2 class="font-headline-md text-headline-md text-on-surface mb-4">1. Parties &amp; definitions</h2>
        <ul class="list-disc list-inside space-y-2">
          <li><strong class="text-on-surface"><?= h($siteName) ?></strong> (“we”, “us”, “our”) operates this website and the digital storefront.</li>
          <li><strong class="text-on-surface">You</strong> (“customer”, “user”) are the individual or organisation using the website or placing an order.</li>
          <li><strong class="text-on-surface">Digital products</strong> mean downloadable files and related licensed content (such as ebooks, archives, or bundles) supplied electronically.</li>
          <li><strong class="text-on-surface">Order</strong> means a confirmed request to purchase digital products submitted through checkout.</li>
        </ul>
      </div>

      <div>
        <h2 class="font-headline-md text-headline-md text-on-surface mb-4">2. Acceptance of terms</h2>
        <p class="mb-3">Your use of the website, browsing, account creation where applicable, and placement of orders constitute acceptance of these Terms &amp; Conditions and our Privacy Policy. If you do not agree, you must stop using the site and must not submit an order.</p>
        <p>These terms apply together with any product-specific notices, download instructions, and communications we send relating to your order.</p>
      </div>

      <div>
        <h2 class="font-headline-md text-headline-md text-on-surface mb-4">3. Changes to terms</h2>
        <p class="mb-3">We may update these terms to reflect legal, technical, or business changes. The “Effective date” at the top will be revised when we publish updates. Continued use of the site after publication constitutes acceptance where permitted by applicable law.</p>
        <p>Orders confirmed before an update remain governed by the terms in effect at the time of checkout, unless a change is required by law.</p>
      </div>

      <div>
        <h2 class="font-headline-md text-headline-md text-on-surface mb-4">4. Eligibility &amp; use of the site</h2>
        <ul class="list-disc list-inside space-y-2">
          <li>You represent that you are legally able to enter a binding agreement in your jurisdiction and that payment information you provide is accurate.</li>
          <li>You must not misuse the site: no unlawful activity, scraping for competitive harm, circumventing technical measures, disrupting servers, probing security without authorisation, or attempting to gain access to unauthorised files or accounts.</li>
          <li>We reserve the right to suspend or refuse service where misuse is suspected or confirmed.</li>
        </ul>
      </div>

      <div>
        <h2 class="font-headline-md text-headline-md text-on-surface mb-4">5. Nature of digital products &amp; delivery</h2>
        <ul class="list-disc list-inside space-y-2">
          <li>All ebooks and related files are supplied as <strong class="text-on-surface">digital downloads only</strong>. No physical shipment is offered unless expressly stated elsewhere for a separate product category.</li>
          <li>Delivery is effected by granting access via your order confirmation workflow (for example secure order links, download buttons, or email instructions) after prerequisites are met.</li>
          <li>You are responsible for ensuring your device and software can open the formats we provide (e.g. PDF, ZIP, proprietary reader formats).</li>
          <li>File availability may depend on verification of payment. Until payment is confirmed in line with Section 8, fulfilment remains pending.</li>
        </ul>
      </div>

      <div>
        <h2 class="font-headline-md text-headline-md text-on-surface mb-4">6. Product descriptions &amp; pricing</h2>
        <p class="mb-3">We aim to describe each digital product accurately on its product page. Occasionally errors occur (pricing, typography, descriptions). Where an error is manifest and materially affects the bargain, we may cancel or rectify the affected order prior to fulfilment.</p>
        <p class="mb-3">Prices are displayed at checkout before you confirm. Applicable taxes, duties, or bank fees charged by third parties remain your responsibility unless we state otherwise.</p>
        <p>We may change catalogue prices without notice; changes do not retrospectively alter paid orders unless required by law.</p>
      </div>

      <div>
        <h2 class="font-headline-md text-headline-md text-on-surface mb-4">7. Formation of contract</h2>
        <p class="mb-3">An order constitutes an offer. We accept it by confirming the order electronically (confirmation page and/or email). Until accepted, no contract arises and we may decline orders (for example suspicion of fraud, payment risk, geographic restrictions where applicable).</p>
        <p>You must keep your secure order credentials and confirmation emails confidential.</p>
      </div>

      <div>
        <h2 class="font-headline-md text-headline-md text-on-surface mb-4">8. Payment — Dodo (pay once) and Remita (subscribe)</h2>
        <ul class="list-disc list-inside space-y-2">
          <li><strong class="text-on-surface">Pay once:</strong> one-time checkout via <strong class="text-on-surface">Dodo Payments</strong> (card, wallet, and other methods depending on your region). Digital files are delivered through Dodo’s digital product delivery after payment succeeds. This path does not create a Remita mandate.</li>
          <li><strong class="text-on-surface">Subscribe:</strong> when offered on a title, recurring access is billed only via <strong class="text-on-surface">Remita Direct Debit</strong> (bank mandate, OTP authorisation, then recurring debits on the interval shown). Access unlocks when Remita confirms each debit. This path does not use Dodo as an installment.</li>
          <li>Product listings and checkout determine which methods are available. The two gateways are separate products; checkout never chains Dodo payment into a Remita subscription on the same flow.</li>
          <li>Orders and subscriptions remain pending until payment or debit is confirmed by the relevant processor; access is released only after that confirmation.</li>
          <li>Refunds, where applicable, may revoke digital access. Cancelling a Remita subscription stops further renewals subject to Remita mandate stop processing and any already-confirmed period.</li>
        </ul>
      </div>

      <div>
        <h2 class="font-headline-md text-headline-md text-on-surface mb-4">9. Licence grant (your rights to downloads)</h2>
        <p class="mb-3">When payment is verified and fulfilment completes, we grant you a <strong class="text-on-surface">limited, personal, non-exclusive, non-transferable, revocable</strong> licence to download and use the purchased digital content for lawful personal purposes.</p>
        <p class="mb-3">Unless expressly stated on the product listing, licences are:</p>
        <ul class="list-disc list-inside space-y-2">
          <li>Single-user oriented (organisation-wide rights require explicit written arrangement).</li>
          <li>Not for resale, rental, redistribution, broadcasting, staging on public networks for mass unauthorised access, inclusion in compilations offered to third parties, or circumvention of copy protection.</li>
          <li>Tied to the purchase context; gifting or resale of access credentials or files is prohibited without our written consent.</li>
        </ul>
      </div>

      <div>
        <h2 class="font-headline-md text-headline-md text-on-surface mb-4">10. Intellectual property</h2>
        <p class="mb-3">Except for the licence in Section 9, <?= h($siteName) ?> and its licensors retain all rights, title, and interest in trademarks, copyrights, layouts, compilations, and technology associated with the site and products.</p>
        <p>Third-party content remains subject to its owners’ rights. No implied licence arises beyond expressly granted rights.</p>
      </div>

      <div>
        <h2 class="font-headline-md text-headline-md text-on-surface mb-4">11. Availability, maintenance &amp; technical issues</h2>
        <ul class="list-disc list-inside space-y-2">
          <li>We endeavour to operate the storefront continuously but do not guarantee uninterrupted access (maintenance, outages, force majeure).</li>
          <li>You should retain personal backups of lawful copies you downloaded; we cannot guarantee indefinite re-download windows unless stated on confirmation.</li>
          <li>Support timelines are indicative; contact routes are stated on our Contact Us page.</li>
        </ul>
      </div>

      <div>
        <h2 class="font-headline-md text-headline-md text-on-surface mb-4">12. Refunds, cancellations &amp; chargebacks</h2>
        <p class="mb-3"><strong class="text-on-surface">Digital products.</strong> Many jurisdictions recognise that digital content loses “returnability” once supplied. Where the law affords you no automatic right of withdrawal after supply, refunds are discretionary unless the product materially fails conformity or we mis-described goods.</p>
        <ul class="list-disc list-inside space-y-2">
          <li>Contact our support inbox with order code before initiating chargebacks — we prioritise factual resolution.</li>
          <li>Duplicate charges, proven non-delivery before access, or duplicate purchases may be corrected by refund or credit at our choice.</li>
          <li>Abusive chargebacks may result in account or future-order restrictions where applicable.</li>
        </ul>
      </div>

      <div>
        <h2 class="font-headline-md text-headline-md text-on-surface mb-4">13. Disclaimers</h2>
        <p class="mb-3">To the extent permitted by law, the site and digital products are provided <strong class="text-on-surface">“as is”</strong> and <strong class="text-on-surface">“as available”</strong> without warranties of merchantability, fitness for a particular purpose, or non-infringement except where explicitly written into law.</p>
        <p>Educational or technical content is not professional advice; use at your own judgment.</p>
      </div>

      <div>
        <h2 class="font-headline-md text-headline-md text-on-surface mb-4">14. Limitation of liability</h2>
        <p class="mb-3">To the fullest extent permitted by applicable law, we shall not be liable for indirect, incidental, special, consequential, or punitive damages, or loss of profits, data, goodwill, or business interruption arising from use of the site or digital products.</p>
        <p class="mb-3">Our aggregate liability for direct damages relating to a specific order is generally limited to the amount actually paid for that order, except where liability cannot be limited by law (for example death or personal injury caused by negligence where applicable).</p>
        <p>Some jurisdictions do not allow certain limitations; in those cases our liability is limited to the minimum extent permitted.</p>
      </div>

      <div>
        <h2 class="font-headline-md text-headline-md text-on-surface mb-4">15. Indemnity</h2>
        <p>You agree to defend and hold harmless <?= h($siteName) ?> and its operators from claims arising from your breach of these terms, misuse of digital products, or violation of third-party rights, to the extent permitted by law.</p>
      </div>

      <div>
        <h2 class="font-headline-md text-headline-md text-on-surface mb-4">16. Force majeure</h2>
        <p>We are not liable for delay or failure caused by events beyond reasonable control (telecommunications failure, natural disaster, war, strikes, payment network outages, etc.).</p>
      </div>

      <div>
        <h2 class="font-headline-md text-headline-md text-on-surface mb-4">17. Governing law &amp; disputes</h2>
        <p class="mb-3">These terms are intended to be interpreted in accordance with applicable laws of the jurisdiction we designate in writing for corporate purposes, without regard to conflict-of-law rules that would apply another law, subject to mandatory consumer protections in your country of residence where they cannot be waived.</p>
        <p>Before formal proceedings, you agree to attempt good-faith resolution via our contact channels. Nothing limits either party’s right to seek injunctive relief for IP or security breaches where appropriate.</p>
      </div>

      <div>
        <h2 class="font-headline-md text-headline-md text-on-surface mb-4">18. Severability &amp; entire agreement</h2>
        <p class="mb-3">If any provision is held invalid, the remainder remains enforceable. These terms, together with our Privacy Policy and order-specific communications, form the entire agreement regarding the subject matter to the exclusion of prior inconsistent understandings.</p>
      </div>

      <div>
        <h2 class="font-headline-md text-headline-md text-on-surface mb-4">19. Contact</h2>
        <p>Questions about these terms: use our <a class="text-primary font-semibold hover:underline" href="/contact">Contact Us</a> page. For legal notices where required, follow instructions we publish or provide in writing.</p>
      </div>

      <p class="text-sm text-on-surface-variant border-t border-outline-variant/30 pt-8">This document is provided for general business use and is not a substitute for legal advice tailored to your jurisdiction. Have qualified counsel review before relying on it for regulatory or high-stakes decisions.</p>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
