async function apiPost(url, payload) {
  const res = await fetch(url, {
    method: "POST",
    headers: {
      "Content-Type": "application/json",
      "X-CSRF-Token": (window.__APP && window.__APP.csrfToken) || "",
    },
    body: JSON.stringify(payload || {}),
  });
  return await res.json();
}

async function apiGet(url) {
  const res = await fetch(url, { headers: { "Accept": "application/json" } });
  return await res.json();
}

function moneyFromCents(cents, currency) {
  const amount = (cents / 100).toFixed(2);
  const symbolMap = { USD: "$", NGN: "₦", EUR: "€", GBP: "£" };
  const sym = symbolMap[(currency || "USD").toUpperCase()] || "";
  return `${sym}${amount}`;
}

function renderCart(cart) {
  const countEl = document.getElementById("cartCount");
  const floatEl = document.getElementById("cartFloat");
  const itemsEl = document.getElementById("cartItems");
  const subtotalEl = document.getElementById("cartSubtotal");

  if (countEl) countEl.textContent = String(cart.count || 0);
  if (floatEl) {
    if ((cart.count || 0) > 0) floatEl.classList.remove("hidden");
    else floatEl.classList.add("hidden");
  }
  if (subtotalEl) subtotalEl.textContent = moneyFromCents(cart.subtotal_cents || 0, cart.currency || "USD");

  if (!itemsEl) return;
  itemsEl.innerHTML = "";

  const items = cart.items || [];
  if (items.length === 0) {
    itemsEl.innerHTML = `
      <div class="p-6 rounded-xl border border-surface-variant bg-surface-container-low text-on-surface-variant">
        Your cart is empty.
      </div>`;
    return;
  }

  for (const it of items) {
    const row = document.createElement("div");
    row.className = "flex gap-4 p-4 rounded-xl border border-surface-variant bg-surface-container-low";
    row.innerHTML = `
      <div class="w-16 aspect-[2/3] rounded-lg overflow-hidden bg-surface-container-high shrink-0">
        ${it.cover_src ? `<img class="w-full h-full object-cover" src="${it.cover_src}" alt="">` : ""}
      </div>
      <div class="flex-1">
        <div class="flex justify-between gap-4">
          <div>
            <div class="font-headline-md text-on-surface">${it.title}</div>
            <div class="text-sm text-on-surface-variant">${moneyFromCents(it.price_cents, it.currency)}</div>
          </div>
          <button data-remove="${it.id}" class="p-2 rounded-lg hover:bg-surface-container-high transition-all">
            <span class="material-symbols-outlined text-outline">delete</span>
          </button>
        </div>
        <div class="mt-3 flex items-center justify-between">
          <div class="inline-flex items-center gap-2">
            <button data-dec="${it.id}" class="px-3 py-2 rounded-lg border border-surface-variant hover:bg-surface-container-high transition-all">-</button>
            <span class="min-w-8 text-center font-body-md">${it.qty}</span>
            <button data-inc="${it.id}" class="px-3 py-2 rounded-lg border border-surface-variant hover:bg-surface-container-high transition-all">+</button>
          </div>
          <div class="font-headline-md text-primary">${moneyFromCents(it.line_total_cents, it.currency)}</div>
        </div>
      </div>
    `;
    itemsEl.appendChild(row);
  }
}

async function refreshCart() {
  const cart = await apiGet("/api/cart/get.php");
  if (cart && cart.ok) renderCart(cart.cart);
}

function openCartModal() {
  const modal = document.getElementById("cartModal");
  if (!modal) return;
  modal.classList.remove("hidden");
}

function closeCartModal() {
  const modal = document.getElementById("cartModal");
  if (!modal) return;
  modal.classList.add("hidden");
}

document.addEventListener("click", async (e) => {
  const t = e.target.closest("[data-add-to-cart]");
  if (t) {
    e.preventDefault();
    const ebookId = parseInt(t.getAttribute("data-add-to-cart"), 10);
    const qty = parseInt(t.getAttribute("data-qty") || "1", 10);
    const res = await apiPost("/api/cart/add.php", { ebook_id: ebookId, qty });
    if (res && res.ok) {
      renderCart(res.cart);
    }
    return;
  }

  const checkoutAdd = e.target.closest("[data-checkout-after-add]");
  if (checkoutAdd) {
    e.preventDefault();
    const ebookId = parseInt(checkoutAdd.getAttribute("data-checkout-after-add"), 10);
    const res = await apiPost("/api/cart/add.php", { ebook_id: ebookId, qty: 1 });
    if (res && res.ok) {
      renderCart(res.cart);
      window.location.href = "/checkout";
    }
    return;
  }

  const rm = e.target.closest("[data-remove]");
  if (rm) {
    e.preventDefault();
    const ebookId = parseInt(rm.getAttribute("data-remove"), 10);
    const res = await apiPost("/api/cart/remove.php", { ebook_id: ebookId });
    if (res && res.ok) renderCart(res.cart);
    return;
  }

  const inc = e.target.closest("[data-inc]");
  if (inc) {
    e.preventDefault();
    const ebookId = parseInt(inc.getAttribute("data-inc"), 10);
    const res0 = await apiGet("/api/cart/get.php");
    const item = (res0 && res0.ok ? (res0.cart.items || []).find(x => x.id === ebookId) : null);
    const nextQty = (item ? item.qty : 0) + 1;
    const res = await apiPost("/api/cart/update.php", { ebook_id: ebookId, qty: nextQty });
    if (res && res.ok) renderCart(res.cart);
    return;
  }

  const dec = e.target.closest("[data-dec]");
  if (dec) {
    e.preventDefault();
    const ebookId = parseInt(dec.getAttribute("data-dec"), 10);
    const res0 = await apiGet("/api/cart/get.php");
    const item = (res0 && res0.ok ? (res0.cart.items || []).find(x => x.id === ebookId) : null);
    const nextQty = Math.max(0, (item ? item.qty : 1) - 1);
    const res = await apiPost("/api/cart/update.php", { ebook_id: ebookId, qty: nextQty });
    if (res && res.ok) renderCart(res.cart);
    return;
  }

  if (e.target.closest("#cartFloat")) {
    e.preventDefault();
    openCartModal();
    await refreshCart();
    return;
  }
  if (e.target.closest("#cartModalClose") || e.target.closest("#cartModalBackdrop")) {
    e.preventDefault();
    closeCartModal();
    return;
  }
});

document.addEventListener("DOMContentLoaded", () => {
  refreshCart();
});

