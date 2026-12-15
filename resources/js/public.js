// Hero slider: crossfade between .hero-slide images using each slide's data-duration (ms).
(function(){
  function startSlider(){
    const slides = Array.from(document.querySelectorAll('.hero-slider .hero-slide'));
    if (slides.length === 0) return;
    slides.forEach((s, idx) => s.classList.toggle('is-active', idx === 0));
    if (slides.length < 2) return;
    let i = 0;
    function next(){
      const current = slides[i];
      i = (i + 1) % slides.length;
      const incoming = slides[i];
      current.classList.remove('is-active');
      incoming.classList.add('is-active');
      const dur = parseInt(incoming.dataset.duration, 10) || 5000;
      setTimeout(next, dur);
    }
    const first = parseInt(slides[0].dataset.duration, 10) || 5000;
    setTimeout(next, first);
  }
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', startSlider);
  } else {
    startSlider();
  }
})();

// Mobile menu + notice filter (from the kit).
(function(){
  const menu = document.querySelector('.menu');
  const nav = document.querySelector('#mainnav');
  if (menu && nav) {
    function setMenu(open) {
      menu.setAttribute('aria-expanded', String(open));
      menu.setAttribute('aria-label', open ? 'Close navigation' : 'Open navigation');
      menu.classList.toggle('is-open', open);
      nav.classList.toggle('open', open);
      document.body.classList.toggle('nav-open', open);
    }
    menu.addEventListener('click', () => setMenu(menu.getAttribute('aria-expanded') !== 'true'));
    document.addEventListener('keydown', event => {
      if (event.key === 'Escape' && nav.classList.contains('open')) {
        setMenu(false);
        menu.focus();
      }
    });
  }

  const query = document.querySelector('#query');
  if (query) {
    const kind = document.querySelector('#kind');
    const rows = [...document.querySelectorAll('.notice')];
    function filter() {
      const term = query.value.trim().toLowerCase();
      let count = 0;
      for (const row of rows) {
        row.hidden = !row.textContent.toLowerCase().includes(term) || Boolean(kind && kind.value && kind.value !== row.dataset.kind);
        if (!row.hidden) count++;
      }
      const c = document.querySelector('#count');
      if (c) c.textContent = count + (count === 1 ? ' notice' : ' notices');
      const e = document.querySelector('#empty');
      if (e) e.hidden = count > 0;
    }
    query.addEventListener('input', filter);
    if (kind) kind.addEventListener('change', filter);
  }
})();

// Dropdown nav: click toggles .is-open on the parent li (for mobile + touch).
// CSS :hover and :focus-within handle desktop. ESC closes the open dropdown.
(function(){
  const triggers = document.querySelectorAll('#mainnav .nav-trigger');
  if (!triggers.length) return;

  function closeAll(except){
    document.querySelectorAll('#mainnav .is-open').forEach(li => {
      if (li === except) return;
      li.classList.remove('is-open');
      const t = li.querySelector(':scope > .nav-trigger');
      if (t) t.setAttribute('aria-expanded', 'false');
    });
  }

  triggers.forEach(trigger => {
    trigger.addEventListener('click', (e) => {
      e.preventDefault();
      e.stopPropagation();
      const li = trigger.parentElement;
      const willOpen = !li.classList.contains('is-open');
      closeAll(willOpen ? li : null);
      li.classList.toggle('is-open', willOpen);
      trigger.setAttribute('aria-expanded', String(willOpen));
    });
  });

  // Outside click → close everything.
  document.addEventListener('click', (e) => {
    if (!e.target.closest('#mainnav')) closeAll(null);
  });

  // ESC → close everything.
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') closeAll(null);
  });
})();

// Reveal-on-scroll: fade/slide elements in as they enter the viewport.
// Auto-marks sensible defaults (sections, article cards, grids, headings)
// so individual blades don't need to carry a class.
(function () {
    if (typeof window === 'undefined') return;
    if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    if (!('IntersectionObserver' in window)) return;

    const AUTO = [
        '.frame > section',
        '.frame > aside',
        '.occ-block',
        '.occ-hero',
        '.occ-cards',
        '.occ-hq-grid',
        '.occ-pipeline',
        '.syl-cards',
        '.syl-rules',
        '.contact-grid',
        '.history-body',
        '.history-honours',
        '.history-timeline ol',
        '.about-hero',
        '.about-pillars',
        '.alerts-split',
        '.refund-split',
        '.update-strip',
        '.notice-list',
        '.feature-inner',
        '.overview > section',
        '.product-grid',
        '.quicks',
        '.page-doc-body',
        '.page-doc-glance',
    ];

    const seen = new WeakSet();

    function mark(el, kind) {
        if (seen.has(el)) return;
        seen.add(el);
        el.classList.add(kind);
    }

    AUTO.forEach((sel) => {
        document.querySelectorAll(sel).forEach((el) => mark(el, 'reveal-up'));
    });

    // Stagger grids so items reveal in sequence.
    [
        '.occ-cards', '.occ-hq-grid', '.syl-cards',
        '.contact-grid', '.alerts-split', '.refund-split',
        '.about-pillars', '.feature-inner', '.history-timeline ol',
        '.quicks', '.product-why', '.product-reviews-grid',
    ].forEach((sel) => {
        document.querySelectorAll(sel).forEach((el) => el.classList.add('reveal-stagger'));
    });

    const io = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                entry.target.classList.add('is-revealed');
                io.unobserve(entry.target);
            }
        });
    }, { rootMargin: '0px 0px -8% 0px', threshold: 0.08 });

    document.querySelectorAll('.reveal-up, .reveal-fade').forEach((el) => io.observe(el));
})();

// Contact-page topic tabs: WAI-ARIA tablist with arrow-key navigation.
// Each tab carries data-topic; the single tabpanel reads the matching
// data-topic-<name> attribute and swaps its text content.
(function(){
  const tablist = document.querySelector('.contact-tabs[role="tablist"]');
  const panel = document.getElementById('contact-topic-panel');
  if (!tablist || !panel) return;

  const tabs = Array.from(tablist.querySelectorAll('[role="tab"]'));

  function activate(tab) {
    tabs.forEach(t => {
      const active = t === tab;
      t.setAttribute('aria-selected', String(active));
      t.setAttribute('tabindex', active ? '0' : '-1');
    });
    const topic = tab.dataset.topic;
    const next = panel.getAttribute('data-topic-' + topic);
    if (next) panel.textContent = next;
    panel.setAttribute('aria-labelledby', tab.id);
  }

  tabs.forEach(tab => {
    tab.addEventListener('click', () => { activate(tab); tab.focus(); });
    tab.addEventListener('keydown', (e) => {
      const i = tabs.indexOf(tab);
      let next = null;
      if (e.key === 'ArrowRight') next = tabs[(i + 1) % tabs.length];
      else if (e.key === 'ArrowLeft') next = tabs[(i - 1 + tabs.length) % tabs.length];
      else if (e.key === 'Home') next = tabs[0];
      else if (e.key === 'End') next = tabs[tabs.length - 1];
      if (next) { e.preventDefault(); activate(next); next.focus(); }
    });
  });
})();

// OTP block: resend cooldown countdown timer.
// The server flashes otp_retry_after (seconds). The blade sets it on
// [data-otp-block] and we count down, disabling both send buttons until 0.
(function(){
  const blocks = document.querySelectorAll('[data-otp-block]');
  blocks.forEach(block => {
    const initial = parseInt(block.dataset.otpRetryAfter || '0', 10);
    if (!initial || initial <= 0) return;
    const sendBtns = block.querySelectorAll('.otp-send-btn');
    const countdown = block.querySelector('[data-otp-countdown]');
    const timer = block.querySelector('[data-otp-timer]');
    if (!countdown || !timer) return;

    let remaining = initial;
    countdown.hidden = false;
    sendBtns.forEach(b => b.disabled = true);
    timer.textContent = remaining;

    const iv = setInterval(() => {
      remaining--;
      if (remaining <= 0) {
        clearInterval(iv);
        sendBtns.forEach(b => b.disabled = false);
        countdown.hidden = true;
        return;
      }
      timer.textContent = remaining;
    }, 1000);
  });
})();
