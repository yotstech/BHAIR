(function () {
  'use strict';

  const OWNER_WHATSAPP_NUMBER = '27643722649'; // Replace with your actual SA WhatsApp number
  const CART_KEY = 'bhair_cart_v2';
  const ORDERS_KEY = 'bhair_orders_v2';

  const PRODUCTS = [
    {
      id: 'bob_13x4',
      name: 'DD 13x4 Bob',
      image: 'assets/images/img1.png',
      description: 'Elegant 13x4 bob lace wig with a natural hairline.',
      lengths: ['8"', '10"', '12"', '14"', '16"', '18"'],
      prices: { 
        '8"': 850, 
        '10"': 950, 
        '12"': 1000, 
        '14"': 1100, 
        '16"': 1300, 
        '18"': 1750
      }
    },
    {
      id: 'jerry_curls',
      name: 'DD Jerry Curls',
      image: 'assets/images/img2.png',
      description: 'Soft jerry curl texture with natural sheen.',
      lengths: ['10"', '12"', '14"', '18"'],
      prices: { 
        '10"': 1050, 
        '12"': 1150, 
        '14"': 1400, 
        '18"': 1750
      }
    },
    {
      id: 'sdd_water_wave',
      name: 'SDD Water Wave Curl',
      image: 'assets/images/img3.png',
      description: 'SDD water wave for luxurious volume.',
      lengths: ['16"', '18"', '20"', '24"', '26"'],
      prices: { 
        '16"': 1850, 
        '18"': 1950, 
        '20"': 2100, 
        '24"': 2850, 
        '26"': 3350
      }
    }
  ];

  /* ========== UTILITIES ========== */
  const qs = (s, ctx = document) => ctx.querySelector(s);
  const qsa = (s, ctx = document) => Array.from((ctx || document).querySelectorAll(s));
  const formatCurrency = n => `R${Number(n).toLocaleString('en-ZA', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
  const safeHTML = text => {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
  };

  /* ========== CART MANAGEMENT ========== */
  function getCart() {
    try {
      return JSON.parse(localStorage.getItem(CART_KEY) || '{}');
    } catch (e) {
      console.warn('Cart parse error:', e);
      return {};
    }
  }

  function setCart(cart) {
    try {
      localStorage.setItem(CART_KEY, JSON.stringify(cart));
      updateCartCount();
      renderMiniCart();
    } catch (e) {
      console.warn('Cart save error:', e);
    }
  }

  function addToCart(productId, length, qty = 1) {
    const product = PRODUCTS.find(p => p.id === productId);
    if (!product) {
      toast('Product not found', true);
      return;
    }

    // Ensure length has the quote mark if it's missing
    if (!length.includes('"')) {
      length = length + '"';
    }

    console.log('Adding to cart - Product:', product.name, 'Length:', length, 'Qty:', qty);

    // Verify the length exists in prices
    if (!product.prices[length]) {
      console.error('Length not found:', length, 'Available:', Object.keys(product.prices));
      toast('Please select a valid length from the dropdown', true);
      return;
    }

    if (qty < 1) {
      toast('Please select a quantity of at least 1', true);
      return;
    }

    const key = `${productId}__${length}`;
    const cart = getCart();

    if (!cart[key]) {
      cart[key] = {
        productId,
        length,
        qty: 0,
        price: product.prices[length]
      };
    }

    cart[key].qty += parseInt(qty, 10);
    console.log('Item added to cart with key:', key);
    setCart(cart);
    toast(`✓ ${product.name} ${length} added to cart`);
  }

  function updateCartQty(key, qty) {
    const cart = getCart();
    if (!cart[key]) return;

    qty = parseInt(qty, 10);
    if (qty <= 0) {
      delete cart[key];
    } else {
      cart[key].qty = qty;
    }

    setCart(cart);
  }

  function removeFromCart(key) {
    console.log('removeFromCart called with key:', key);
    console.log('Current cart keys:', Object.keys(getCart()));
    
    // Ensure the key has the quote mark if it's missing
    if (!key.includes('"')) {
      key = key.replace(/__([0-9]+)$/, '__$1"');
    }
    
    console.log('Normalized key:', key);
    
    const cart = getCart();
    
    if (cart[key]) {
      const product = PRODUCTS.find(p => p.id === cart[key].productId);
      delete cart[key];
      console.log('Item deleted successfully');
      setCart(cart);
      toast(`${product ? product.name : 'Item'} removed from cart`);
      return true;
    } else {
      console.error('Key not found in cart:', key);
      console.log('Available keys:', Object.keys(cart));
      toast('Error removing item', true);
      return false;
    }
  }

  function clearCart() {
    try {
      localStorage.removeItem(CART_KEY);
      updateCartCount();
      renderMiniCart();
    } catch (e) {
      console.warn('Clear cart error:', e);
    }
  }

  function updateCartCount() {
    const el = qs('#cart-count');
    if (!el) return;

    const cart = getCart();
    const count = Object.values(cart).reduce((sum, item) => sum + (item.qty || 0), 0);
    el.textContent = count || 0;
    el.style.display = count > 0 ? 'inline-flex' : 'none';
  }

  function calculateCartTotals() {
    const cart = getCart();
    let subtotal = 0;
    let itemCount = 0;

    Object.values(cart).forEach(item => {
      const lineTotal = item.price * item.qty;
      subtotal += lineTotal;
      itemCount += item.qty;
    });

    return { subtotal, itemCount };
  }

  /* ========== SHOP RENDERING ========== */
  function renderShop() {
    const productsEl = qs('#products');
    if (!productsEl) return;

    productsEl.innerHTML = '';

    PRODUCTS.forEach(p => {
      const card = document.createElement('article');
      card.className = 'product-card';
      card.innerHTML = `
        <div class="product-image" style="background-image:url('${safeHTML(p.image)}')"></div>
        <div class="product-info">
          <h3 class="product-name">${safeHTML(p.name)}</h3>
          <p class="product-desc">${safeHTML(p.description)}</p>
          <p class="product-price">From ${formatCurrency(Math.min(...Object.values(p.prices)))}</p>
          <button class="btn buy-now" data-id="${p.id}">Buy Now</button>
        </div>
      `;
      productsEl.appendChild(card);
    });

    qsa('.buy-now').forEach(btn => {
      btn.addEventListener('click', e => {
        e.preventDefault();
        openModal(e.currentTarget.dataset.id);
      });
    });
  }

  /* ========== PRODUCT MODAL ========== */
  function openModal(productId) {
    const product = PRODUCTS.find(p => p.id === productId);
    if (!product) {
      toast('Product not found', true);
      return;
    }

    // Create modal root if it doesn't exist
    let root = qs('#modal-root');
    if (!root) {
      root = document.createElement('div');
      root.id = 'modal-root';
      document.body.appendChild(root);
    }

    // Clear previous modal
    root.innerHTML = '';

    // Set root styles (no background overlay)
    root.style.cssText = `
      position: fixed;
      top: 0;
      left: 0;
      right: 0;
      bottom: 0;
      display: flex;
      justify-content: center;
      align-items: center;
      z-index: 999;
      padding: 1rem;
    `;

    const modal = document.createElement('div');
    modal.style.cssText = `
      background: #fff;
      padding: 1.5rem;
      border-radius: 12px;
      width: 100%;
      max-width: 500px;
      max-height: 90vh;
      overflow-y: auto;
      box-shadow: 0 20px 50px rgba(0,0,0,0.15);
    `;

    const defaultLength = product.lengths[0];
    const defaultPrice = product.prices[defaultLength];

    // Build the options with proper escaping
    const optionsHTML = product.lengths.map(l => {
      return `<option value="${safeHTML(l)}">${safeHTML(l)} — ${formatCurrency(product.prices[l])}</option>`;
    }).join('');

    modal.innerHTML = `
      <button id="modal-close" style="float:right;font-size:24px;border:none;background:none;cursor:pointer;padding:0;color:#999">&times;</button>
      <h2 style="margin-top:0;clear:both">${safeHTML(product.name)}</h2>
      <img src="${safeHTML(product.image)}" alt="${safeHTML(product.name)}" style="width:100%;border-radius:8px;margin-bottom:1rem">
      <p style="color:#666">${safeHTML(product.description)}</p>

      <div style="margin:1rem 0">
        <label for="modal-length" style="display:block;font-weight:600;margin-bottom:.5rem">Length</label>
        <select id="modal-length" style="width:100%;padding:.6rem;border-radius:8px;border:1px solid rgba(0,0,0,0.1);font-size:1rem">
          <option value="">Select a length</option>
          ${optionsHTML}
        </select>
      </div>

      <div style="margin:1rem 0">
        <label for="modal-qty" style="display:block;font-weight:600;margin-bottom:.5rem">Quantity</label>
        <input id="modal-qty" type="number" min="1" value="1" style="width:100%;padding:.6rem;border-radius:8px;border:1px solid rgba(0,0,0,0.1);font-size:1rem">
      </div>

      <p id="modal-price" style="font-weight:700;color:#B76E79;font-size:1.1rem">Price: Select a length</p>

      <div style="display:flex;gap:.8rem;margin-top:1.5rem;flex-wrap:wrap">
        <button id="modal-add" class="btn" style="flex:1">Add to Cart</button>
        <button id="modal-buy" class="btn" style="flex:1">Buy via WhatsApp</button>
      </div>
    `;

    root.appendChild(modal);
    document.body.style.overflow = 'hidden';

    const closeModal = () => {
      root.innerHTML = '';
      document.body.style.overflow = '';
    };

    // Close button
    qs('#modal-close').addEventListener('click', closeModal);

    // Close on Escape key
    const handleEscape = (e) => {
      if (e.key === 'Escape') {
        closeModal();
        document.removeEventListener('keydown', handleEscape);
      }
    };
    document.addEventListener('keydown', handleEscape);

    // Handle modal interactions
    const lengthSelect = qs('#modal-length');
    const qtyInput = qs('#modal-qty');
    const priceDisplay = qs('#modal-price');

    function updatePrice() {
      const length = lengthSelect.value;
      if (!length) {
        priceDisplay.textContent = `Price: Select a length`;
        return;
      }
      const qty = Math.max(1, parseInt(qtyInput.value, 10) || 1);
      const totalPrice = product.prices[length] * qty;
      priceDisplay.textContent = `Price: ${formatCurrency(totalPrice)}`;
    }

    lengthSelect.addEventListener('change', updatePrice);
    qtyInput.addEventListener('input', updatePrice);

    // Add to cart
    qs('#modal-add').addEventListener('click', () => {
      let length = lengthSelect.value;
      const qty = Math.max(1, parseInt(qtyInput.value, 10) || 1);

      if (!length) {
        toast('Please select a length from the dropdown', true);
        lengthSelect.focus();
        return;
      }

      // Ensure the quote mark is included
      if (!length.includes('"')) {
        length = length + '"';
      }

      addToCart(product.id, length, qty);
      
      // Reset for next item
      lengthSelect.value = '';
      qtyInput.value = '1';
      updatePrice();
    });

    // Buy via WhatsApp
    qs('#modal-buy').addEventListener('click', () => {
      let length = lengthSelect.value;
      const qty = Math.max(1, parseInt(qtyInput.value, 10) || 1);

      if (!length) {
        toast('Please select a length from the dropdown', true);
        lengthSelect.focus();
        return;
      }

      // Ensure the quote mark is included
      if (!length.includes('"')) {
        length = length + '"';
      }

      const totalPrice = product.prices[length] * qty;

      const message = `Hello B Hair, I'd like to order the following:\n\n- ${qty}x ${product.name} ${length}\nPrice per unit: ${formatCurrency(product.prices[length])}\nSubtotal: ${formatCurrency(totalPrice)}\n\nPlease confirm availability and payment details.`;
      const waUrl = `https://wa.me/${OWNER_WHATSAPP_NUMBER}?text=${encodeURIComponent(message)}`;
      window.open(waUrl, '_blank');
      closeModal();
    });
  }

  /* ========== MINI CART / CART PAGE ========== */
  function renderMiniCart() {
    const cartEl = qs('#mini-cart');
    const cartArea = qs('#cart-area');
    const cartContainer = cartEl || cartArea;

    if (!cartContainer) {
      console.error('Cart container not found');
      return;
    }

    cartContainer.innerHTML = '';

    const cart = getCart();
    const keys = Object.keys(cart);

    if (!keys.length) {
      cartContainer.innerHTML = '<div class="empty-cart-message"><p>Your cart is empty.</p><a href="shop.html" class="btn btn-primary">Continue Shopping</a></div>';
      return;
    }

    let subtotal = 0;
    const itemsList = document.createElement('div');
    itemsList.style.cssText = 'display:flex;flex-direction:column;gap:0';
    itemsList.id = 'cart-items-list';

    keys.forEach((key, index) => {
      const item = cart[key];
      const product = PRODUCTS.find(p => p.id === item.productId);
      if (!product) return;

      const lineTotal = item.price * item.qty;
      subtotal += lineTotal;

      const itemRow = document.createElement('div');
      itemRow.className = 'cart-item-row';
      itemRow.id = `cart-item-${index}`;
      // Store the FULL key (with quote mark) in the data attribute
      itemRow.innerHTML = `
        <img src="${safeHTML(product.image)}" alt="${safeHTML(product.name)}" class="cart-item-image">
        <div class="cart-item-details">
          <div class="cart-item-name">${safeHTML(product.name)}</div>
          <div class="cart-item-meta">Length: ${safeHTML(item.length)} • ${formatCurrency(item.price)} per unit</div>
          <div class="cart-item-controls">
            <input type="number" class="cart-qty-input" data-key="${safeHTML(key)}" value="${item.qty}" min="1">
            <button type="button" class="cart-remove-btn" data-cart-key="${safeHTML(key)}">Remove</button>
          </div>
        </div>
        <div class="cart-item-total">${formatCurrency(lineTotal)}</div>
      `;
      itemsList.appendChild(itemRow);
    });

    cartContainer.appendChild(itemsList);

    // Subtotal section
    const subtotalDiv = document.createElement('div');
    subtotalDiv.className = 'cart-subtotal';
    subtotalDiv.innerHTML = `
      <span>Subtotal (${keys.length} item${keys.length !== 1 ? 's' : ''})</span>
      <span>${formatCurrency(subtotal)}</span>
    `;
    cartContainer.appendChild(subtotalDiv);

    // Total section
    const totalDiv = document.createElement('div');
    totalDiv.style.cssText = 'display:flex;justify-content:space-between;align-items:center;margin-top:.5rem;padding:1rem 0;border-top:2px solid var(--accent);font-weight:700;font-size:1.1rem;color:var(--accent)';
    totalDiv.innerHTML = `
      <span>Total Amount Due</span>
      <span>${formatCurrency(subtotal)}</span>
    `;
    cartContainer.appendChild(totalDiv);

    // Action buttons
    const actionsDiv = document.createElement('div');
    actionsDiv.className = 'cart-actions';
    actionsDiv.innerHTML = `
      <a href="shop.html" class="btn btn-ghost">Continue Shopping</a>
      <button type="button" id="checkout-whatsapp" class="btn btn-primary">Checkout via WhatsApp</button>
    `;
    cartContainer.appendChild(actionsDiv);

    // ===== EVENT LISTENERS =====
    // Listen for quantity changes
    const qtyInputs = cartContainer.querySelectorAll('.cart-qty-input');
    qtyInputs.forEach(input => {
      input.addEventListener('change', (e) => {
        const key = e.target.dataset.key;
        const qty = parseInt(e.target.value, 10);
        console.log('Qty changed for key:', key, 'New qty:', qty);
        updateCartQty(key, qty);
        renderMiniCart();
      });
    });

    // Listen for remove button clicks
    const removeButtons = cartContainer.querySelectorAll('.cart-remove-btn');
    console.log('Found remove buttons:', removeButtons.length);
    
    removeButtons.forEach((btn, idx) => {
      btn.addEventListener('click', (e) => {
        e.preventDefault();
        e.stopPropagation();
        const key = e.target.getAttribute('data-cart-key');
        console.log('Remove clicked for button', idx, 'with key:', key);
        removeFromCart(key);
      });
    });

    // Checkout button listener
    const checkoutBtn = cartContainer.querySelector('#checkout-whatsapp');
    if (checkoutBtn) {
      checkoutBtn.addEventListener('click', (e) => {
        e.preventDefault();
        const message = buildCheckoutMessage();
        const waUrl = `https://wa.me/${OWNER_WHATSAPP_NUMBER}?text=${encodeURIComponent(message)}`;
        window.open(waUrl, '_blank');
      });
    }
  }

  function buildCheckoutMessage() {
    const cart = getCart();
    const keys = Object.keys(cart);

    if (!keys.length) {
      return 'Hello B Hair, I would like to place an order.';
    }

    const lines = ['*B HAIR ORDER REQUEST*\n'];
    lines.push('Thank you for choosing B Hair!\n');
    lines.push('*Items Ordered:*');

    let subtotal = 0;
    keys.forEach((key, index) => {
      const item = cart[key];
      const product = PRODUCTS.find(p => p.id === item.productId);
      if (!product) return;

      const lineTotal = item.price * item.qty;
      subtotal += lineTotal;

      lines.push(`\n${index + 1}. ${product.name}`);
      lines.push(`   Length: ${item.length}`);
      lines.push(`   Unit Price: ${formatCurrency(item.price)}`);
      lines.push(`   Quantity: ${item.qty}`);
      lines.push(`   Line Total: ${formatCurrency(lineTotal)}`);
    });

    lines.push('\n' + '—'.repeat(40));
    lines.push(`\n*SUBTOTAL: ${formatCurrency(subtotal)}*`);
    lines.push(`*TOTAL AMOUNT DUE: ${formatCurrency(subtotal)}*\n`);
    lines.push('—'.repeat(40));
    lines.push('\nPlease confirm:');
    lines.push('• Product availability');
    lines.push('• Delivery location');
    lines.push('• Payment method and details\n');
    lines.push('We look forward to serving you!');

    return lines.join('\n');
  }

  /* ========== TOAST NOTIFICATIONS ========== */
  function toast(message, isError = false) {
    const toastEl = document.createElement('div');
    toastEl.textContent = message;
    toastEl.style.cssText = `
      position: fixed;
      bottom: 20px;
      left: 50%;
      transform: translateX(-50%);
      background: ${isError ? '#ffecec' : '#eefaf1'};
      color: ${isError ? '#900' : '#075'};
      padding: 0.75rem 1rem;
      border-radius: 8px;
      box-shadow: 0 8px 20px rgba(0,0,0,0.1);
      z-index: 2000;
      animation: slideUp 300ms ease-out;
      font-weight: 500;
    `;

    document.body.appendChild(toastEl);

    setTimeout(() => {
      toastEl.style.animation = 'slideDown 300ms ease-out';
      setTimeout(() => toastEl.remove(), 300);
    }, 2500);
  }

  // Add animation styles if not already present
  if (!qs('style[data-toast]')) {
    const style = document.createElement('style');
    style.setAttribute('data-toast', 'true');
    style.textContent = `
      @keyframes slideUp { from { transform: translateX(-50%) translateY(100px); opacity: 0; } to { transform: translateX(-50%) translateY(0); opacity: 1; } }
      @keyframes slideDown { from { transform: translateX(-50%) translateY(0); opacity: 1; } to { transform: translateX(-50%) translateY(100px); opacity: 0; } }
    `;
    document.head.appendChild(style);
  }

  /* ========== INITIALIZATION ========== */
  document.addEventListener('DOMContentLoaded', () => {
    console.log('DOM loaded, initializing app');
    updateCartCount();

    // Render shop if on shop page
    if (qs('#products')) {
      console.log('Shop page detected, rendering products');
      renderShop();
    }

    // Render cart if on cart page
    if (qs('#cart-area')) {
      console.log('Cart page detected, rendering cart');
      renderMiniCart();
    }

    // Render mini cart if on home/index
    if (qs('#mini-cart')) {
      console.log('Mini cart detected, rendering');
      renderMiniCart();
    }

    // Wire up nav toggle
    const navToggle = qs('#nav-toggle');
    const mainNav = qs('.main-nav');
    if (navToggle && mainNav) {
      navToggle.addEventListener('click', () => {
        mainNav.classList.toggle('open');
        navToggle.setAttribute('aria-expanded', mainNav.classList.contains('open'));
      });
    }

    // Wire up scroll to top
    const scrollTopBtn = qs('#back-to-top');
    if (scrollTopBtn) {
      window.addEventListener('scroll', () => {
        scrollTopBtn.style.display = window.scrollY > 400 ? 'block' : 'none';
      });
      scrollTopBtn.addEventListener('click', () => {
        window.scrollTo({ top: 0, behavior: 'smooth' });
      });
    }
  });

  // Expose for debugging
  window.BHair = { PRODUCTS, getCart, addToCart, clearCart, removeFromCart, buildCheckoutMessage, calculateCartTotals };
})();