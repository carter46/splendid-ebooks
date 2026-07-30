<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$slug = (string)($_GET['slug'] ?? '');
if ($slug === '') {
    http_response_code(404);
    echo 'Not found';
    exit;
}

$stmt = $pdo->prepare("SELECT id, title, slug, description, price_cents, currency, cover_url, cover_path FROM ebooks WHERE active = 1 AND slug = ?");
$stmt->execute([$slug]);
$ebook = $stmt->fetch();
if (!$ebook) {
    http_response_code(404);
    echo 'Not found';
    exit;
}

require __DIR__ . '/includes/header.php';
?>

<section class="py-section-gap px-margin-desktop max-w-container-max mx-auto">
  <div class="grid grid-cols-1 md:grid-cols-12 gap-gutter items-start">
    <div class="md:col-span-5">
      <div class="aspect-[3/4] rounded-xl overflow-hidden bg-surface-container-low border border-surface-variant/30 book-card-shadow p-2">
        <?php
          $coverSrc = !empty($ebook['cover_path']) ? ('/cover.php?ebook=' . (int)$ebook['id']) : (string)($ebook['cover_url'] ?? '');
        ?>
        <?php if ($coverSrc !== ''): ?>
          <img class="w-full h-full object-cover rounded-lg" alt="" src="<?= h($coverSrc) ?>"/>
        <?php else: ?>
          <div class="w-full h-full rounded-lg bg-surface-container-high flex items-center justify-center text-outline">No cover</div>
        <?php endif; ?>
      </div>
    </div>
    <div class="md:col-span-7">
      <h1 class="font-display text-[40px] leading-tight text-on-surface mb-4"><?= h((string)$ebook['title']) ?></h1>
      <p class="font-body-lg text-body-lg text-on-surface-variant mb-8"><?= nl2br(h((string)$ebook['description'])) ?></p>

      <div class="flex items-center justify-between p-6 rounded-xl bg-surface-container-low border border-surface-variant/30">
        <div>
          <div class="font-label-caps text-label-caps text-on-surface-variant">Price</div>
          <div class="font-headline-lg text-headline-lg text-primary"><?= h(money_format_cents((int)$ebook['price_cents'], (string)$ebook['currency'])) ?></div>
        </div>
        <div class="flex items-center gap-3">
          <button data-add-to-cart="<?= (int)$ebook['id'] ?>" class="bg-primary text-on-primary px-8 py-4 rounded-lg font-label-caps text-label-caps hover:brightness-110 active:scale-95 transition-all duration-300 shadow-xl shadow-primary/25">Buy Now</button>
          <a href="/checkout" data-checkout-after-add="<?= (int)$ebook['id'] ?>" class="bg-transparent border border-outline text-on-surface px-8 py-4 rounded-lg font-label-caps text-label-caps hover:bg-surface-container-low active:scale-95 transition-all duration-300">Go to checkout</a>
        </div>
      </div>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>

