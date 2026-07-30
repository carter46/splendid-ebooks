<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$siteName = (string)($config['site']['name'] ?? '');

$stmt = $pdo->query("SELECT id, title, slug, description, price_cents, currency, cover_url, cover_path FROM ebooks WHERE active = 1 ORDER BY created_at DESC");
$ebooks = $stmt->fetchAll();

require __DIR__ . '/includes/header.php';
?>

<!-- Hero Section -->
<section class="relative overflow-hidden pt-24 pb-section-gap px-margin-desktop max-w-container-max mx-auto animate-on-scroll">
  <div class="grid grid-cols-1 md:grid-cols-12 gap-gutter items-center">
    <div class="md:col-span-6 z-10">
      <h1 class="font-display text-display text-on-surface mb-6">Illuminate Your Mind with Precision Curated Knowledge.</h1>
      <p class="font-body-lg text-body-lg text-on-surface-variant mb-10 max-w-xl leading-relaxed"><?= h($siteName) ?> offers a meticulously selected marketplace of premium eBooks for engineers, designers, and deep thinkers who value clarity and rigor.</p>
      <div class="flex gap-4">
        <a href="#marketplace" class="bg-primary text-on-primary px-8 py-4 rounded-lg font-label-caps text-label-caps hover:brightness-110 active:scale-95 transition-all duration-300 shadow-xl shadow-primary/25">Browse eBooks</a>
        <a href="#how" class="bg-transparent border border-outline text-on-surface px-8 py-4 rounded-lg font-label-caps text-label-caps hover:bg-surface-container-low active:scale-95 transition-all duration-300">Learn More</a>
      </div>
    </div>
    <div class="md:col-span-6 mt-12 md:mt-0 relative flex justify-center">
      <div class="relative w-full aspect-[4/3] rounded-xl overflow-hidden shadow-2xl transition-transform duration-700 hover:scale-[1.02]">
        <?php
          $heroPath = settings_get($pdo, 'hero_image_path', '');
          $heroSrc = ($heroPath !== '') ? '/hero.php' : 'https://lh3.googleusercontent.com/aida-public/AB6AXuArQnIim3I7cSLOmgFUseWAlNQNuQGCJaSgiqATv-odjXHCfUbshvllyyglERl5WowDxbfon7NZvzLk0H21_EIDbBvMqkP7lqpAfe66xr850NdQ998JPj7JLLCHWY5lFatTpIm8_28W49vi4SAw1D1HuXSAvR-IeM7qbdIE0OtAM6ghwtOQkSpKjF7_Ev7WbuzFcSZPuh4KDUvW8Ob5M4wbAlUrk6BbOUFmKTk03ENS_TBikzzi3g0WK6CYSkq2B9LcaT3-mjgN1k0';
        ?>
        <img class="w-full h-full object-cover" alt="" src="<?= h($heroSrc) ?>"/>
      </div>
    </div>
  </div>
</section>

<!-- eBook Marketplace -->
<section id="marketplace" class="py-section-gap px-margin-desktop max-w-container-max mx-auto">
  <div class="flex flex-col items-center mb-16 text-center animate-on-scroll">
    <span class="font-label-caps text-label-caps text-primary mb-2 uppercase tracking-widest">Library</span>
    <h2 class="font-headline-lg text-headline-lg text-on-surface">Premium Collections</h2>
  </div>

  <div class="grid grid-cols-1 md:grid-cols-3 gap-gutter">
    <?php foreach ($ebooks as $idx => $ebook): ?>
      <?php
        $accent = match ($idx % 3) {
          0 => ['bg' => 'bg-accent-sage', 'border' => 'hover:border-accent-sage', 'tag' => 'bg-accent-sage'],
          1 => ['bg' => 'bg-accent-clay', 'border' => 'hover:border-accent-clay', 'tag' => 'bg-accent-clay'],
          default => ['bg' => 'bg-accent-slate', 'border' => 'hover:border-accent-slate', 'tag' => 'bg-accent-slate'],
        };
      ?>
      <div class="group bg-surface-container-lowest rounded-xl p-4 book-card-shadow animate-on-scroll border border-transparent <?= $accent['border'] ?>">
        <div class="aspect-[3/4] rounded-lg overflow-hidden mb-6 <?= $accent['bg'] ?> p-2 transition-colors duration-300 group-hover:opacity-80">
          <?php
            $coverSrc = !empty($ebook['cover_path']) ? ('/cover.php?ebook=' . (int)$ebook['id']) : (string)($ebook['cover_url'] ?? '');
          ?>
          <?php if ($coverSrc !== ''): ?>
            <img class="w-full h-full object-cover rounded-md group-hover:scale-105 transition-transform duration-700 ease-out" alt="" src="<?= h($coverSrc) ?>"/>
          <?php else: ?>
            <div class="w-full h-full rounded-md bg-surface-container-high flex items-center justify-center text-outline">No cover</div>
          <?php endif; ?>
        </div>
        <div class="px-2 flex flex-col">
          <span class="<?= $accent['tag'] ?> text-on-secondary-fixed-variant px-3 py-1 rounded-full text-[10px] font-label-caps uppercase mb-3 inline-block">Premium</span>
          <h3 class="font-headline-md text-headline-md text-on-surface mb-2"><?= h((string)$ebook['title']) ?></h3>
          <p class="font-body-md text-body-md text-on-surface-variant mb-6 line-clamp-2"><?= h((string)$ebook['description']) ?></p>
          <div class="flex items-center justify-between mt-auto gap-3">
            <span class="font-headline-md text-headline-md text-primary"><?= h(money_format_cents((int)$ebook['price_cents'], (string)$ebook['currency'])) ?></span>
            <div class="flex items-center gap-2">
              <a class="bg-transparent border border-outline text-on-surface px-4 py-2 rounded-lg font-label-caps text-label-caps hover:bg-surface-container-low active:scale-95 transition-all duration-300" href="/product/<?= urlencode((string)$ebook['slug']) ?>">View Product</a>
              <button data-add-to-cart="<?= (int)$ebook['id'] ?>" class="bg-primary-container text-on-primary-container px-6 py-2 rounded-lg font-label-caps text-label-caps hover:bg-primary hover:text-on-primary transition-all duration-300 active:scale-95">Buy Now</button>
            </div>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</section>

<!-- How It Works -->
<section id="how" class="py-section-gap bg-surface-container-low px-margin-desktop">
  <div class="max-w-container-max mx-auto">
    <div class="flex flex-col items-center mb-16 text-center animate-on-scroll">
      <span class="font-label-caps text-label-caps text-primary mb-2 uppercase tracking-widest">Process</span>
      <h2 class="font-headline-lg text-headline-lg text-on-surface">Effortless Acquisition</h2>
    </div>
    <div class="grid grid-cols-1 md:grid-cols-3 gap-12 relative">
      <!-- Step 1 -->
      <div class="flex flex-col items-center text-center animate-on-scroll reveal-delay-1 group">
        <div class="w-20 h-20 rounded-2xl border border-outline/20 flex items-center justify-center mb-6 bg-surface-container-lowest shadow-sm group-hover:shadow-md group-hover:border-primary/30 transition-all duration-500 transform group-hover:scale-110">
          <span class="material-symbols-outlined text-primary text-4xl">menu_book</span>
        </div>
        <h3 class="font-headline-md text-headline-md text-on-surface mb-3">Browse &amp; Select</h3>
        <p class="font-body-md text-body-md text-on-surface-variant max-w-xs">Explore our curated library of high-impact technical and philosophical literature.</p>
      </div>
      <!-- Step 2 -->
      <div class="flex flex-col items-center text-center animate-on-scroll reveal-delay-2 group">
        <div class="w-20 h-20 rounded-2xl border border-outline/20 flex items-center justify-center mb-6 bg-surface-container-lowest shadow-sm group-hover:shadow-md group-hover:border-primary/30 transition-all duration-500 transform group-hover:scale-110">
          <span class="material-symbols-outlined text-primary text-4xl">payments</span>
        </div>
        <h3 class="font-headline-md text-headline-md text-on-surface mb-3">Secure Purchase</h3>
        <p class="font-body-md text-body-md text-on-surface-variant max-w-xs">Complete your acquisition through our encrypted, distraction-free checkout system.</p>
      </div>
      <!-- Step 3 -->
      <div class="flex flex-col items-center text-center animate-on-scroll reveal-delay-3 group">
        <div class="w-20 h-20 rounded-2xl border border-outline/20 flex items-center justify-center mb-6 bg-surface-container-lowest shadow-sm group-hover:shadow-md group-hover:border-primary/30 transition-all duration-500 transform group-hover:scale-110">
          <span class="material-symbols-outlined text-primary text-4xl">auto_stories</span>
        </div>
        <h3 class="font-headline-md text-headline-md text-on-surface mb-3">Instant Focus</h3>
        <p class="font-body-md text-body-md text-on-surface-variant max-w-xs">Gain immediate access to your digital library on any device, optimized for deep reading.</p>
      </div>
    </div>
  </div>
</section>

<!-- Testimonials (StayEazi-style) -->
<section id="testimonials" class="py-section-gap px-margin-desktop bg-surface-container-low">
  <style>
    @keyframes testimonialsScrollLumina {
      0% { transform: translateY(0); }
      100% { transform: translateY(-50%); }
    }
  </style>
  <div class="max-w-container-max mx-auto">
    <div class="text-center max-w-[540px] mx-auto mb-16 animate-on-scroll">
      <div class="inline-block border border-outline/20 px-4 py-1.5 rounded-full text-sm text-on-surface-variant bg-surface/40">Testimonials</div>
      <h2 class="font-headline-lg text-headline-lg text-on-surface mt-4 mb-3">What our users say</h2>
      <p class="font-body-md text-body-md text-on-surface-variant/80 leading-relaxed">See what our customers have to say about us.</p>
    </div>

    <?php
      $testimonials = [
        ['text' => 'The curation is top-tier. After payment is confirmed, I get my ebook download instantly.', 'name' => 'Julian Vance', 'role' => 'Chief Architect, CoreLogic'],
        ['text' => 'Fast checkout, clean UI, and I received a secure order link for my digital download in minutes.', 'name' => 'Elena Soros', 'role' => 'Sr. Product Designer, FlowState'],
        ['text' => 'The product pages are clear and the digital files are delivered exactly as promised — no waiting for shipping.', 'name' => 'Maya Nwosu', 'role' => 'Engineering Lead, Nimbus Labs'],
        ['text' => 'Love the premium feel. Buy, pay, and download — it’s a smooth digital flow end-to-end.', 'name' => 'Tunde A.', 'role' => 'Solutions Engineer, Vertex Systems'],
        ['text' => 'Focused library, zero fluff. I like that downloads unlock only after payment is verified.', 'name' => 'Amaka O.', 'role' => 'Product Manager, NorthBridge'],
        ['text' => 'Cart is smooth and the digital delivery is clear: order link first, download access after payment confirmation.', 'name' => 'David K.', 'role' => 'Software Developer, BrightForge'],
        ['text' => 'No confusion — I knew exactly what I was buying and how to access the ebook download afterwards.', 'name' => 'Chioma E.', 'role' => 'UX Researcher, Atlas Studio'],
        ['text' => 'Everything feels intentional — from the covers to the secure digital download access.', 'name' => 'Ibrahim S.', 'role' => 'Tech Consultant, BluePeak'],
      ];

      // Duplicate list to create a seamless scroll loop
      $loop = array_merge($testimonials, $testimonials);
      $col1 = [];
      $col2 = [];
      $col3 = [];
      foreach ($loop as $i => $t) {
        $m = $i % 3;
        if ($m === 0) $col1[] = $t;
        elseif ($m === 1) $col2[] = $t;
        else $col3[] = $t;
      }
    ?>

    <div class="flex justify-center gap-6 md:gap-8 lg:gap-10 max-h-[680px] overflow-hidden"
         style="-webkit-mask-image:linear-gradient(to bottom, transparent, black 18%, black 82%, transparent); mask-image:linear-gradient(to bottom, transparent, black 18%, black 82%, transparent);">

      <div class="flex flex-col gap-6 w-full max-w-[320px]" style="animation:testimonialsScrollLumina 26s linear infinite;">
        <?php foreach ($col1 as $t): ?>
          <div class="p-10 rounded-2xl bg-surface-container-lowest border border-outline/10 hover:shadow-xl hover:shadow-primary/5 transition-all">
            <p class="text-on-surface leading-relaxed"><?= h($t['text']) ?></p>
            <div class="flex items-center gap-3 mt-6 pt-6 border-t border-surface-variant/60">
              <div class="flex flex-col">
                <div class="text-sm font-semibold text-on-surface"><?= h($t['name']) ?></div>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>

      <div class="hidden md:flex flex-col gap-6 w-full max-w-[320px]" style="animation:testimonialsScrollLumina 30s linear infinite;">
        <?php foreach ($col2 as $t): ?>
          <div class="p-10 rounded-2xl bg-surface-container-lowest border border-outline/10 hover:shadow-xl hover:shadow-primary/5 transition-all">
            <p class="text-on-surface leading-relaxed"><?= h($t['text']) ?></p>
            <div class="flex items-center gap-3 mt-6 pt-6 border-t border-surface-variant/60">
              <div class="flex flex-col">
                <div class="text-sm font-semibold text-on-surface"><?= h($t['name']) ?></div>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>

      <div class="hidden lg:flex flex-col gap-6 w-full max-w-[320px]" style="animation:testimonialsScrollLumina 28s linear infinite;">
        <?php foreach ($col3 as $t): ?>
          <div class="p-10 rounded-2xl bg-surface-container-lowest border border-outline/10 hover:shadow-xl hover:shadow-primary/5 transition-all">
            <p class="text-on-surface leading-relaxed"><?= h($t['text']) ?></p>
            <div class="flex items-center gap-3 mt-6 pt-6 border-t border-surface-variant/60">
              <div class="flex flex-col">
                <div class="text-sm font-semibold text-on-surface"><?= h($t['name']) ?></div>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>

    </div>
  </div>
</section>

<!-- FAQs -->
<section id="faqs" class="py-section-gap bg-surface-container-low px-margin-desktop">
  <div class="max-w-container-max mx-auto">
    <div class="flex flex-col items-center mb-16 text-center animate-on-scroll">
      <span class="font-label-caps text-label-caps text-primary mb-2 uppercase tracking-widest">FAQs</span>
      <h2 class="font-headline-lg text-headline-lg text-on-surface">Answers, without noise</h2>
    </div>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-gutter">
      <div class="bg-surface-container-lowest p-8 rounded-xl border border-outline-variant/30">
        <h3 class="font-headline-md text-headline-md text-on-surface mb-2">How do I get my download?</h3>
        <p class="font-body-md text-body-md text-on-surface-variant">After you place an order, you’ll receive a secure order link by email. Downloads become available after payment is confirmed.</p>
      </div>
      <div class="bg-surface-container-lowest p-8 rounded-xl border border-outline-variant/30">
        <h3 class="font-headline-md text-headline-md text-on-surface mb-2">What payment methods are supported?</h3>
        <p class="font-body-md text-body-md text-on-surface-variant">Secure card and wallet checkout via Dodo Payments. Digital downloads are delivered automatically after payment is confirmed.</p>
      </div>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>

