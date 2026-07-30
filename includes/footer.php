<?php
declare(strict_types=1);
/** @var array $config */
$siteName = (string)($config['site']['name'] ?? 'Site');
?>
</main>
<!-- Footer -->
<footer class="w-full py-section-gap px-margin-desktop bg-surface-container-lowest border-t border-surface-variant">
  <div class="max-w-container-max mx-auto flex flex-col md:flex-row justify-between items-start md:items-center gap-8">
    <div class="flex flex-col gap-4">
      <span class="text-headline-sm font-headline-sm font-bold text-primary"><?= h($siteName) ?></span>
      <p class="font-body-md text-body-md text-on-surface-variant max-w-xs">Curating the world's finest digital literature for the modern intellectual.</p>
      <p class="font-label-caps text-label-caps text-on-surface-variant mt-4">© <?= date('Y') ?> <?= h($siteName) ?>. All rights reserved.</p>
    </div>
    <div class="flex flex-wrap gap-x-12 gap-y-4">
      <div class="flex flex-col gap-3">
        <a class="font-label-caps text-label-caps text-on-surface-variant hover:text-primary transition-all duration-300" href="/terms">Terms &amp; Conditions</a>
        <a class="font-label-caps text-label-caps text-on-surface-variant hover:text-primary transition-all duration-300" href="/privacy">Privacy Policy</a>
      </div>
      <div class="flex flex-col gap-3">
        <a class="font-label-caps text-label-caps text-on-surface-variant hover:text-primary transition-all duration-300" href="/#faqs">FAQ</a>
        <a class="font-label-caps text-label-caps text-on-surface-variant hover:text-primary transition-all duration-300" href="/contact">Contact Us</a>
      </div>
    </div>
  </div>
</footer>
</body></html>

