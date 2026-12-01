import Alpine from 'alpinejs';
// Set window global references for flexibility in inline scripts if needed
window.Alpine = Alpine;

// Handle image fallbacks without inline event attributes so CSP and audits stay clean.
document.addEventListener('error', (event) => {
  const image = event.target;
  if (!(image instanceof HTMLImageElement)) return;

  const fallback = image.dataset.fallbackSrc;
  if (fallback && image.src !== fallback) {
    delete image.dataset.fallbackSrc;
    image.src = fallback;
    return;
  }

  if (image.dataset.errorAction === 'hide-show-next') {
    image.hidden = true;
    if (image.nextElementSibling) image.nextElementSibling.style.display = 'block';
  }
}, true);

// Shared, accessible behavior for every desktop dropdown and mega menu.
Alpine.data('hacoledNavMenu', (menuId, closeDelay = 180) => ({
  menuId,
  open: false,
  closeTimer: null,
  otherMenuHandler: null,

  init() {
    this.otherMenuHandler = (event) => {
      if (event.detail?.id !== this.menuId) this.closeMenu(false);
    };
    window.addEventListener('hacoled:menu-open', this.otherMenuHandler);
  },

  destroy() {
    window.removeEventListener('hacoled:menu-open', this.otherMenuHandler);
    window.clearTimeout(this.closeTimer);
  },

  openMenu() {
    window.clearTimeout(this.closeTimer);
    if (!this.open) {
      window.dispatchEvent(new CustomEvent('hacoled:menu-open', { detail: { id: this.menuId } }));
      this.open = true;
    }
    this.$nextTick(() => this.loadMenuImages());
  },

  toggleMenu() {
    if (this.open) this.closeMenu(false);
    else this.openMenu();
  },

  scheduleClose() {
    window.clearTimeout(this.closeTimer);
    this.closeTimer = window.setTimeout(() => this.closeMenu(false), closeDelay);
  },

  closeMenu(returnFocus = false) {
    window.clearTimeout(this.closeTimer);
    this.open = false;
    if (returnFocus) this.$nextTick(() => this.$refs.trigger?.focus());
  },

  handleFocusOut(event) {
    if (!this.$root.contains(event.relatedTarget)) this.scheduleClose();
  },

  focusFirst() {
    this.openMenu();
    this.$nextTick(() => {
      window.requestAnimationFrame(() => {
        window.setTimeout(() => {
          this.menuItems()[0]?.focus({ preventScroll: true });
        }, 210);
      });
    });
  },

  focusItem(direction) {
    const items = this.menuItems();
    if (!items.length) return;
    const current = items.indexOf(document.activeElement);
    const next = current < 0 ? 0 : (current + direction + items.length) % items.length;
    items[next].focus();
  },

  focusBoundary(position) {
    const items = this.menuItems();
    if (!items.length) return;
    items[position === 'end' ? items.length - 1 : 0].focus();
  },

  menuItems() {
    return Array.from(this.$root.querySelectorAll('[role="menuitem"]'));
  },

  loadMenuImages() {
    this.$root.querySelectorAll('img[data-menu-src]').forEach((image) => {
      const source = image.dataset.menuSrc;
      if (!source) return;

      image.addEventListener('load', () => image.classList.add('is-loaded'), { once: true });
      image.addEventListener('error', () => {
        const fallback = image.dataset.fallback;
        if (fallback && image.src !== fallback) image.src = fallback;
      }, { once: true });

      image.src = source;
      delete image.dataset.menuSrc;
    });
  },
}));

// Initialize Alpine.js
Alpine.start();

// Premium Animations and Interactions
document.addEventListener('DOMContentLoaded', () => {
  // GSAP chỉ tải khi trang thật sự có phần tử .gsap-reveal (bundle reveal.js riêng)
  if (document.querySelector('.gsap-reveal')) {
    const base = document.currentScript && document.currentScript.src;
    const loader = document.querySelector('script[src*="/assets/js/app.js"]');
    const src = (loader ? loader.src : base || '').replace(/app\.js(\?.*)?$/, 'reveal.js$1');
    if (src) {
      const tag = document.createElement('script');
      tag.src = src;
      tag.async = true;
      document.head.appendChild(tag);
    }
  }

  // Glowing mouse-follow effect for premium LED product cards
  const glowCards = document.querySelectorAll('.glow-card');
  glowCards.forEach((card) => {
    card.addEventListener('mousemove', (e) => {
      const rect = card.getBoundingClientRect();
      const x = e.clientX - rect.left;
      const y = e.clientY - rect.top;
      
      card.style.setProperty('--mouse-x', `${x}px`);
      card.style.setProperty('--mouse-y', `${y}px`);
    });
  });
});
