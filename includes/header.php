<?php
declare(strict_types=1);
/** @var array $config */
/** @var PDO $pdo */
$siteName = (string)($config['site']['name'] ?? 'Site');
$logoPath = (string)($config['site']['logo_path'] ?? '');
?>
<!DOCTYPE html>
<html class="light" lang="en"><head>
<meta charset="utf-8"/>
<meta content="width=device-width, initial-scale=1.0" name="viewport"/>
<title><?= h($siteName) ?> | Library</title>
<link rel="icon" href="/favicon.php"/>
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;600;700&amp;display=swap" rel="stylesheet"/>
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet"/>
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
                      "on-primary-fixed": "#0f0069",
                      "accent-sage": "#e8efeb",
                      "accent-clay": "#f4ece6",
                      "accent-slate": "#e9ebf0"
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
        .book-card-shadow { box-shadow: 0 4px 12px rgba(10, 37, 64, 0.05); transition: transform 0.4s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.4s cubic-bezier(0.16, 1, 0.3, 1); }
        .book-card-shadow:hover { box-shadow: 0 24px 48px rgba(10, 37, 64, 0.12); transform: translateY(-8px); }
        .material-symbols-outlined { font-variation-settings: 'FILL' 0, 'wght' 300, 'GRAD' 0, 'opsz' 24; }
        
        @keyframes slideFadeUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .reveal {
            animation: slideFadeUp 0.8s cubic-bezier(0.16, 1, 0.3, 1) forwards;
            opacity: 0;
        }
</style>
<script>
        document.addEventListener("DOMContentLoaded", function() {
            const observerOptions = { threshold: 0.1 };
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) { entry.target.classList.add('reveal'); }
                });
            }, observerOptions);
            document.querySelectorAll('.animate-on-scroll').forEach(el => observer.observe(el));
        });
</script>
<script>
  window.__APP = { csrfToken: "<?= h(csrf_token()) ?>" };
</script>
<script src="/assets/app.js" defer></script>
</head>
<body class="bg-background text-on-background selection:bg-primary-fixed selection:text-on-primary-fixed overflow-x-hidden">
<!-- TopNavBar -->
<header class="fixed top-0 w-full z-50 flex justify-between items-center px-margin-desktop h-20 max-w-container-max mx-auto bg-surface/80 backdrop-blur-md border-b border-surface-variant transition-all duration-300">
  <div class="flex items-center gap-12">
    <a class="text-headline-md font-headline-md font-bold text-primary flex items-center" href="/">
      <?php if ($logoPath !== ''): ?>
        <img src="/logo.php" alt="<?= h($siteName) ?>" class="h-9 w-auto object-contain"/>
      <?php else: ?>
        <?= h($siteName) ?>
      <?php endif; ?>
    </a>
    <nav class="hidden md:flex items-center gap-8">
      <a class="font-body-md text-body-md text-primary font-bold border-b-2 border-primary transition-all duration-300" href="/#marketplace">Library</a>
      <a class="font-body-md text-body-md text-secondary hover:text-primary transition-all duration-300" href="/#how">How It Works</a>
      <a class="font-body-md text-body-md text-secondary hover:text-primary transition-all duration-300" href="/#testimonials">Testimonials</a>
      <a class="font-body-md text-body-md text-secondary hover:text-primary transition-all duration-300" href="/#faqs">FAQs</a>
      <a class="font-body-md text-body-md text-secondary hover:text-primary transition-all duration-300" href="/contact">Contact Us</a>
    </nav>
  </div>
  <div class="flex items-center gap-4">
    <a href="/#marketplace" class="bg-primary text-on-primary px-6 py-2 rounded-lg font-label-caps text-label-caps hover:brightness-110 active:scale-95 transition-all duration-300 shadow-lg shadow-primary/20">Get Started</a>
  </div>
</header>

<!-- Cart modal -->
<div id="cartModal" class="fixed inset-0 z-[60] hidden">
  <div id="cartModalBackdrop" class="absolute inset-0 bg-black/40"></div>
  <div class="absolute right-0 top-0 h-full w-full max-w-lg bg-surface-container-lowest border-l border-surface-variant shadow-2xl flex flex-col">
    <div class="flex items-center justify-between p-6 border-b border-surface-variant">
      <h2 class="font-headline-md text-headline-md text-on-surface">Your Cart</h2>
      <button id="cartModalClose" type="button" class="p-2 rounded-lg hover:bg-surface-container-low transition-all">
        <span class="material-symbols-outlined">close</span>
      </button>
    </div>
    <div id="cartItems" class="flex-1 overflow-auto p-6 space-y-4"></div>
    <div class="p-6 border-t border-surface-variant space-y-4">
      <div class="flex justify-between items-center">
        <span class="font-body-md text-on-surface-variant">Subtotal</span>
        <span id="cartSubtotal" class="font-headline-md text-primary">$0.00</span>
      </div>
      <a href="/checkout" class="w-full block text-center bg-primary text-on-primary py-4 rounded-lg font-label-caps text-label-caps hover:brightness-110 active:scale-95 transition-all">Checkout</a>
    </div>
  </div>
</div>

<!-- Floating cart widget (hidden until items added) -->
<button id="cartFloat"
        type="button"
        class="fixed bottom-6 right-6 z-[55] hidden w-16 h-16 rounded-full bg-primary text-on-primary shadow-2xl shadow-primary/30 hover:brightness-110 active:scale-95 transition-all flex items-center justify-center">
  <span class="material-symbols-outlined !text-[28px]">shopping_bag</span>
  <span id="cartCount" class="absolute -top-2 -right-2 inline-flex items-center justify-center min-w-7 h-7 px-2 rounded-full bg-surface text-primary text-[12px] font-bold border border-surface-variant">0</span>
</button>

<main class="mt-20">

