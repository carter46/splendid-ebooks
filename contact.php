<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$contactEmail = defined('CONTACT_INBOX_EMAIL') ? (string)CONTACT_INBOX_EMAIL : '';
if ($contactEmail === '') {
    $contactEmail = defined('SMTP_FROM') ? (string)SMTP_FROM : '';
}
$telNg = '+2347072427303'; // canonical tel: URI (drops national trunk 0)
$telUk = '+447892944782';
$displayNg = '+23407072427303';
$displayUk = '+4407892944782';

$msg = '';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim((string)($_POST['name'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $topic = trim((string)($_POST['topic'] ?? ''));
    $message = trim((string)($_POST['message'] ?? ''));

    if ($name === '' || $email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $message === '') {
        $error = 'Please fill in your name, a valid email, and your message.';
    } else {
        $to = $contactEmail;
        if ($to !== '') {
            try {
                $m = mailer_create($config);
                $m->addAddress($to);
                $m->addReplyTo($email, $name);
                $subPrefix = ($topic !== '') ? ('[' . $topic . '] ') : '';
                $m->Subject = 'Contact form: ' . $subPrefix . 'from ' . $name;
                $topicHtml = $topic !== '' ? ('<p><strong>Topic:</strong> ' . h($topic) . '</p>') : '';
                $topicText = $topic !== '' ? ("Topic: {$topic}\n\n") : '';
                $m->Body = '<p><strong>Name:</strong> ' . h($name) . '</p>'
                    . '<p><strong>Email:</strong> ' . h($email) . '</p>'
                    . $topicHtml
                    . '<p><strong>Message:</strong><br>' . nl2br(h($message)) . '</p>';
                $m->AltBody = "Name: {$name}\nEmail: {$email}\n{$topicText}\n{$message}\n";
                $m->send();
                $msg = 'Thank you — your message was sent. We typically reply within one to two business days.';
            } catch (Throwable $e) {
                $error = 'Unable to send your message right now. Please email us directly or try again shortly.';
            }
        } else {
            $error = 'Support inbox is not configured yet.';
        }
    }
}

require __DIR__ . '/includes/header.php';
?>

<section class="py-section-gap px-margin-desktop max-w-container-max mx-auto animate-on-scroll">
  <div class="max-w-5xl mx-auto">
    <div class="mb-14">
      <span class="font-label-caps text-label-caps text-primary mb-2 uppercase tracking-widest">Get in touch</span>
      <h1 class="font-headline-lg text-headline-lg text-on-surface mb-4">Contact us</h1>
      <p class="font-body-lg text-body-lg text-on-surface-variant max-w-2xl">
        Questions about orders, downloads, payments, or our digital library? Reach us by phone, email, or the form below. We serve customers worldwide and reply as quickly as we can during business hours.
      </p>
    </div>

    <?php if ($msg !== ''): ?>
      <div class="p-4 rounded-lg bg-tertiary-fixed text-on-tertiary-fixed border border-outline-variant/30 mb-8"><?= h($msg) ?></div>
    <?php endif; ?>
    <?php if ($error !== ''): ?>
      <div class="p-4 rounded-lg bg-error-container text-on-error-container border border-error/20 mb-8"><?= h($error) ?></div>
    <?php endif; ?>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-gutter lg:gap-12">
      <div class="lg:col-span-5 space-y-6">
        <div class="bg-surface-container-lowest rounded-xl border border-outline-variant/30 p-6 shadow-sm">
          <div class="flex items-start gap-4">
            <span class="material-symbols-outlined text-primary text-3xl">mail</span>
            <div>
              <div class="font-headline-md text-headline-md text-on-surface mb-1">Email</div>
              <p class="font-body-md text-body-md text-on-surface-variant mb-2">Sales, billing, downloads, and general enquiries.</p>
              <?php if ($contactEmail !== ''): ?>
                <a href="mailto:<?= h($contactEmail) ?>" class="font-body-md font-semibold text-primary hover:underline break-all"><?= h($contactEmail) ?></a>
              <?php else: ?>
                <span class="text-on-surface-variant">Email coming soon.</span>
              <?php endif; ?>
            </div>
          </div>
        </div>

        <div class="bg-surface-container-lowest rounded-xl border border-outline-variant/30 p-6 shadow-sm">
          <div class="flex items-start gap-4">
            <span class="material-symbols-outlined text-primary text-3xl">call</span>
            <div>
              <div class="font-headline-md text-headline-md text-on-surface mb-1">Phone</div>
              <p class="font-body-md text-body-md text-on-surface-variant mb-3">Prefer to speak with us? Leave a voicemail or send a WhatsApp/text if unavailable.</p>
              <div class="space-y-2">
                <div>
                  <span class="text-xs font-label-caps text-on-surface-variant uppercase tracking-wider">Nigeria</span><br/>
                  <a href="tel:<?= h($telNg) ?>" class="font-body-md font-semibold text-primary hover:underline"><?= h($displayNg) ?></a>
                </div>
                <div>
                  <span class="text-xs font-label-caps text-on-surface-variant uppercase tracking-wider">United Kingdom</span><br/>
                  <a href="tel:<?= h($telUk) ?>" class="font-body-md font-semibold text-primary hover:underline"><?= h($displayUk) ?></a>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="bg-surface-container-low rounded-xl border border-outline-variant/20 p-6">
          <div class="font-label-caps text-label-caps text-primary mb-2 uppercase tracking-widest">Response times</div>
          <p class="font-body-md text-body-md text-on-surface-variant mb-4">Emails are monitored Monday–Saturday. Urgent payment or access issues — mention “urgent” in the subject.</p>
          <ul class="font-body-md text-body-md text-on-surface-variant list-disc list-inside space-y-1">
            <li>Include your <strong class="text-on-surface">order code</strong> if your question is about a purchase.</li>
            <li>Downloads unlock after payment is confirmed; see your order email for your secure link.</li>
          </ul>
        </div>
      </div>

      <div class="lg:col-span-7 space-y-10">
        <form method="post" class="space-y-5 bg-surface-container-lowest p-8 rounded-xl border border-surface-variant/30 shadow-sm">
          <h2 class="font-headline-md text-headline-md text-on-surface">Send a message</h2>
          <div class="flex flex-col gap-1.5">
            <label class="font-label-caps text-label-caps text-on-surface-variant">NAME</label>
            <input name="name" class="w-full h-12 px-4 rounded border border-outline-variant focus:ring-2 focus:ring-primary/20 focus:border-primary outline-none transition-all bg-surface-container-lowest" required/>
          </div>
          <div class="flex flex-col gap-1.5">
            <label class="font-label-caps text-label-caps text-on-surface-variant">EMAIL</label>
            <input name="email" type="email" class="w-full h-12 px-4 rounded border border-outline-variant focus:ring-2 focus:ring-primary/20 focus:border-primary outline-none transition-all bg-surface-container-lowest" required/>
          </div>
          <div class="flex flex-col gap-1.5">
            <label class="font-label-caps text-label-caps text-on-surface-variant">TOPIC <span class="font-normal opacity-75">(optional)</span></label>
            <input name="topic" placeholder="Order, payment, technical issue…" class="w-full h-12 px-4 rounded border border-outline-variant focus:ring-2 focus:ring-primary/20 focus:border-primary outline-none transition-all bg-surface-container-lowest"/>
          </div>
          <div class="flex flex-col gap-1.5">
            <label class="font-label-caps text-label-caps text-on-surface-variant">MESSAGE</label>
            <textarea name="message" rows="7" placeholder="Tell us how we can help…" class="w-full px-4 py-3 rounded border border-outline-variant focus:ring-2 focus:ring-primary/20 focus:border-primary outline-none transition-all bg-surface-container-lowest" required></textarea>
          </div>
          <button class="bg-primary text-on-primary px-8 py-4 rounded-lg font-label-caps text-label-caps hover:brightness-110 active:scale-95 transition-all duration-300 shadow-xl shadow-primary/25 w-full md:w-auto" type="submit">Send message</button>
        </form>

        <div>
          <h2 class="font-headline-md text-headline-md text-on-surface mb-6">Frequently asked questions</h2>
          <div class="space-y-3">
            <?php
            $faqs = [
              ['q' => 'Which payment methods do you accept?', 'a' => 'Pay once with Dodo Payments (card/wallet) for a single purchase, or subscribe with Remita Direct Debit for automatic renewals when that option is offered on the product. Availability depends on each title and which gateways are enabled.'],
              ['q' => 'What is the difference between Pay once and Subscribe?', 'a' => 'Pay once (Dodo) is a one-time purchase — you get downloads after payment and buy again later if you want another period. Subscribe (Remita) sets up a bank Direct Debit mandate that renews automatically on the interval shown for that title. The two paths are separate; checkout never mixes Dodo into a Remita subscription.'],
              ['q' => 'How do I get my ebook after paying?', 'a' => 'For one-time Dodo purchases, open your order page and use the Dodo download links (also emailed by Dodo). For Remita subscriptions, downloads appear on your subscription page after Remita confirms the debit.'],
              ['q' => 'How long until my payment shows as confirmed?', 'a' => 'Dodo card payments usually confirm within minutes. Remita Direct Debit unlocks when Remita confirms the debit — refresh your subscription page shortly after OTP activation.'],
              ['q' => 'Can I share or resell my download?', 'a' => 'No. Downloads are licensed for your personal use only. Redistribution, resale, or public posting of files is prohibited. See our Terms & Conditions for details.'],
              ['q' => 'I haven’t received an email — what should I do?', 'a' => 'Verify the address you typed at checkout, check spam/junk folders, and add our domain to safe senders. If nothing arrives, contact us with your full name and approximate order time — we’ll trace it.'],
              ['q' => 'Do you offer refunds?', 'a' => 'Digital products may be refunded only where required by law or at our discretion (e.g. duplicate charge, verified non-delivery before access). Tell us what happened — we resolve issues case by case.'],
              ['q' => 'Is my personal data secure?', 'a' => 'We collect only what we need to fulfil orders (name, email, order details). Bank account numbers for Remita mandates are masked and encrypted. We never sell customer lists. More detail is in our Privacy Policy.']
            ];
            foreach ($faqs as $i => $f):
            ?>
            <details class="group bg-surface-container-low border border-outline-variant/30 rounded-xl overflow-hidden open:shadow-md transition-shadow">
              <summary class="cursor-pointer select-none px-6 py-4 font-body-md font-semibold text-on-surface list-none flex items-center justify-between gap-4 [&::-webkit-details-marker]:hidden">
                <span><?= h($f['q']) ?></span>
                <span class="material-symbols-outlined text-on-surface-variant group-open:rotate-180 transition-transform text-2xl">expand_more</span>
              </summary>
              <div class="px-6 pb-5 pt-0 font-body-md text-body-md text-on-surface-variant border-t border-outline-variant/10">
                <?= h($f['a']) ?>
              </div>
            </details>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
