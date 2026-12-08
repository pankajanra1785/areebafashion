document.addEventListener('DOMContentLoaded', () => {
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];

  // Header scroll
  const header = $('.site-header');
  const onScroll = () => header?.classList.toggle('scrolled', window.scrollY > 20);
  window.addEventListener('scroll', onScroll, { passive: true });
  onScroll();

  // Reveal on scroll — use low threshold so tall product grids show immediately
  const revealEls = $$('.reveal, .stagger, .promo-split, .brand-moment');
  const markIn = (el) => {
    el.classList.add('in');
  };
  const io = new IntersectionObserver((entries) => {
    entries.forEach((e) => {
      if (e.isIntersecting || e.intersectionRatio > 0) {
        markIn(e.target);
        io.unobserve(e.target);
      }
    });
  }, { threshold: 0, rootMargin: '80px 0px' });

  revealEls.forEach((el) => {
    const rect = el.getBoundingClientRect();
    const vh = window.innerHeight || document.documentElement.clientHeight;
    // Already on screen (or just below) → show now, don't wait for scroll
    if (rect.top < vh + 80 && rect.bottom > -40) {
      markIn(el);
    } else {
      io.observe(el);
    }
  });

  // Safety: never leave shop/product cards invisible
  requestAnimationFrame(() => {
    $$('.product-grid.stagger:not(.in), .shop-grid.stagger:not(.in), .cat-grid.stagger:not(.in)').forEach((el) => {
      const rect = el.getBoundingClientRect();
      const vh = window.innerHeight || document.documentElement.clientHeight;
      if (rect.top < vh + 120) markIn(el);
    });
  });
  setTimeout(() => {
    $$('.stagger:not(.in)').forEach((el) => {
      const rect = el.getBoundingClientRect();
      const vh = window.innerHeight || document.documentElement.clientHeight;
      if (rect.top < vh + 200) markIn(el);
    });
  }, 200);

  // Mobile drawer
  const drawer = $('#drawer');
  const backdrop = $('#drawerBackdrop');
  const openDrawer = () => { drawer?.classList.add('open'); backdrop?.classList.add('open'); document.body.style.overflow = 'hidden'; };
  const closeDrawer = () => { drawer?.classList.remove('open'); backdrop?.classList.remove('open'); document.body.style.overflow = ''; };
  $('#menuToggle')?.addEventListener('click', openDrawer);
  $('#drawerClose')?.addEventListener('click', closeDrawer);
  backdrop?.addEventListener('click', closeDrawer);

  // Search overlay
  const searchOv = $('#searchOverlay');
  const openSearch = () => { searchOv?.classList.add('open'); setTimeout(() => $('#searchInput')?.focus(), 50); };
  const closeSearch = () => searchOv?.classList.remove('open');
  $$('[data-open-search]').forEach((b) => b.addEventListener('click', (e) => { e.preventDefault(); openSearch(); }));
  $('#searchClose')?.addEventListener('click', closeSearch);
  searchOv?.addEventListener('click', (e) => { if (e.target === searchOv) closeSearch(); });

  // Mini cart drawer
  const cartDrawer = $('#cartDrawer');
  const cartBack = $('#cartBackdrop');
  const openCart = () => { cartDrawer?.classList.add('open'); cartBack?.classList.add('open'); document.body.style.overflow = 'hidden'; };
  const closeCart = () => { cartDrawer?.classList.remove('open'); cartBack?.classList.remove('open'); document.body.style.overflow = ''; };
  $$('[data-open-cart]').forEach((b) => b.addEventListener('click', (e) => { e.preventDefault(); openCart(); }));
  $('#cartClose')?.addEventListener('click', closeCart);
  cartBack?.addEventListener('click', closeCart);

  // Hero slider
  const hero = $('[data-hero]');
  if (hero) {
    const slides = $$('[data-hero-slide]', hero);
    const dots = $$('[data-hero-dot]', hero);
    let idx = 0;
    let timer = null;
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    const show = (i) => {
      idx = (i + slides.length) % slides.length;
      slides.forEach((s, n) => {
        const on = n === idx;
        s.classList.toggle('is-active', on);
        s.setAttribute('aria-hidden', on ? 'false' : 'true');
      });
      dots.forEach((d, n) => {
        const on = n === idx;
        d.classList.toggle('is-active', on);
        d.setAttribute('aria-selected', on ? 'true' : 'false');
      });
    };

    const next = () => show(idx + 1);
    const prev = () => show(idx - 1);
    const start = () => {
      if (reduceMotion || slides.length < 2) return;
      stop();
      timer = setInterval(next, 5500);
    };
    const stop = () => { if (timer) clearInterval(timer); timer = null; };

    dots.forEach((d, i) => d.addEventListener('click', () => { show(i); start(); }));
    $('[data-hero-next]', hero)?.addEventListener('click', () => { next(); start(); });
    $('[data-hero-prev]', hero)?.addEventListener('click', () => { prev(); start(); });

    let touchX = 0;
    hero.addEventListener('touchstart', (e) => { touchX = e.changedTouches[0].screenX; stop(); }, { passive: true });
    hero.addEventListener('touchend', (e) => {
      const dx = e.changedTouches[0].screenX - touchX;
      if (Math.abs(dx) > 40) (dx < 0 ? next() : prev());
      start();
    }, { passive: true });

    hero.addEventListener('mouseenter', stop);
    hero.addEventListener('mouseleave', start);
    show(0);
    start();
  }

  // Qty steppers
  $$('[data-qty]').forEach((wrap) => {
    const input = wrap.querySelector('input');
    wrap.querySelector('[data-minus]')?.addEventListener('click', () => {
      input.value = Math.max(1, parseInt(input.value || '1', 10) - 1);
    });
    wrap.querySelector('[data-plus]')?.addEventListener('click', () => {
      input.value = parseInt(input.value || '1', 10) + 1;
    });
  });

  // PDP gallery
  const mainImg = $('#pdpMainImg');
  $$('[data-gallery-thumb]').forEach((btn) => {
    btn.addEventListener('click', () => {
      $$('[data-gallery-thumb]').forEach((b) => b.classList.remove('active'));
      btn.classList.add('active');
      if (mainImg) mainImg.src = btn.dataset.src;
    });
  });

  // Top offer ticker (one line blink/rotate)
  const ticker = $('[data-top-ticker]');
  if (ticker) {
    const items = $$('.top-ticker-item', ticker);
    let ti = 0;
    if (items.length > 1) {
      setInterval(() => {
        items[ti].classList.remove('is-active');
        items[ti].setAttribute('aria-hidden', 'true');
        items[ti].setAttribute('tabindex', '-1');
        ti = (ti + 1) % items.length;
        items[ti].classList.add('is-active');
        items[ti].removeAttribute('aria-hidden');
        items[ti].removeAttribute('tabindex');
      }, 3200);
    }
  }

  // Countdown (customer top bar)
  const cd = $('#saleCountdown');
  if (cd && cd.dataset.ends) {
    const end = new Date(cd.dataset.ends).getTime();
    const dEl = cd.querySelector('[data-cd="d"]');
    const hEl = cd.querySelector('[data-cd="h"]');
    const mEl = cd.querySelector('[data-cd="m"]');
    const sEl = cd.querySelector('[data-cd="s"]');
    const tick = () => {
      const diff = Math.max(0, end - Date.now());
      const d = Math.floor(diff / 86400000);
      const h = Math.floor((diff % 86400000) / 3600000);
      const m = Math.floor((diff % 3600000) / 60000);
      const s = Math.floor((diff % 60000) / 1000);
      if (dEl && hEl && mEl && sEl) {
        dEl.textContent = String(d);
        hEl.textContent = String(h).padStart(2, '0');
        mEl.textContent = String(m).padStart(2, '0');
        sEl.textContent = String(s).padStart(2, '0');
      } else {
        cd.innerHTML = `<b>${d}</b>d <b>${String(h).padStart(2,'0')}</b>:<b>${String(m).padStart(2,'0')}</b>:<b>${String(s).padStart(2,'0')}</b>`;
      }
    };
    tick();
    setInterval(tick, 1000);
  }

  // Toast
  window.showToast = (msg) => {
    let t = $('#toast');
    if (!t) {
      t = document.createElement('div');
      t.id = 'toast';
      t.className = 'toast';
      document.body.appendChild(t);
    }
    t.textContent = msg;
    t.classList.add('show');
    setTimeout(() => t.classList.remove('show'), 2200);
  };

  // Quick view
  const openQuickView = async (id) => {
    const modal = $('#quickViewModal');
    const body = $('#quickViewBody');
    if (!modal || !body) return;
    body.innerHTML = '<p class="qv-empty">Loading…</p>';
    modal.classList.add('open');
    document.body.classList.add('qv-open');
    try {
      const res = await fetch((window.BASE_URL || '') + '/index.php?route=quick-view&id=' + id);
      body.innerHTML = await res.text();
    } catch {
      body.innerHTML = '<p class="qv-empty">Could not load.</p>';
    }
  };
  const closeQuickView = () => {
    $('#quickViewModal')?.classList.remove('open');
    document.body.classList.remove('qv-open');
  };
  $$('[data-quick-view]').forEach((btn) => {
    btn.addEventListener('click', (e) => {
      e.preventDefault();
      e.stopPropagation();
      openQuickView(btn.dataset.quickView);
    });
  });
  $('#quickViewClose')?.addEventListener('click', closeQuickView);
  $('#quickViewModal')?.addEventListener('click', (e) => {
    if (e.target.id === 'quickViewModal') closeQuickView();
  });
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') closeQuickView();
  });

  // Size guide modal
  $$('[data-size-guide]').forEach((b) => b.addEventListener('click', (e) => {
    e.preventDefault();
    $('#sizeGuideModal')?.classList.add('open');
  }));
  $('#sizeGuideClose')?.addEventListener('click', () => $('#sizeGuideModal')?.classList.remove('open'));

  // Shop filter sheet (mobile)
  const filterSheet = $('#filterSheet');
  const openFilters = () => {
    if (!filterSheet) return;
    filterSheet.classList.add('open');
    filterSheet.setAttribute('aria-hidden', 'false');
    document.body.style.overflow = 'hidden';
  };
  const closeFilters = () => {
    if (!filterSheet) return;
    filterSheet.classList.remove('open');
    filterSheet.setAttribute('aria-hidden', 'true');
    document.body.style.overflow = '';
  };
  $$('[data-open-filters]').forEach((b) => b.addEventListener('click', openFilters));
  $$('[data-close-filters]').forEach((b) => b.addEventListener('click', closeFilters));
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && filterSheet?.classList.contains('open')) closeFilters();
  });

  // PDP pay mode + sticky mobile CTA
  const pdpPay = window.PDP_PAY;
  if (pdpPay) {
    const priceEl = $('#pdpPriceDisplay');
    const mobilePrice = $('#pdpMobilePrice');
    const prefer = $('#preferPayment');
    const buyBtn = $('#pdpBuyNow');
    const setMode = (mode) => {
      $$('[data-pay-mode]').forEach((b) => b.classList.toggle('on', b.dataset.payMode === mode));
      if (prefer) prefer.value = mode === 'online' ? 'razorpay' : 'cod';
      if (mode === 'online') {
        if (priceEl) priceEl.textContent = pdpPay.onlineLabel;
        if (mobilePrice) mobilePrice.textContent = pdpPay.onlineLabel;
        if (buyBtn) {
          buyBtn.querySelector('.btn-main-text').textContent = 'Buy Now · Pay Online';
          buyBtn.querySelector('.btn-sub-text').textContent = `Get it for ${pdpPay.onlineLabel} · Save ${pdpPay.onlineSave}`;
        }
      } else {
        if (priceEl) priceEl.textContent = pdpPay.codLabel;
        if (mobilePrice) mobilePrice.textContent = pdpPay.codLabel;
        if (buyBtn) {
          buyBtn.querySelector('.btn-main-text').textContent = 'Buy Now · Cash on Delivery';
          buyBtn.querySelector('.btn-sub-text').textContent = `Pay ${pdpPay.codLabel} on delivery`;
        }
      }
    };
    $$('[data-pay-mode]').forEach((b) => b.addEventListener('click', () => setMode(b.dataset.payMode)));

    const bar = $('#pdpMobileBar');
    const form = $('#pdpForm');
    if (bar && form) {
      bar.hidden = false;
      const ioBar = new IntersectionObserver((entries) => {
        const visible = entries[0]?.isIntersecting;
        bar.classList.toggle('show', !visible);
      }, { threshold: 0.15 });
      ioBar.observe(form);
    }
  }

  // Copy tracking
  $$('[data-copy]').forEach((b) => b.addEventListener('click', async () => {
    try {
      await navigator.clipboard.writeText(b.dataset.copy);
      window.showToast?.('Copied!');
    } catch {}
  }));
});
